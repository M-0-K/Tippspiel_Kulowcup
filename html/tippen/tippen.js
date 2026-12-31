function spielKarte(spiel, tipp, prognose) {
    const gesperrt = spiel.status >= 1 || spiel.toreA !== null || spiel.toreB !== null;
    const klasse = gesperrt ? tippKlasse(spiel, tipp) : 'non';

    const karte = element('div', 'bracket-game');
    karte.dataset.spielid = spiel.sid;
    karte.append(
        tippZeile('top', klasse, spiel.mA, tipp?.tippA, spiel.toreA, gesperrt),
        tippZeile('bot', klasse, spiel.mB, tipp?.tippB, spiel.toreB, gesperrt)
    );

    const rahmen = element('div', 'tipp-karte');
    rahmen.append(karte);
    if (prognose) rahmen.append(prognoseBox(spiel, prognose));
    return rahmen;
}

function prognoseBox(spiel, prognose) {
    const box = element('div', 'prognose');
    const { a, remis, b } = prognose.tipps;
    const anzahl = a + remis + b;
    box.append(anteilBalken(spiel, 'So wurde getippt', anzahl === 1 ? '1 Tipp' : `${anzahl} Tipps`, prognose.tipps));

    const chance = prognose.chance;
    if (chance && chance.spieleA + chance.spieleB > 0) {
        const basis = `aus ${chance.spieleA} + ${chance.spieleB} Spielen`;
        const balken = anteilBalken(spiel, 'Siegchance', basis, chance);
        balken.title = `Berechnet aus früheren Spielen: ${spiel.mA.name} ${chance.spieleA}, ${spiel.mB.name} ${chance.spieleB}`;
        box.append(balken);
    }
    return box;
}

// Balken aus Sieg A | Unentschieden | Sieg B. Die Werte dürfen Anzahlen oder Wahrscheinlichkeiten sein.
function anteilBalken(spiel, titel, zusatz, werte) {
    const block = element('div', 'anteil');
    const kopf = element('div', 'anteil-kopf');
    kopf.append(element('span', 'anteil-titel', titel), element('span', '', zusatz));
    const balken = element('div', 'anteil-balken');
    block.append(kopf, balken);

    const summe = werte.a + werte.remis + werte.b;
    if (summe === 0) return block;

    // Grenzen statt Anteile runden, damit die Prozente zusammen immer 100 ergeben
    const grenzeA = Math.round(werte.a * 100 / summe);
    const grenzeRemis = Math.round((werte.a + werte.remis) * 100 / summe);
    const prozent = { a: grenzeA, remis: grenzeRemis - grenzeA, b: 100 - grenzeRemis };

    balken.setAttribute('role', 'img');
    balken.setAttribute('aria-label',
        `${titel}: ${spiel.mA.name} ${prozent.a} %, Unentschieden ${prozent.remis} %, ${spiel.mB.name} ${prozent.b} %`);
    const zahlen = element('div', 'anteil-zahlen');
    ['a', 'remis', 'b'].forEach(function (seite) {
        const teil = element('span', `anteil-${seite}`);
        teil.style.flexGrow = werte[seite] / summe;
        if (werte[seite] > 0) balken.append(teil);
        zahlen.append(element('span', '', seite === 'remis' ? `Remis ${prozent.remis} %` : `${prozent[seite]} %`));
    });
    block.append(zahlen);
    return block;
}

// win = Ergebnis richtig, draw = Tendenz oder Tordifferenz richtig, los = falsch oder kein Tipp
function tippKlasse(spiel, tipp) {
    if (!tipp) return 'los';
    if (spiel.toreA == tipp.tippA && spiel.toreB == tipp.tippB) return 'win';
    const tendenz = Math.sign(spiel.toreA - spiel.toreB) === Math.sign(tipp.tippA - tipp.tippB);
    return tendenz ? 'draw' : 'los';
}

function tippZeile(position, klasse, mannschaft, tippWert, tore, gesperrt) {
    const eingabe = element('input', 'number-input');
    eingabe.type = 'number';
    eingabe.min = 0;
    eingabe.max = 99;
    eingabe.value = tippWert ?? '';
    eingabe.disabled = gesperrt;

    const tippFeld = element('div', 'tipp');
    tippFeld.append(eingabe);

    const zeile = element('div', `player ${position} ${klasse}`);
    zeile.append(
        element('span', 'team-name', kurzName(mannschaft, 20)),
        tippFeld,
        element('div', 'score', toreText(tore))
    );
    return zeile;
}

function speichern() {
    const spiele = [];
    document.querySelectorAll('.bracket-game').forEach(function (karte) {
        const [a, b] = karte.querySelectorAll('.number-input');
        if (!a.disabled && a.value !== '' && b.value !== '') {
            spiele.push({ spielid: karte.dataset.spielid, toreA: a.value, toreB: b.value });
        }
    });

    apiPost('setTipp', { tipps: JSON.stringify({ spiele }) })
        .then(function () {
            document.getElementById('savebutton').classList.add('success');
            window.location.replace('tippen.php');
        })
        .catch(function (fehler) {
            console.error(fehler);
            alert('Tipps konnten nicht gespeichert werden. Bitte prüfe deine Eingaben (0 bis 99) und ob du noch angemeldet bist.');
        });
}

function gruppenTabelle(gruppe) {
    const tabelle = element('div', 'group-table');

    const kopf = element('div', 'row header flex');
    kopf.style.marginBottom = '5px';
    ['Team', 'Sp', 'S', 'U', 'N', 'Tore', 'Diff', 'Pkt'].forEach(function (text) {
        kopf.append(element('div', 'cell', text));
    });
    kopf.firstChild.style.cssText = 'flex: 2; text-align: left;';
    kopf.lastChild.style.color = 'gold';
    tabelle.append(kopf);

    gruppe.teams.forEach(function (team) {
        const teamZelle = element('div', 'cell team-cell');
        teamZelle.style.cssText = 'flex: 2; font-weight: bold;';
        teamZelle.append(element('span', 'team-name', team.name));

        const zeile = element('div', 'table row flex clickablerow');
        zeile.append(teamZelle);
        [team.spiele, team.siege, team.unentschieden, team.niederlagen, `${team.tore}:${team.gegentore}`, team.differenz]
            .forEach(wert => zeile.append(element('div', 'cell', wert)));
        zeile.append(element('div', 'cell score', team.punkte));
        tabelle.append(zeile);
    });

    const rahmen = element('div', 'group-table-wrapper');
    rahmen.style.marginBottom = '30px';
    rahmen.append(element('h2', 'punktestand-title', 'Tabelle Gruppe ' + gruppe.phase), tabelle);
    return rahmen;
}

// Ohne Prognose muss man trotzdem tippen können
const prognosenLaden = apiGet('getPrognosen').catch(function (fehler) {
    console.error('Fehler beim Laden der Prognosen:', fehler);
    return { Prognosen: [] };
});

Promise.all([apiGet('getTipps'), apiGet('getSpiele'), prognosenLaden])
    .then(function ([tipps, spiele, prognosen]) {
        const prognoseJeSpiel = new Map(prognosen.Prognosen.map(prognose => [prognose.spielid, prognose]));
        const tippJeSpiel = new Map(tipps.Tipps.map(tipp => [tipp.spielid, tipp]));
        spiele.Spiele.forEach(function (spiel) {
            inPhaseEinfuegen(spiel, spielKarte(spiel, tippJeSpiel.get(spiel.sid), prognoseJeSpiel.get(spiel.sid)));
        });
        leerePhasenAusblenden();
    })
    .catch(fehler => console.error('Fehler beim Laden der Daten:', fehler));

apiGet('getGroupTable')
    .then(daten => document.getElementById('gruppen-tabellen-container').append(...daten.groups.map(gruppenTabelle)))
    .catch(fehler => console.error('Fehler beim Laden der Gruppentabellen:', fehler));
