function spielKarte(spiel, teams, koSpiel) {
    const [klasseA, klasseB] = ergebnisKlassen(spiel);

    const aktion = element('span', 'spiel-aktion');
    aktion.append(spielStatus(spiel));
    if (spiel.status == 0) {
        const starten = halteKnopf('Starten', 'start', () => statusAendern(spiel, 'activate'));
        // Nach dem Start lassen sich die Teams nicht mehr ändern
        if (spiel.mA.mid == 0 || spiel.mB.mid == 0) {
            starten.disabled = true;
            starten.title = 'Erst beide Teams eintragen';
        }
        aktion.append(starten);
    } else if (spiel.status == 1) {
        aktion.append(halteKnopf('Beenden', 'ende', () => statusAendern(spiel, 'finished')));
    }

    const tore = element('div', 'spiel-mitte');
    tore.append(
        toreKnopf(spiel, 'A', klasseA),
        element('span', 'tor-trenner', ':'),
        toreKnopf(spiel, 'B', klasseB)
    );

    const karte = element('div', 'bracket-game');
    karte.append(
        spielKopf(spiel, aktion),
        spielPaar(team(klasseA, spiel, 'A', teams), tore, team(klasseB, spiel, 'B', teams))
    );
    if (spiel.status == 1) karte.append(torSteuerung(spiel));
    if (spiel.status == 0) karte.append(...koHinweise(koSpiel));
    return karte;
}

// Gleichstand oder Unentschieden, solange der Admin den Platz nicht selbst anders besetzt hat
function koHinweise(koSpiel) {
    if (!koSpiel) return [];
    return [koSpiel.a, koSpiel.b]
        .filter(platz => platz.hinweis && (platz.eingetragen === null || platz.eingetragen === platz.team))
        .map(platz => element('div', 'spiel-hinweis', `${platz.quelle}: ${platz.hinweis}`));
}

const HALTEDAUER = 1200;

// Löst erst aus, wenn der Balken voll ist. Starten und Beenden lassen sich hier nicht zurücknehmen.
function halteKnopf(text, art, aktion) {
    const knopf = element('button', `status-knopf halte-knopf ${art}`);
    const beschriftung = element('span', '', text);
    const balken = element('span', 'halte-balken');
    knopf.append(balken, beschriftung);
    knopf.title = 'Gedrückt halten, bis der Balken voll ist';
    let fuellen = null;

    function starten() {
        if (fuellen) return;
        fuellen = balken.animate([{ transform: 'scaleX(0)' }, { transform: 'scaleX(1)' }], HALTEDAUER);
        fuellen.onfinish = function () {
            fuellen = null;
            aktion();
        };
    }

    function abbrechen() {
        if (!fuellen) return;
        fuellen.cancel();
        fuellen = null;
        beschriftung.textContent = 'Länger halten';
    }

    knopf.addEventListener('pointerdown', e => { if (e.button === 0) starten(); });
    ['pointerup', 'pointerleave', 'pointercancel', 'blur', 'keyup'].forEach(ereignis => knopf.addEventListener(ereignis, abbrechen));
    knopf.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') starten(); });
    // Langes Drücken öffnet am Handy sonst das Kontextmenü
    knopf.addEventListener('contextmenu', e => e.preventDefault());
    return knopf;
}

function statusAendern(spiel, status) {
    speichern('updateGame', { id: spiel.sid, status });
}

function team(klasse, spiel, seite, teams) {
    const mannschaft = spiel['m' + seite];
    const logo = teamLogo(mannschaft);
    const name = spiel.status == 0
        ? teamAuswahl(spiel, seite, mannschaft, teams)
        : element('span', 'spiel-team', kurzName(mannschaft, 20));
    return teamBox(klasse, logo, name);
}

function teamAuswahl(spiel, seite, mannschaft, teams) {
    const auswahl = element('select', 'team-select');
    auswahl.setAttribute('aria-label', `Team ${seite}`);
    teams.forEach(team => auswahl.add(new Option(team.Name, team.Mid)));
    auswahl.value = mannschaft.mid;
    auswahl.onchange = () => speichern('setTeam', { id: spiel.sid, side: seite, teamid: auswahl.value });
    return auswahl;
}

// Mit der Maus: Linksklick zählt ein Tor dazu, Rechtsklick nimmt eins weg
function toreKnopf(spiel, seite, klasse) {
    const knopf = element('button', `tor ${klasse}`, toreText(spiel['tore' + seite]));
    knopf.disabled = spiel.status != 1;
    knopf.addEventListener('click', () => toreAendern(spiel, seite, 1));
    knopf.addEventListener('contextmenu', function (e) {
        e.preventDefault();
        toreAendern(spiel, seite, -1);
    });
    return knopf;
}

function torSteuerung(spiel) {
    const leiste = element('div', 'tor-steuerung');
    ['A', 'B'].forEach(function (seite) {
        const name = spiel['m' + seite].name;
        const paar = element('div', 'tor-knoepfe');
        [['−', -1, `Tor abziehen: ${name}`], ['+', 1, `Tor für ${name}`]].forEach(function ([zeichen, differenz, text]) {
            const knopf = element('button', differenz > 0 ? 'tor-plus' : 'tor-minus', zeichen);
            knopf.setAttribute('aria-label', text);
            knopf.disabled = differenz < 0 && spiel['tore' + seite] < 1;
            knopf.onclick = () => toreAendern(spiel, seite, differenz);
            paar.append(knopf);
        });
        leiste.append(paar);
    });
    return leiste;
}

function toreAendern(spiel, seite, differenz) {
    speichern('updateGame', {
        id: spiel.sid,
        status: 'active',
        team: seite,
        score: Math.max(spiel['tore' + seite] + differenz, 0)
    });
}

// Gesendet wird der neue Stand, nicht "+1". Ein zweiter Klick vor dem Aktualisieren
// würde denselben Stand noch einmal senden und wird deshalb ignoriert.
let speichertGerade = false;

function speichern(action, params) {
    if (speichertGerade) return;
    speichertGerade = true;
    apiPost(action, params)
        .catch(function (fehler) {
            console.error(fehler);
            meldung(fehler.status === 409
                ? 'Nicht gespeichert: Das Spiel wurde inzwischen auf einem anderen Gerät geändert. Hier steht jetzt der aktuelle Stand.'
                : 'Speichern fehlgeschlagen. Bitte neu anmelden und noch einmal versuchen.');
        })
        .then(() => Promise.all([spieleLaden(), uebersichtLaden()]))
        .finally(() => { speichertGerade = false; });
}

// Laufende Spiele und das nächste geplante
function aktuelleSpiele(spiele) {
    const geplant = spiele.filter(spiel => spiel.status == 0).sort((a, b) => a.time.localeCompare(b.time));
    return [...spiele.filter(spiel => spiel.status == 1), ...geplant.slice(0, 1)];
}

function spieleZeigen(spiele, teams, koPhase) {
    document.querySelectorAll('.bracket-game').forEach(karte => karte.remove());

    const koJeSpiel = new Map(koPhase.map(ko => [ko.spielid, ko]));
    const neueKarte = spiel => spielKarte(spiel, teams, koJeSpiel.get(spiel.sid));

    const aktuell = aktuelleSpiele(spiele);
    document.getElementById('aktuell').hidden = aktuell.length === 0;
    document.getElementById('aktuell-spiele').append(...aktuell.map(neueKarte));

    spiele.forEach(spiel => inPhaseEinfuegen(spiel, neueKarte(spiel)));
}

function spieleLaden() {
    const turnier = { tunierid: turnierIdDerSeite() };
    return Promise.all([apiGet('getTeams'), apiGet('getSpiele', turnier), apiGet('getKoPhase', turnier)])
        .then(([teams, spiele, ko]) => spieleZeigen(spiele.Spiele, teams.Teams, ko.KoPhase))
        .catch(fehler => console.error('Fehler beim Laden der Spiele:', fehler));
}

spieleLaden().then(leerePhasenAusblenden);
