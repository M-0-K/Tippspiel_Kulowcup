function spielKarte(spiel, tipp, prognose) {
    const gesperrt = spiel.status >= 1 || spiel.toreA !== null || spiel.toreB !== null;
    const eingaben = element('div', 'spiel-mitte');
    eingaben.append(
        tippEingabe(spiel.mA, tipp?.tippA, gesperrt),
        element('span', 'tor-trenner', ':'),
        tippEingabe(spiel.mB, tipp?.tippB, gesperrt)
    );

    const karte = element('div', 'bracket-game');
    karte.dataset.spielid = spiel.sid;
    karte.append(
        spielKopf(spiel, gesperrt ? tippErgebnis(spiel, tipp) : spielStatus(spiel)),
        spielPaar(team(spiel.mA), eingaben, team(spiel.mB))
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

function team(mannschaft) {
    return teamBox('', teamLogo(mannschaft), element('span', 'spiel-team', kurzName(mannschaft, 20)));
}

// Spielstand und wie gut der eigene Tipp dazu passt
function tippErgebnis(spiel, tipp) {
    const stand = `${toreText(spiel.toreA)}:${toreText(spiel.toreB)}`;
    const [klasse, text] = tippUrteil(spiel, tipp);
    return element('span', `marke ${klasse}`, `${spiel.status == 1 ? 'Live' : 'Ergebnis'} ${stand} · ${text}`);
}

function tippUrteil(spiel, tipp) {
    if (!tipp) return ['', 'kein Tipp'];
    if (spiel.toreA == tipp.tippA && spiel.toreB == tipp.tippB) return ['win', 'Volltreffer'];
    const tendenz = Math.sign(spiel.toreA - spiel.toreB) === Math.sign(tipp.tippA - tipp.tippB);
    return tendenz ? ['draw', 'Tendenz richtig'] : ['los', 'daneben'];
}

function tippEingabe(mannschaft, tippWert, gesperrt) {
    const eingabe = element('input', 'number-input');
    eingabe.type = 'number';
    eingabe.inputMode = 'numeric';
    eingabe.min = 0;
    eingabe.max = 99;
    eingabe.value = tippWert ?? '';
    eingabe.disabled = gesperrt;
    eingabe.setAttribute('aria-label', `Tipp Tore ${mannschaft.name}`);
    return eingabe;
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
            meldung('Tipps konnten nicht gespeichert werden. Bitte prüfe deine Eingaben (0 bis 99) und ob du noch angemeldet bist.');
        });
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
