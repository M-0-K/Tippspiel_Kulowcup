apiGet('getGroupTable')
    .then(daten => document.getElementById('group-tables').append(...daten.groups.map(gruppenTabelle)))
    .catch(fehler => console.error('Fehler beim Laden der Gruppentabelle:', fehler));
