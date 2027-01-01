function spielKarte(spiel) {
    const [klasseA, klasseB] = ergebnisKlassen(spiel);

    const karte = element('div', 'bracket-game');
    karte.append(
        spielKopf(spiel, spielStatus(spiel)),
        spielPaar(team(spiel.mA, klasseA), ergebnis(spiel, klasseA, klasseB), team(spiel.mB, klasseB))
    );
    if (spiel.schiriName) {
        karte.append(element('div', 'spiel-fuss', 'Schiedsrichter: ' + spiel.schiriName));
    }
    return karte;
}

function team(mannschaft, klasse) {
    return teamBox(klasse, teamLogo(mannschaft), element('span', 'spiel-team', kurzName(mannschaft, 20)));
}

function ergebnis(spiel, klasseA, klasseB) {
    const mitte = element('div', 'spiel-mitte');
    if (spiel.toreA === null || spiel.toreB === null) {
        mitte.append(element('span', 'spiel-vs', 'VS'));
        return mitte;
    }
    mitte.append(
        element('span', `tor ${klasseA}`, spiel.toreA),
        element('span', 'tor-trenner', ':'),
        element('span', `tor ${klasseB}`, spiel.toreB)
    );
    return mitte;
}

apiGet('getSpiele', { tunierid: turnierIdDerSeite() })
    .then(function (daten) {
        daten.Spiele.forEach(spiel => inPhaseEinfuegen(spiel, spielKarte(spiel)));
        leerePhasenAusblenden();
    })
    .catch(fehler => console.error('Fehler beim Laden der Spiele:', fehler));
