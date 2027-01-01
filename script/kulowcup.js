// Gemeinsame Bausteine aller Seiten: Zugriff auf die API und Aufbau der Spielkarten.

const API_URL = '../spiele_backend.php';
const LOGO_PFAD = '../../data/logo/';
const LOGO_ERSATZ = '../../data/fragezeichen.png';

async function leseAntwort(antwort) {
    if (!antwort.ok) {
        throw Object.assign(new Error(`Anfrage fehlgeschlagen (${antwort.status})`), { status: antwort.status });
    }
    return antwort.json();
}

function apiGet(action, params = {}) {
    return fetch(`${API_URL}?${new URLSearchParams({ action, ...params })}`).then(leseAntwort);
}

function apiPost(action, params = {}) {
    return fetch(API_URL, {
        method: 'POST',
        body: new URLSearchParams({ action, ...params })
    }).then(leseAntwort);
}

// Text landet immer über textContent im Dokument, nie als HTML
function element(tag, className = '', text = null) {
    const el = document.createElement(tag);
    if (className) el.className = className;
    if (text !== null) el.textContent = text;
    return el;
}

function setLogo(img, datei, ersatz = LOGO_ERSATZ) {
    img.onerror = function () {
        img.onerror = null;
        img.src = ersatz;
    };
    img.src = datei && datei !== 'non.png' ? LOGO_PFAD + datei : ersatz;
}

function kurzName(mannschaft, maxLaenge) {
    return mannschaft.name.length > maxLaenge ? mannschaft.abkuerzung : mannschaft.name;
}

function toreText(tore) {
    return tore === null ? '-' : String(tore);
}

// CSS-Klassen für [Team A, Team B] je nach Spielstand
function ergebnisKlassen(spiel) {
    if (spiel.status == 1) return ['run', 'run'];
    if (spiel.toreA > spiel.toreB) return ['win', 'los'];
    if (spiel.toreA < spiel.toreB) return ['los', 'win'];
    if (spiel.status == 2) return ['draw', 'draw'];
    return ['non', 'non'];
}

// Kopfzeile einer Spielkarte: Uhrzeit und Feld links, Status oder anderes rechts
function spielKopf(spiel, rechts) {
    const kopf = element('div', 'spiel-kopf');
    kopf.append(element('span', '', `${spiel.time} Uhr · Feld ${spiel.feld}`), rechts);
    return kopf;
}

function spielStatus(spiel) {
    if (spiel.status == 1) return element('span', 'marke run', 'Live');
    if (spiel.status == 2) return element('span', 'marke', 'Beendet');
    return element('span', 'marke', 'Geplant');
}

// Team A | Mitte (Ergebnis oder Eingabe) | Team B
function spielPaar(teamA, mitte, teamB) {
    const paar = element('div', 'spiel-paar');
    paar.append(teamA, mitte, teamB);
    return paar;
}

function teamBox(klasse, logo, name) {
    const box = element('div', `team-box ${klasse}`);
    box.append(logo, name);
    return box;
}

function teamLogo(mannschaft) {
    const logo = element('img', 'spiel-logo');
    logo.alt = '';
    setLogo(logo, mannschaft.bild);
    return logo;
}

const TABELLEN_SPALTEN = [
    ['#', 'Platz'], ['Team', 'Team'], ['Sp', 'Spiele'], ['S', 'Siege'], ['U', 'Unentschieden'],
    ['N', 'Niederlagen'], ['Tore', 'Tore'], ['Diff', 'Tordifferenz'], ['Pkt', 'Punkte']
];

function gruppenTabelle(gruppe) {
    const tabelle = element('table', 'gruppen-tabelle');
    tabelle.append(element('caption', '', 'Gruppe ' + gruppe.phase));

    const kopf = tabelle.createTHead().insertRow();
    TABELLEN_SPALTEN.forEach(function ([kurz, lang]) {
        const zelle = element('th', '', kurz);
        zelle.scope = 'col';
        zelle.title = lang;
        kopf.append(zelle);
    });

    const inhalt = tabelle.createTBody();
    gruppe.teams.forEach(function (team, index) {
        const mannschaft = element('div', 'tabellen-team');
        mannschaft.append(teamLogo(team), element('span', '', kurzName(team, 26)));
        const differenz = team.differenz > 0 ? '+' + team.differenz : team.differenz;

        const zeile = inhalt.insertRow();
        [index + 1, mannschaft, team.spiele, team.siege, team.unentschieden, team.niederlagen,
            `${team.tore}:${team.gegentore}`, differenz, team.punkte]
            .forEach(wert => zeile.insertCell().append(wert));
    });
    return tabelle;
}

function inPhaseEinfuegen(spiel, karte) {
    document.getElementById(spiel.phase)?.appendChild(karte);
}

// Phasen ohne Spiele enthalten nur ihre Überschrift
function leerePhasenAusblenden() {
    document.querySelectorAll('.flex-item').forEach(function (spalte) {
        if (spalte.children.length <= 1) spalte.style.display = 'none';
    });
}

function turnierIdDerSeite() {
    return document.getElementById('turnier').dataset.turnierId;
}

// Fehlermeldung in der Seite. Systemdialoge kann der Browser unterdrücken.
function meldung(text) {
    document.querySelector('.meldung')?.remove();
    const box = element('button', 'meldung', text);
    box.setAttribute('role', 'alert');
    box.title = 'Schließen';
    box.onclick = () => box.remove();
    document.body.append(box);
}
