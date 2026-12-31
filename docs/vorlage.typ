// Gemeinsames Aussehen der Anleitungen. Wird nicht selbst übersetzt, sondern von den Anleitungen eingebunden.

#let blau = rgb("#1d4ed8")
#let gruen = rgb("#15803d")
#let rot = rgb("#dc2626")
#let grau = rgb("#64748b")
#let dunkel = rgb("#16213e")

#let anleitung(titel: "", untertitel: "", inhalt) = {
  set document(title: "Kulowcup Tippspiel: " + titel)
  set page(
    paper: "a4",
    margin: (x: 1.8cm, top: 1.5cm, bottom: 1.7cm),
    footer: context align(center, text(8.5pt, grau)[
      Kulowcup Tippspiel · #titel · Seite #counter(page).display() von #counter(page).final().first()
    ]),
  )
  set text(font: ("Segoe UI", "Liberation Sans", "Arial"), size: 10pt, lang: "de", fill: rgb("#1f2937"))
  set par(leading: 0.65em, spacing: 0.95em)
  set list(indent: 0.4em, spacing: 0.8em)
  set enum(indent: 0.4em, spacing: 0.9em, numbering: n => text(blau, weight: "bold")[#n.])
  set table(
    inset: 6.5pt,
    align: left + horizon,
    stroke: (x: none, y: 0.5pt + rgb("#cbd5e1")),
    fill: (_, y) => if y == 0 { dunkel } else if calc.even(y) { rgb("#f1f5f9") },
  )
  show table: set block(breakable: false)
  show table.cell.where(y: 0): set text(white, weight: "bold")
  show heading.where(level: 1): it => block(above: 1.25em, below: 0.7em, text(15pt, dunkel, it.body))
  show heading.where(level: 2): it => block(above: 1.2em, below: 0.7em, text(12pt, blau, it.body))
  show link: set text(blau)

  block(width: 100%, inset: (x: 18pt, y: 16pt), radius: 8pt, fill: dunkel)[
    #set text(white)
    #text(10pt, rgb("#93c5fd"), weight: "bold")[KULOWCUP TIPPSPIEL] \
    #text(22pt, weight: "bold", titel) \
    #untertitel
  ]
  v(0.4em)
  inhalt
}

// Knopf wie auf der Website. "voll" füllt den Balken der Halteknöpfe, zum Beispiel 50%.
#let knopf(beschriftung, farbe: blau, balken: none, voll: 0%) = box(
  radius: 3pt,
  inset: (x: 6pt),
  outset: (y: 3pt), // vergrößert den Knopf, ohne den Zeilenabstand zu ändern
  fill: if balken == none { farbe } else {
    gradient.linear((balken, 0%), (balken, voll), (farbe, voll), (farbe, 100%))
  },
  text(white, size: 0.88em, weight: "bold", beschriftung),
)

#let hinweis(titel, inhalt) = block(
  width: 100%,
  breakable: false,
  inset: 11pt,
  radius: 5pt,
  fill: rgb("#fef3c7"),
  stroke: (left: 3pt + rgb("#d97706")),
)[*#titel* \ #inhalt]
