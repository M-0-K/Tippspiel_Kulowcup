function turnierZeile(turnier) {
    const logo = element('img', 'cell logo-cell');
    setLogo(logo, turnier.logo);

    const gewinner = element('div', 'cell gewinner');
    gewinner.append(element('div', '', turnier.gewinner), logo);

    const zeile = element('div', 'table row');
    zeile.append(
        element('div', 'cell jahr', turnier.jahr),
        element('div', 'cell saison', turnier.saison),
        gewinner
    );

    const ergebnisse = element('div', 'cell ergebnisse');
    if (turnier.used == 1) {
        const link = element('a', 'ergebnis-link', 'Ergebnisse ›');
        link.href = '../spieluebersicht/spieluebersicht.php?tunierid=' + turnier.tunierid;
        link.setAttribute('aria-label', `Ergebnisse ${turnier.saison} ${turnier.jahr}`);
        ergebnisse.append(link);
        zeile.classList.add('clickablerow');
    }
    zeile.append(ergebnisse);
    return zeile;
}

apiGet('getTuniere')
    .then(daten => document.getElementById('table').append(...daten.Tuniere.map(turnierZeile)))
    .catch(fehler => console.error('Fehler beim Laden der Turniere:', fehler));
