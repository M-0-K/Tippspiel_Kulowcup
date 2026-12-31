apiGet('getPunkte')
    .then(function (daten) {
        const tabelle = document.getElementById('table');
        daten.User.forEach(function (spieler) {
            const zeile = element('div', 'table row');
            zeile.append(
                element('div', 'cell user', spieler.username),
                element('div', 'cell score', spieler.punkte)
            );
            tabelle.append(zeile);
        });
    })
    .catch(fehler => console.error('Fehler beim Laden der Rangliste:', fehler));
