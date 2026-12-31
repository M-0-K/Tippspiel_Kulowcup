const PHASEN = {
    A: 'Gruppe A',
    B: 'Gruppe B',
    C: 'Gruppe C',
    D: 'Gruppe D',
    VF: 'Viertelfinale',
    HF: 'Halbfinale',
    TF: 'Finale',
    U9: 'Spiel um Platz 9',
    U7: 'Spiel um Platz 7',
    U5: 'Spiel um Platz 5',
    U3: 'Spiel um Platz 3'
};

function spielZeile(spiel) {
    const ergebnis = spiel.toreA === null || spiel.toreB === null ? '-' : `${spiel.toreA} : ${spiel.toreB}`;

    const zeile = element('div', 'table row');
    [
        spiel.time + ' Uhr',
        'Feld ' + spiel.feld,
        PHASEN[spiel.phase] || spiel.phase || '-',
        spiel.mA.name,
        ergebnis,
        spiel.mB.name
    ].forEach(text => zeile.append(element('div', 'cell', text)));
    zeile.dataset.teamA = spiel.mA.name;
    zeile.dataset.teamB = spiel.mB.name;
    return zeile;
}

function filterEinrichten(spiele, zeilen) {
    const filter = document.getElementById('zeitplan-team-filter');
    // mid 0: Das Team steht noch nicht fest, der Name ist nur ein Platzhalter
    const teams = spiele.flatMap(spiel => [spiel.mA, spiel.mB]).filter(team => team.mid != 0);
    const namen = new Set(teams.map(team => team.name));
    [...namen].sort().forEach(name => filter.add(new Option(name, name)));

    filter.addEventListener('change', function () {
        zeilen.forEach(function (zeile) {
            const sichtbar = !filter.value
                || zeile.dataset.teamA === filter.value
                || zeile.dataset.teamB === filter.value;
            zeile.style.display = sichtbar ? '' : 'none';
        });
    });
}

apiGet('getSpiele')
    .then(function (daten) {
        const spiele = daten.Spiele.sort((a, b) => a.time.localeCompare(b.time) || a.feld - b.feld);
        const zeilen = spiele.map(spielZeile);
        document.getElementById('zeitplan-table').append(...zeilen);
        filterEinrichten(spiele, zeilen);
    })
    .catch(fehler => console.error('Fehler beim Laden des Zeitplans:', fehler));
