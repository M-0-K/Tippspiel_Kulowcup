function spielKarte(spiel, teams) {
    const [klasseA, klasseB] = ergebnisKlassen(spiel);

    const info = spielInfo(spiel);
    if (spiel.status == 0) {
        info.append(statusKnopf('Starten', spiel, 'activate'));
    } else if (spiel.status == 1) {
        info.append(statusKnopf('Beenden', spiel, 'finished'));
    }

    const karte = element('div', 'bracket-game');
    karte.append(
        info,
        teamZeile('top', klasseA, spiel, 'A', teams),
        teamZeile('bot', klasseB, spiel, 'B', teams)
    );
    return karte;
}

function statusKnopf(text, spiel, status) {
    const knopf = element('button', '', text);
    knopf.onclick = () => speichern('updateGame', { id: spiel.sid, status });
    return knopf;
}

function teamZeile(position, klasse, spiel, seite, teams) {
    const mannschaft = spiel['m' + seite];
    const logo = element('img', 'team-logo');
    setLogo(logo, mannschaft.bild);

    return spielerZeile(
        position,
        klasse,
        logo,
        teamAuswahl(spiel, seite, mannschaft, teams, logo),
        toreKnopf(spiel, seite)
    );
}

function teamAuswahl(spiel, seite, mannschaft, teams, logo) {
    const auswahl = element('select', 'team-name team-select');
    teams.forEach(team => auswahl.add(new Option(team.Name, team.Mid)));
    auswahl.value = mannschaft.mid;
    auswahl.disabled = spiel.status != 0;
    auswahl.onchange = function () {
        setLogo(logo, teams.find(team => team.Mid == auswahl.value).Bild);
        speichern('setTeam', { id: spiel.sid, side: seite, teamid: auswahl.value });
    };
    return auswahl;
}

// Linksklick zählt ein Tor dazu, Rechtsklick nimmt eins weg
function toreKnopf(spiel, seite) {
    const tore = spiel['tore' + seite];
    const knopf = element('button', 'score', toreText(tore));
    knopf.style.width = '2em';
    knopf.disabled = spiel.status == 2;
    knopf.addEventListener('click', () => toreAendern(spiel, seite, tore, 1));
    knopf.addEventListener('contextmenu', function (e) {
        e.preventDefault();
        toreAendern(spiel, seite, tore, -1);
    });
    return knopf;
}

function toreAendern(spiel, seite, tore, differenz) {
    if (spiel.status == 2) return;
    if (tore === null) {
        // Noch kein Spielstand: der erste Klick startet das Spiel mit 0:0
        speichern('updateGame', { id: spiel.sid, status: 'activate' });
        return;
    }
    speichern('updateGame', {
        id: spiel.sid,
        status: 'active',
        team: seite,
        score: Math.max(tore + differenz, 0)
    });
}

function speichern(action, params) {
    apiPost(action, params)
        .then(() => location.reload())
        .catch(function (fehler) {
            console.error(fehler);
            alert('Speichern fehlgeschlagen. Bitte neu anmelden und noch einmal versuchen.');
        });
}

Promise.all([apiGet('getTeams'), apiGet('getSpiele', { tunierid: turnierIdDerSeite() })])
    .then(function ([teams, spiele]) {
        spiele.Spiele.forEach(spiel => inPhaseEinfuegen(spiel, spielKarte(spiel, teams.Teams)));
        leerePhasenAusblenden();
    })
    .catch(fehler => console.error('Fehler beim Laden der Spiele:', fehler));
