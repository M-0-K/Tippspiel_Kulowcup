#import "vorlage.typ": *

#show: anleitung.with(
  titel: "Anleitung für Admins",
  untertitel: "Spiele leiten, KO-Phase und Turnier-Übersicht",
)

= Anmelden

Auf der Tippspiel-Seite auf *Login* gehen und als Benutzername genau `Admin` eingeben. Das Passwort bekommt ihr vom Betreiber der Seite. Am Handy geht alles genauso wie am Laptop.

Oben schaltet ihr zwischen *Spiele* und *Turnier-Übersicht* um. Unter *Aktuell* stehen immer das laufende und das nächste Spiel, ihr müsst also nicht suchen.

Zum Mittippen braucht ihr ein eigenes Konto. In einem Browser geht immer nur eine Anmeldung gleichzeitig, nehmt dafür ein zweites Gerät oder ein privates Fenster.

= Ein Spiel von Anfang bis Ende

+ Sobald angepfiffen wird: #knopf("Starten", balken: gruen, voll: 50%) gedrückt halten, bis der grüne Balken voll ist (gut eine Sekunde). Der Stand springt auf 0:0, und ab jetzt kann niemand mehr auf dieses Spiel tippen.
+ Tore zählen: #knopf("+", farbe: gruen) gibt dem Team ein Tor dazu, #knopf("−", farbe: grau) nimmt eins weg. Mit der Maus geht auch Linksklick und Rechtsklick auf die Zahl.
+ Nach dem Abpfiff den Stand prüfen.
+ #knopf("Beenden", balken: rot, voll: 50%) gedrückt halten, bis der rote Balken voll ist. Erst danach gibt es Punkte für Tabelle und Tipps.

Wer zu früh loslässt, löst nichts aus. Der Knopf zeigt dann "Länger halten".

#hinweis("Erst prüfen, dann beenden")[
  Ein beendetes Spiel lässt sich auf der Seite nicht mehr ändern. Falls es doch passiert: siehe #link(<notfaelle>)[Notfälle].
]

#hinweis("Nur mit einem Gerät leiten")[
  Sonst überschreibt ihr euch gegenseitig die Tore. Die Seite holt sich den Stand nur beim Laden und nach euren eigenen Klicks. Beim Wechsel des Geräts die Seite zuerst neu laden. Ein schon beendetes Spiel kann ein veraltetes Gerät nicht mehr verändern.
]

= KO-Phase

Die Teams der KO-Spiele werden automatisch eingetragen:

- *Nach dem letzten Gruppenspiel* einer Gruppe die Plätze aus dieser Gruppe.
- *Nach jedem Halbfinale* der Sieger ins Finale und der Verlierer ins Spiel um Platz 3.

#table(
  columns: (1fr, 1.4fr, 1.5fr),
  table.header[Turnier][Halbfinale][Weitere Spiele],
  [Eine Gruppe], [1\. gegen 4. \ 2. gegen 3.], [Platz 5: 5. gegen 6. \ Platz 7: 7. gegen 8. \ Platz 9: 9. gegen 10.],
  [Zwei Gruppen], [A1 gegen B2 \ B1 gegen A2], [Platz 5: A3 gegen B3 \ Platz 7: A4 gegen B4 \ Platz 9: A5 gegen B5],
  [Zwei Gruppen mit zwei Viertelfinals], [A1 gegen Sieger aus A3 und B2 \ B1 gegen Sieger aus A2 und B3], [Platz 5: Verlierer der Viertelfinals \ Platz 7: A4 gegen B4 \ Platz 9: A5 gegen B5],
)

Bei anderen Formaten steht in der Übersicht "Von Hand eintragen".

== Teams von Hand ändern

Unter *Spiele* im KO-Spiel ein anderes Team auswählen. Das geht nur, solange das Spiel nicht gestartet ist. Starten lässt es sich erst, wenn beide Teams feststehen. Eure Änderung bleibt stehen und wird nicht automatisch überschrieben. Bereits abgegebene Tipps bleiben beim Spiel, ändert die Teams deshalb möglichst früh.

Der Knopf #knopf("Berechnete Teams eintragen") in der Turnier-Übersicht setzt alle noch nicht gestarteten KO-Spiele auf die berechneten Teams zurück. Von Hand geänderte Plätze werden dabei überschrieben, wie viele steht auf dem Knopf.

== Diese zwei Fälle entscheidet ihr selbst

Dann steht ein gelber Hinweis am KO-Spiel, unter *Spiele* und in der Turnier-Übersicht.

- *Gleichstand in der Gruppe:* Die Tabelle sortiert nach Punkten, Tordifferenz und Toren. Ist alles gleich, zählt nur noch der Name. Entscheidet nach euren Turnierregeln und wählt das Team bei Bedarf von Hand aus.
- *Unentschieden im KO-Spiel:* Dann trägt die Seite niemanden weiter. Wählt den Sieger im nächsten Spiel von Hand aus.

= Turnier-Übersicht

- *Oben:* wie viele Spiele beendet sind, was gerade läuft und was als Nächstes kommt.
- *KO-Phase:* fett das eingetragene Team, darunter woher es kommt. "Zwischenstand" heißt, dass die Gruppe noch nicht fertig ist.
- *Gruppen:* Tabelle und alle Ergebnisse jeder gegen jeden. Grün ist ein Sieg, gelb ein Unentschieden, rot eine Niederlage, blau ein laufendes Spiel. Bei offenen Spielen steht die Uhrzeit.

Trägt jemand auf einem anderen Gerät etwas ein, seht ihr das erst nach dem Neuladen.

= Notfälle, nur über phpMyAdmin <notfaelle>

Den Zugang bekommt ihr vom Betreiber der Seite. Dort die Datenbank `tippspiel` öffnen, sie zuerst unter *Exportieren* sichern und die Befehle dann unter *SQL* eingeben. `123` durch die Nummer des Spiels (`Spielid`) ersetzen.

*Nummer des Spiels finden*

```sql
SELECT s.Spielid, s.Uhrzeit, a.Name AS TeamA, b.Name AS TeamB, s.Status
FROM spiel s LEFT JOIN mannschaft a ON a.Mid = s.MA LEFT JOIN mannschaft b ON b.Mid = s.MB
WHERE s.Tunier = (SELECT MAX(Tid) FROM tunier) ORDER BY s.Uhrzeit;
```

*Beendetes Spiel wieder öffnen*

```sql
UPDATE spiel SET Status = 1 WHERE Spielid = 123;
```

*Versehentlich gestartetes Spiel zurücksetzen*

```sql
UPDATE spiel SET Status = 0, ToreA = NULL, ToreB = NULL WHERE Spielid = 123;
```

Danach die Admin-Seite neu laden und das Spiel wie gewohnt weiterführen. Hat sich dadurch ein Platz in der KO-Phase geändert, in der Turnier-Übersicht #knopf("Berechnete Teams eintragen") klicken.

*Falsch freigeschaltetes Konto wieder sperren*

```sql
UPDATE user SET Enabled = 0 WHERE Username = 'Name des Gastes';
```

Das Konto verschwindet aus dem Ranking und steht beim Barkeeper wieder in der Liste.

= Nach dem Turnier

Den Gewinner tragt ihr in phpMyAdmin in der Tabelle `tunier` in der Spalte `Gewinner` ein, und zwar mit der `Mid` des Teams aus der Tabelle `mannschaft`. Erst dann erscheint er unter *Geschichte* und zählt in der Ewigen Tabelle als Titel.
