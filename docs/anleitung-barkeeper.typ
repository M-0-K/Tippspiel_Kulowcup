#import "vorlage.typ": *

#show: anleitung.with(
  titel: "Anleitung für Barkeeper",
  untertitel: "Konten der Gäste am Ausschank freischalten",
)

Gäste können erst mittippen, wenn ihr Konto am Ausschank freigeschaltet wurde. Das dauert nur ein paar Sekunden.

= Anmelden

Auf der Tippspiel-Seite auf *Login* gehen und als Benutzername genau `Barkeeper` eingeben. Das Passwort bekommt ihr vom Betreiber der Seite.

Ihr landet direkt auf der Freischaltung. Später kommt ihr über *Freischalten* im Menü dorthin zurück.

= Konto freischalten

+ Der Gast registriert sich selbst und nennt euch seinen Benutzernamen.
+ Seite neu laden, damit neue Konten erscheinen.
+ Neben dem richtigen Namen auf *Aktivieren* klicken.
+ Der Knopf wird grün. Der Gast kann sich sofort anmelden und tippen.

#hinweis("Selbst mittippen?")[
  Dafür braucht ihr ein eigenes Konto. In einem Browser geht immer nur eine Anmeldung gleichzeitig, nehmt also ein zweites Gerät oder ein privates Fenster.
]

= Wenn etwas nicht klappt

#table(
  columns: (1fr, 2fr),
  table.header[Problem][Lösung],
  [Name steht nicht in der Liste], [Seite neu laden. Fehlt er weiter, ist das Konto schon frei oder die Registrierung wurde nicht abgeschlossen.],
  [Registrierung wird abgelehnt], [Der Benutzername braucht 4 bis 25 Zeichen, nur Buchstaben ohne Umlaute, Zahlen und Leerzeichen. Das Passwort braucht mindestens 4 Zeichen.],
  [Gast hatte schon beim letzten Turnier ein Konto], [Das alte Konto funktioniert nicht mehr, und der Name ist vergeben. Neu registrieren und einen anderen Namen nehmen.],
  [Falsches Konto freigeschaltet], [Lässt sich auf der Seite nicht zurücknehmen, beim Admin melden.],
  [Gast hat sein Passwort vergessen], [Neues Konto mit anderem Namen anlegen lassen. Eine Funktion zum Zurücksetzen gibt es nicht.],
)
