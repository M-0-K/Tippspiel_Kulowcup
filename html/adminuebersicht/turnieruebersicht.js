// Turnier-Übersicht im Admin-Bereich: Fortschritt, Gruppentabellen mit allen Ergebnissen und KO-Phase

const GRUPPEN_PHASEN = ['A', 'B', 'C', 'D'];

function karte(titel, ...inhalt) {
    const box = element('section', 'uebersicht-karte');
    box.append(element('h2', '', titel), ...inhalt);
    return box;
}

function spielText(spiel) {
    return `${spiel.time} Uhr: ${spiel.mA.name} – ${spiel.mB.name}`;
}

function fortschritt(spiele) {
    const beendet = liste => liste.filter(spiel => spiel.status == 2).length;
    const gruppe = spiele.filter(spiel => GRUPPEN_PHASEN.includes(spiel.phase));
    const ko = spiele.filter(spiel => !GRUPPEN_PHASEN.includes(spiel.phase));
    const live = spiele.filter(spiel => spiel.status == 1);
    const naechstes = spiele.filter(spiel => spiel.status == 0).sort((a, b) => a.time.localeCompare(b.time))[0];

    const box = element('div', 'uebersicht-zahlen');
    [
        ['Gruppenphase', `${beendet(gruppe)} von ${gruppe.length} beendet`],
        ['KO-Phase', `${beendet(ko)} von ${ko.length} beendet`],
        ['Läuft gerade', live.map(s => `${s.mA.name} ${toreText(s.toreA)}:${toreText(s.toreB)} ${s.mB.name}`).join(', ') || 'kein Spiel'],
        ['Nächstes Spiel', naechstes ? spielText(naechstes) : 'keins mehr']
    ].forEach(function ([titel, wert]) {
        const kachel = element('div', 'uebersicht-zahl');
        kachel.append(element('span', '', titel), element('strong', '', wert));
        box.append(kachel);
    });
    return box;
}

// Jeder gegen jeden: Zeile gegen Spalte, Ergebnis aus Sicht der Zeile
function kreuztabelle(gruppe, spiele) {
    const teams = new Map(gruppe.teams.map(team => [team.teamId, team]));
    spiele.forEach(function (spiel) {
        [spiel.mA, spiel.mB].filter(m => m.mid != 0 && !teams.has(m.mid)).forEach(m => teams.set(m.mid, m));
    });
    const ergebnisse = new Map();
    spiele.forEach(function (spiel) {
        const offen = spiel.status == 0 || spiel.toreA === null || spiel.toreB === null;
        const live = spiel.status == 1 ? ' live' : '';
        ergebnisse.set(`${spiel.mA.mid}-${spiel.mB.mid}`, offen ? [spiel.time, 'offen'] : [`${spiel.toreA}:${spiel.toreB}`, sieg(spiel.toreA, spiel.toreB) + live]);
        ergebnisse.set(`${spiel.mB.mid}-${spiel.mA.mid}`, offen ? [spiel.time, 'offen'] : [`${spiel.toreB}:${spiel.toreA}`, sieg(spiel.toreB, spiel.toreA) + live]);
    });

    const tabelle = element('table', 'kreuztabelle');
    const kopf = tabelle.createTHead().insertRow();
    kopf.append(element('th'));
    teams.forEach(function (team) {
        const zelle = element('th', '', team.abkuerzung);
        zelle.scope = 'col';
        zelle.title = team.name;
        kopf.append(zelle);
    });
    const inhalt = tabelle.createTBody();
    teams.forEach(function (zeilenTeam, zeilenId) {
        const zeile = inhalt.insertRow();
        const name = element('th');
        name.append(element('span', 'name-lang', kurzName(zeilenTeam, 26)), element('span', 'name-kurz', zeilenTeam.abkuerzung));
        name.scope = 'row';
        zeile.append(name);
        teams.forEach(function (_, spaltenId) {
            const [text, klasse] = zeilenId === spaltenId ? ['', 'leer'] : ergebnisse.get(`${zeilenId}-${spaltenId}`) ?? ['–', 'offen'];
            zeile.append(element('td', klasse, text));
        });
    });

    const rahmen = element('div', 'tabellen-rahmen');
    rahmen.append(tabelle);
    return rahmen;
}

function sieg(eigene, gegner) {
    if (eigene === gegner) return 'draw';
    return eigene > gegner ? 'win' : 'los';
}

function gruppenKarte(name, tabellen, spiele) {
    const gruppe = tabellen.find(tabelle => tabelle.phase === name) ?? { phase: name, teams: [] };
    const eigene = spiele.filter(spiel => spiel.phase === name);
    const beendet = eigene.filter(spiel => spiel.status == 2).length;

    const inhalt = [element('p', 'uebersicht-text', `${beendet} von ${eigene.length} Spielen beendet`)];
    if (gruppe.teams.length > 0) inhalt.push(gruppenTabelle(gruppe));
    inhalt.push(element('h3', '', 'Alle Ergebnisse'), kreuztabelle(gruppe, eigene));
    return karte('Gruppe ' + name, ...inhalt);
}

function koPlatz(platz, teamNamen) {
    const name = id => teamNamen.get(id) ?? 'unbekanntes Team';
    const box = element('div', 'ko-platz');
    box.append(element('strong', '', platz.eingetragen === null ? 'noch offen' : name(platz.eingetragen)));

    let rechnung = platz.quelle;
    if (platz.team !== null) rechnung += `: ${name(platz.team)}${platz.fest ? '' : ' (Zwischenstand)'}`;
    box.append(element('span', '', rechnung));

    if (platz.hinweis) box.append(element('span', 'ko-hinweis', platz.hinweis));
    if (abweichend(platz)) box.append(element('span', 'ko-hinweis', 'Weicht von der Rechnung ab'));
    return box;
}

function abweichend(platz) {
    return platz.fest && platz.eingetragen !== null && platz.eingetragen !== platz.team;
}

function koKarte(koPhase, spiele, teams) {
    const spielJeId = new Map(spiele.map(spiel => [spiel.sid, spiel]));
    const teamNamen = new Map(teams.map(team => [team.Mid, team.Name]));

    const tabelle = element('table', 'ko-tabelle');
    const kopf = tabelle.createTHead().insertRow();
    ['Spiel', 'Team A', 'Ergebnis', 'Team B', 'Status'].forEach(function (text) {
        const zelle = element('th', '', text);
        zelle.scope = 'col';
        kopf.append(zelle);
    });
    const inhalt = tabelle.createTBody();
    koPhase.forEach(function (ko) {
        const spiel = spielJeId.get(ko.spielid);
        const name = element('div', 'ko-platz');
        name.append(element('strong', '', ko.name), element('span', '', `${spiel.time} Uhr · Feld ${spiel.feld}`));
        const zeile = inhalt.insertRow();
        [name, koPlatz(ko.a, teamNamen), `${toreText(spiel.toreA)}:${toreText(spiel.toreB)}`, koPlatz(ko.b, teamNamen), spielStatus(spiel)]
            .forEach(wert => zeile.insertCell().append(wert));
    });
    const rahmen = element('div', 'tabellen-rahmen');
    rahmen.append(tabelle);

    const hinweis = element('p', 'uebersicht-text',
        'Sobald eine Gruppe oder ein KO-Spiel beendet ist, werden freie Plätze automatisch ausgefüllt. '
        + 'Ändern kannst du die Teams unter „Spiele“, solange das Spiel nicht gestartet ist.');
    return karte('KO-Phase', hinweis, rahmen, eintragenKnopf(koPhase, spielJeId));
}

function eintragenKnopf(koPhase, spielJeId) {
    const plaetze = koPhase
        .filter(ko => spielJeId.get(ko.spielid).status == 0)
        .flatMap(ko => [ko.a, ko.b])
        .filter(platz => platz.fest && platz.eingetragen !== platz.team);
    const geaendert = plaetze.filter(abweichend).length;

    const text = 'Berechnete Teams eintragen' + (geaendert > 0 ? ` (überschreibt ${geaendert} geänderte)` : '');
    const knopf = element('button', 'status-knopf', text);
    knopf.disabled = plaetze.length === 0;
    knopf.title = knopf.disabled ? 'Alle feststehenden Teams sind schon eingetragen' : '';
    knopf.onclick = () => speichern('fillKoPhase', { tunierid: turnierIdDerSeite() });
    return knopf;
}

function uebersichtZeigen(spiele, tabellen, koPhase, teams) {
    const gruppen = GRUPPEN_PHASEN.filter(name => spiele.some(spiel => spiel.phase === name));
    const inhalt = [fortschritt(spiele)];
    if (koPhase.length > 0) inhalt.push(koKarte(koPhase, spiele, teams));
    inhalt.push(...gruppen.map(name => gruppenKarte(name, tabellen, spiele)));
    document.getElementById('uebersicht-inhalt').replaceChildren(...inhalt);
}

// Die Ansicht steht in der Adresse, damit sie beim Neuladen erhalten bleibt
function ansichtWechseln() {
    const uebersicht = location.hash === '#uebersicht';
    document.getElementById('turnier').hidden = uebersicht;
    document.getElementById('uebersicht-inhalt').hidden = !uebersicht;
    document.querySelectorAll('.admin-ansicht').forEach(function (link) {
        link.classList.toggle('aktiv', (link.hash === '#uebersicht') === uebersicht);
    });
}

window.addEventListener('hashchange', ansichtWechseln);
ansichtWechseln();

function uebersichtLaden() {
    const turnier = { tunierid: turnierIdDerSeite() };
    return Promise.all([apiGet('getSpiele', turnier), apiGet('getGroupTable', turnier), apiGet('getKoPhase', turnier), apiGet('getTeams')])
        .then(([spiele, tabellen, ko, teams]) => uebersichtZeigen(spiele.Spiele, tabellen.groups, ko.KoPhase, teams.Teams))
        .catch(function (fehler) {
            console.error('Fehler beim Laden der Turnier-Übersicht:', fehler);
            document.getElementById('uebersicht-inhalt').textContent = 'Die Übersicht konnte nicht geladen werden.';
        });
}

uebersichtLaden();
