function spielKarte(spiel) {
    const [klasseA, klasseB] = ergebnisKlassen(spiel);

    const punkte = element('div', 'pointcontainer');
    punkte.append(
        teamZeile('top', klasseA, spiel.mA, spiel.toreA),
        teamZeile('bot', klasseB, spiel.mB, spiel.toreB)
    );

    const rahmen = element('div', 'schiriclamp');
    rahmen.append(punkte);
    if (spiel.schiriName) {
        const schiri = element('div', 'schiri-info');
        schiri.append(element('b', '', 'Schiedsrichter:'), ' ' + spiel.schiriName);
        rahmen.append(schiri);
    }

    const karte = element('div', 'bracket-game');
    karte.append(spielInfo(spiel), rahmen);
    return karte;
}

function teamZeile(position, klasse, mannschaft, tore) {
    const logo = element('img', 'team-logo');
    setLogo(logo, mannschaft.bild);
    return spielerZeile(
        position,
        klasse,
        logo,
        element('span', 'team-name', kurzName(mannschaft, 12)),
        element('div', 'score', toreText(tore))
    );
}

apiGet('getSpiele', { tunierid: turnierIdDerSeite() })
    .then(function (daten) {
        daten.Spiele.forEach(spiel => inPhaseEinfuegen(spiel, spielKarte(spiel)));
        leerePhasenAusblenden();
    })
    .catch(fehler => console.error('Fehler beim Laden der Spiele:', fehler));
