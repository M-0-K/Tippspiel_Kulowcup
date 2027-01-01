const LOGO_WEISS = 'invert(100%) sepia(73%) saturate(1%) hue-rotate(97deg) brightness(105%) contrast(101%)';

function spielstand(spiel) {
    return spiel.toreA + ':' + spiel.toreB;
}

function team(mannschaft, klasse) {
    const logo = element('img');
    setLogo(logo, mannschaft.bild, '../../data/none.png');
    if (mannschaft.bild.includes('.svg')) logo.style.filter = LOGO_WEISS;

    const box = element('div', klasse + ' teamdiv');
    box.append(logo, element('h3', '', mannschaft.name));
    return box;
}

function liveKarte(spiel) {
    const stand = element('div', 'scorediv', spielstand(spiel));
    stand.id = 'sid' + spiel.sid;

    const karte = element('div', 'bracket-live');
    karte.append(team(spiel.mA, 'teama'), stand, team(spiel.mB, 'teamb'));
    return karte;
}

function keinSpiel() {
    const karte = element('div', 'bracket-live');
    karte.append(element('div', 'scorediv infotext', 'Kein aktives Spiel'));
    return karte;
}

let angezeigt = null;

// Neu aufgebaut wird nur, wenn andere Spiele laufen; sonst ändert sich nur der Spielstand
function aktualisieren() {
    apiGet('getActiveSpiele')
        .then(function (daten) {
            const spiele = daten.Spiele;
            const ids = spiele.map(spiel => spiel.sid).join();
            if (ids !== angezeigt) {
                const karten = spiele.length ? spiele.map(liveKarte) : [keinSpiel()];
                document.getElementById('live').replaceChildren(...karten);
                angezeigt = ids;
                return;
            }
            spiele.forEach(function (spiel) {
                document.getElementById('sid' + spiel.sid).textContent = spielstand(spiel);
            });
        })
        .catch(fehler => console.error('Fehler beim Laden der Live-Spiele:', fehler));
}

aktualisieren();
setInterval(aktualisieren, 5000);
