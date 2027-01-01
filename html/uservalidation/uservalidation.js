function benutzerZeile(benutzer) {
    const knopf = element('button', 'cell score', 'Aktivieren');
    knopf.onclick = function () {
        apiPost('enableUser', { id: benutzer.userid })
            .then(() => { knopf.style.backgroundColor = 'green'; })
            .catch(function (fehler) {
                console.error(fehler);
                meldung('Freischalten fehlgeschlagen. Bitte neu anmelden.');
            });
    };

    const zeile = element('div', 'table row');
    zeile.append(element('div', 'cell user', benutzer.username), knopf);
    return zeile;
}

apiGet('getDisabledUser')
    .then(function (daten) {
        const tabelle = document.getElementById('table');
        if (daten.User.length === 0) {
            tabelle.append('Keine nicht aktivierten Benutzer gefunden.');
        }
        tabelle.append(...daten.User.map(benutzerZeile));
    })
    .catch(fehler => console.error('Fehler beim Laden der Benutzer:', fehler));
