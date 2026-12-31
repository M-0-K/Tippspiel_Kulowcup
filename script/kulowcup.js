// Gemeinsame Bausteine aller Seiten: Zugriff auf die API und Aufbau der Spielkarten.

const API_URL = '../spiele_backend.php';
const LOGO_PFAD = '../../data/logo/';
const LOGO_ERSATZ = '../../data/fragezeichen.png';

async function leseAntwort(antwort) {
    if (!antwort.ok) {
        throw new Error(`Anfrage fehlgeschlagen (${antwort.status})`);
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

function spielerZeile(position, klasse, logo, name, tore) {
    const zeile = element('div', `player ${position} ${klasse}`);
    const info = element('div', 'team-info');
    info.append(logo, name);
    zeile.append(info, tore);
    return zeile;
}

function spielInfo(spiel) {
    const info = element('div', 'gameinfo');
    info.append(element('p', '', 'Feld ' + spiel.feld), element('p', '', spiel.time));
    return info;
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
