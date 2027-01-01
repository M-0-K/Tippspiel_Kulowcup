# ⚽ Tippspiel Kulowcup

![PHP](https://img.shields.io/badge/php-%23777BB4.svg?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/mysql-%2300f.svg?style=for-the-badge&logo=mysql&logoColor=white)
![HTML5](https://img.shields.io/badge/html5-%23E34F26.svg?style=for-the-badge&logo=html5&logoColor=white)
![CSS3](https://img.shields.io/badge/css3-%231572B6.svg?style=for-the-badge&logo=css3&logoColor=white)
![JavaScript](https://img.shields.io/badge/javascript-%23323330.svg?style=for-the-badge&logo=javascript&logoColor=%23F7DF1E)

## 📝 Inhaltsverzeichnis
- [⚽ Tippspiel Kulowcup](#-tippspiel-kulowcup)
  - [📝 Inhaltsverzeichnis](#-inhaltsverzeichnis)
  - [📝 Beschreibung](#-beschreibung)
  - [📁 Projektstruktur \& Architektur](#-projektstruktur--architektur)
  - [🧠 Logischer Programmaufbau (Architektur)](#-logischer-programmaufbau-architektur)
  - [🚀 Installation (für Einsteiger mit XAMPP unter Windows)](#-installation-für-einsteiger-mit-xampp-unter-windows)
  - [📄 Anleitungen als PDF](#-anleitungen-als-pdf)
  - [🤝 Mitwirken](#-mitwirken)

Ein webbasiertes Fußball-Tippspiel für den Kulowcup, entwickelt mit PHP, HTML, CSS und JavaScript.

## 📝 Beschreibung

Dieses Projekt ermöglicht es Benutzern, an einem Fußball-Tippspiel teilzunehmen, Spielergebnisse vorherzusagen und Punkte basierend auf der Genauigkeit ihrer Tipps zu sammeln. Es bietet eine benutzerfreundliche Oberfläche und eine einfache Möglichkeit, den Wettbewerb zu verfolgen.

## 📁 Projektstruktur & Architektur

Das Projekt folgt einer klaren, modularen Struktur. Um die Wartbarkeit zu garantieren, sind Frontend (Design/HTML), Backend-Logik (PHP) und externe Skripte strikt getrennt.

### 📂 Die Ordner- und Dateistruktur

* **`index.html`**: Der zentrale Einstiegspunkt (Weiterleitung) zur Startseite.
* **`css/`**: Beinhaltet alle globalen Stylesheets.
* **`data/`**: Speicherort für statische Medien wie Team-Logos und Platzhalter-Bilder.
* **`DB/`**: Enthält die SQL-Dumps zum initialen Aufsetzen der Datenbankstruktur.
* **`script/`**: Gemeinsame Logik.
  * `bootstrap.php`, `config.php`, `auth.php`, `db_connection.php`: Sitzung, Einstellungen aus der Umgebung, Anmeldung und Rollen, Datenbankverbindung.
  * `spiele.php`, `tipps.php`, `tabellen.php`, `turniere.php`, `prognose.php`, `kophase.php`, `benutzer.php`: Datenbankabfragen und Regeln, nach Thema getrennt.
  * `kulowcup.js`: Gemeinsame JavaScript-Bausteine (API-Zugriff, Spielkarten, Logos).
* **`html/`**: Hier liegt das eigentliche Frontend. `html/default/` enthält den Seitenrahmen (`layout.php` mit `zeigeSeite()`, Kopf, Menü, Fuß) und den Turnierbaum. Für jede Unterseite gibt es einen eigenen Ordner:
  * `[seitenname].php`: Prüft die Berechtigung und ruft `zeigeSeite()` auf.
  * `[seitenname]_content.php`: Enthält das reine HTML-Gerüst der jeweiligen Seite.
  * `[seitenname].js`: Das seitenspezifische JavaScript, welches mit dem Backend kommuniziert.
* **`html/spiele_backend.php`**: Die zentrale JSON-API. Alle Frontend-Skripte rufen diese Datei auf, um Daten zu lesen oder zu schreiben.
* **`docs/`**: Anleitungen für Barkeeper und Admins am Turniertag, siehe [Anleitungen als PDF](#-anleitungen-als-pdf).
* **`tests/`**: Tests für Punkte-, Tabellen-, Prognose- und KO-Regeln, Aufruf mit `php tests/run.php`.

---

## 🧠 Logischer Programmaufbau (Architektur)

Die Anwendung nutzt eine client-server-basierte Architektur. Das Frontend (Browser) kommuniziert asynchron mit der zentralen Backend-Datei (`spiele_backend.php`), welche wiederum die Datenbank abfragt. Das Backend enthält nur das API-Routing und die Prüfung der Eingaben und Rechte, die Abfragen und Regeln liegen in `script/`.

```mermaid

graph TD
    subgraph Frontend
        UI[HTML und CSS]
        JS[JavaScript AJAX]
    end

    subgraph Backend
        API[Action Handler]
        Func[PHP Funktionen in script/]
    end

    DB[(MySQL Datenbank)]

    UI -->|Benutzer klickt| JS
    JS -->|Request| API
    API -->|Nutzt| Func
    Func -->|SQL Query| DB
    DB -->|Daten zurück| Func
    Func -->|Arrays weiter| API
    API -->|JSON Response| JS
    JS -->|Werte in DOM| UI

``` 

## 🚀 Installation 

### Windows mit XAMPP (für Einsteiger) 

#### 1. XAMPP herunterladen und installieren

* Lade XAMPP für Windows von [SourceForge](https://sourceforge.net/projects/xampp/files/) herunter.
  **Tipp:** Die portable Version ist besonders einsteigerfreundlich.
* Entpacke das Archiv in einen Ordner, z. B. `C:\xampp`.
* Führe im entpackten Ordner die Datei `setup_xampp.bat` aus.
* Warte, bis die Einrichtung abgeschlossen ist.

#### 2. XAMPP starten

* Öffne `xampp-control.exe`.
* Starte **Apache** und **MySQL** durch Klick auf „Start“.

#### 3. Datenbank und Benutzer einrichten

1. **phpMyAdmin öffnen:**
   Rufe im Browser [http://localhost/phpmyadmin](http://localhost/phpmyadmin) auf.

2. **Datenbank anlegen:**

   * Klicke auf **„Datenbanken“**.
   * Erstelle eine neue Datenbank mit dem Namen `tippspiel`.

3. **Benutzer anlegen:**

   * Gehe zum Reiter **„Benutzerkonten“**.
   * Klicke auf **„Benutzerkonto hinzufügen“**.
   * Benutzername: `webserver`
   * Hostname: `localhost`
   * Passwort: `changeme`
   * Passwort wiederholen: `changeme`
   * Weise dem Benutzer **alle Rechte** für die Datenbank `tippspiel` zu.
   * Klicke auf **„OK“**.

4. **Datenbankstruktur importieren:**

   * Wähle links die Datenbank `tippspiel` aus.
   * Klicke oben auf **„Importieren“**.
   * Wähle die SQL-Datei aus dem Ordner `DB/` deines Projekts.
   * Klicke auf **„OK“**, um die Tabellen zu importieren.

#### 4. Projektdateien einfügen

* Klone dieses Repository in den `htdocs`-Ordner von XAMPP (z. B. `C:\xampp\htdocs`):

```bash
git clone https://github.com/M-0-K/Tippspiel_Kulowcup.git
```

* Alternativ kannst du das Projekt auch als ZIP-Datei herunterladen und manuell entpacken.

#### 5. Weiterleitung anpassen (optional, aber empfohlen)

Wenn du möchtest, dass beim Aufruf von `http://localhost` direkt dein Tippspiel geöffnet wird, kannst du die `index.php` im `htdocs`-Verzeichnis wie folgt anpassen:

```php
<?php
	if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
		$uri = 'https://';
	} else {
		$uri = 'http://';
	}
	$uri .= $_SERVER['HTTP_HOST'];
	header('Location: ' . $uri . '/Tippspiel_Kulowcup/index.html');
	exit;
?>
```

#### 6. Anwendung im Browser öffnen

* Starte deinen Browser und öffne die Adresse:

```
http://localhost/
```

Die Anwendung sollte nun geladen werden. Falls Fehler auftreten, überprüfe die Zugangsdaten in deiner PHP-Datei (DSN, Benutzername und Passwort) sowie die MySQL-Einstellungen.

### Mit Docker

1. `.env.example` nach `.env` kopieren und alle Passwörter setzen. Ohne diese Werte startet Docker Compose nicht.
2. Im Wurzelverzeichnis `docker compose up -d` ausführen.

Die Webseite ist dann unter http://localhost:50080 und phpMyAdmin unter http://localhost:50081 erreichbar. In phpMyAdmin meldest du dich mit `DB_USER` und `DB_PASSWORD` aus der `.env` an, `root` ist dort gesperrt.

Beim ersten Start wird `DB/Backup_WKulowcup2026.sql` eingespielt. Die Passwörter der Benutzer sind darin entfernt, mit den alten Konten kann sich also niemand anmelden.

#### Bestehende Installation umstellen

MariaDB übernimmt Passwörter nur beim allerersten Start. Gibt es das Volume `mysqldata` schon, trägst du in der `.env` zuerst die bisherigen Datenbank-Passwörter ein und änderst sie danach in der Datenbank:

```bash
docker compose exec db mariadb -u root -p
```

```sql
ALTER USER 'webserver'@'%' IDENTIFIED BY 'neues-passwort';
ALTER USER 'root'@'%' IDENTIFIED BY 'neues-root-passwort';
ALTER USER 'root'@'localhost' IDENTIFIED BY 'neues-root-passwort';
```

Anschließend die neuen Werte in die `.env` eintragen und `docker compose up -d` ausführen.

#### Von außen erreichbar machen (Cloudflare-Tunnel)

Webseite und phpMyAdmin laufen über denselben Tunnel, am Router muss kein Port geöffnet werden.

1. `CF_TUNNEL_TOKEN` in der `.env` setzen und starten:

   ```bash
   docker compose --profile tunnel up -d
   ```

2. Im Cloudflare-Dashboard beim Tunnel unter **Public Hostnames** (je nach Oberfläche **Published application routes**) eintragen:

   | Hostname | Dienst |
   | --- | --- |
   | `kulowcup.win` | `http://web:80` |
   | `db.kulowcup.win` | `http://phpmyadmin:80` |

3. Für `db.kulowcup.win` unter **Zero Trust > Access > Applications** eine Anwendung anlegen, die nur eure E-Mail-Adressen zulässt. Sonst ist das Datenbank-Passwort der einzige Schutz vor dem Internet. Am besten vor Schritt 2 einrichten.

Auf einem Server kannst du die Zusatzdienste mit `COMPOSE_PROFILES=development,tunnel` in der `.env` fest einschalten. Dann startet `docker compose up -d` alles.

#### Hotfixes mit VS Code im Browser

1. `CODE_SERVER_PASSWORD` in der `.env` setzen und starten:

   ```bash
   docker compose --profile development up -d --build
   ```

2. http://localhost:50082 öffnen und mit dem Passwort anmelden. Auf einem Server braucht es davor HTTPS (Reverse Proxy), sonst sperrt der Browser Git Graph, GitLens und die Zwischenablage.
3. Änderungen an PHP, JavaScript und CSS sind nach dem Speichern sofort live. Im Terminal prüft `php tests/run.php` die Rechenregeln.
4. Hotfixes danach committen und pushen, sonst blockieren sie den nächsten `git pull`.

Der code-server sieht das ganze Projekt samt `.env`. Er darf deshalb nie über den Tunnel ins Internet.

#### Turnierdaten sichern

```bash
docker exec tippspiel_mariadb sh -c 'mariadb-dump -uroot -p"$MYSQL_ROOT_PASSWORD" tippspiel' > ../tippspiel_$(date +%F_%H%M).sql
```

Die Datei gehört nicht ins Repo, darin stehen Benutzernamen und Passwort-Hashes. `docker compose down` behält die Datenbank, `docker compose down -v` löscht sie.

---

## 📄 Anleitungen als PDF

Die Anleitungen für Barkeeper und Admins sind mit [Typst](https://typst.app) geschrieben. `docs/vorlage.typ` enthält das gemeinsame Aussehen.

Typst einmalig installieren und das Terminal danach neu öffnen:

```powershell
winget install --id Typst.Typst -e
```

PDFs zum Verschicken erzeugen, sie liegen danach in `docs/`:

```powershell
typst compile docs/anleitung-barkeeper.typ
typst compile docs/anleitung-admin.typ
```

---

## 🤝 Mitwirken

Beiträge sind willkommen! Wenn du Verbesserungen vorschlagen oder Fehler melden möchtest, eröffne bitte ein [Issue](https://github.com/M-0-K/Tippspiel_Kulowcup/issues) oder erstelle einen Pull Request.

