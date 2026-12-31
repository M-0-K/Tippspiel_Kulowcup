function zelle(label, inhalt, klasse = 'cell') {
    const el = element('div', klasse, inhalt);
    el.dataset.label = label;
    return el;
}

function teamZeile(team, index) {
    const logo = element('img', 'team-logo punktestand-logo');
    logo.alt = team.name;
    setLogo(logo, team.bild);

    const name = element('span', 'team-name', team.abkuerzung || team.name);
    name.title = team.name;

    const teamZelle = zelle('Team', null, 'cell team-cell');
    teamZelle.append(logo, name);

    const zeile = element('div', 'row');
    zeile.append(
        zelle('Platz', index + 1),
        teamZelle,
        zelle('Spiele', team.spiele),
        zelle('Siege', team.siege),
        zelle('Unentschieden', team.unentschieden),
        zelle('Niederlagen', team.niederlagen),
        zelle('Tore', team.tore + ':' + team.gegentore),
        zelle('+/-', team.differenz),
        zelle('Punkte', team.punkte)
    );
    return zeile;
}

function gruppenTabelle(gruppe) {
    const kopf = element('div', 'row header');
    ['Platz', 'Team', 'Sp', 'S', 'U', 'N', 'Tore', '+/-', 'Pkt']
        .forEach(text => kopf.append(element('div', 'cell', text)));

    const tabelle = element('div', 'group-table');
    tabelle.append(kopf, ...gruppe.teams.map(teamZeile));

    const titel = element('h2', '', 'Gruppe ' + gruppe.phase);
    titel.style.color = 'black';

    const rahmen = element('div', 'group-table-wrapper');
    rahmen.append(titel, tabelle);
    return rahmen;
}

apiGet('getGroupTable')
    .then(daten => document.getElementById('group-tables').append(...daten.groups.map(gruppenTabelle)))
    .catch(fehler => console.error('Fehler beim Laden der Gruppentabelle:', fehler));
