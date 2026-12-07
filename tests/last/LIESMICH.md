# Ticko – Lasttest mit Apache JMeter

Simuliert gleichzeitige Nutzer, die Ticko typisch benutzen. Jeder virtuelle Nutzer durchläuft:

1. Login-Seite laden (CSRF-Token wird aus dem Formular gelesen)
2. Anmelden → Dashboard
3. **IT-Support/Admin:** IT-Queue · **Mitarbeiter:** Meine Tickets
4. Ein Ticket öffnen
5. Abmelden

Jede Antwort wird geprüft (z. B. „Abmelden“ sichtbar = angemeldet, „#1042“ = richtiges Ticket). Zwischen den Schritten liegen 0,2–0,5 s „Denkzeit“ – bewusst kurz, damit ein Lauf schnell fertig ist.

## Profile

| Profil | Nutzer | Anlauf | Wiederholungen | Anfragen ca. | Dauer ca. | Zweck |
|---|---|---|---|---|---|---|
| `10` | 10 | 5 s | 3 | 150 | 15 s | Funktionsprobe: läuft alles? |
| `50` | 50 | 10 s | 2 | 500 | 15–20 s | normale Bürolast |
| `100` | 100 | 15 s | 2 | 1 000 | 20–30 s | Spitzenlast (Montagmorgen) |
| `1000` | 1000 | 60 s | 1 | 5 000 | 1–2 min | Stresstest: Wo liegt die Grenze? |

Testkonten: `benutzer.csv` (5 aktive Konten aus den Installationsdaten, mehrfach verwendet – jeder virtuelle Nutzer hat trotzdem seine eigene Sitzung). Das Passwort steht **nicht** in den Dateien; es wird beim Start abgefragt (Kommentar oben in `install.php`).

## Einmalige Vorbereitung

1. **Java 17+** installieren (z. B. Eclipse Temurin JRE).
2. **JMeter 5.6.3** von https://jmeter.apache.org herunterladen und nach `C:\tools\apache-jmeter-5.6.3` entpacken
   (anderer Ort: Umgebungsvariable `JMETER_HOME` setzen).
3. **Eigene Testumgebung** – nie gegen die echte Datenbank testen (jeder Login schreibt Protokolleinträge):
   - Projekt nach `C:\xampp\htdocs\ticko-lasttest` kopieren,
   - dort in `config/config.php` `DB_NAME` auf eine Testdatenbank setzen (z. B. `ticko_lasttest`),
   - Testdatenbank aus `database/ticko_install.sql` anlegen (Datenbankname im Skript ersetzen).
   Andere Adresse? → `einstellungen.properties` anpassen (`host`, `port`, `pfad`).
4. Apache in XAMPP starten. Der eingebaute PHP-Server (`php -S`) beantwortet nur eine Anfrage gleichzeitig und ist für Lasttests ungeeignet.

## Starten

```
cd tests\last
start.bat 10
start.bat 50
start.bat 100
start.bat 1000
```

Ergebnis: `ergebnisse\bericht-<profil>\index.html` (Diagramme, Antwortzeiten, Fehlerquote).
Rohdaten: `ergebnisse\lauf-<profil>.jtl`. Der Ordner `ergebnisse/` steht in `.gitignore`.

Oberfläche zum Ansehen/Ändern des Szenarios: `C:\tools\apache-jmeter-5.6.3\bin\jmeter.bat` → *Datei öffnen* → `ticko-last.jmx`.
Für echte Messungen immer ohne Oberfläche (`start.bat`) laufen lassen.

## Bericht lesen

| Kennzahl | Bedeutung | Gut (internes System) |
|---|---|---|
| **Error %** | Anteil fehlgeschlagener Anfragen | 0 % |
| **Average** | mittlere Antwortzeit | < 300 ms |
| **95th pct** | 95 % der Anfragen waren schneller als … | < 1 000 ms |
| **Throughput** | Anfragen pro Sekunde | steigt mit den Nutzern, bis die Grenze erreicht ist |

## Was bei 1000 Nutzern zu erwarten ist

Auf einem einzelnen Rechner (JMeter + Apache + MariaDB zusammen) stößt der Test an Grenzen der Standard-Konfiguration – das ist das eigentliche Ergebnis des Stresstests:

- **MariaDB** erlaubt standardmäßig 151 gleichzeitige Verbindungen (`max_connections`) → Fehler „Too many connections“ möglich.
- **Apache unter Windows** bearbeitet standardmäßig ca. 150 Anfragen gleichzeitig (`ThreadsPerChild`) → Wartezeiten steigen stark.
- JMeter selbst belegt viel Speicher (das Startskript setzt dafür 2 GB).

Für den Projektbericht: Grenze benennen (z. B. „bis 100 gleichzeitige Nutzer unter 300 ms, ab ~X Nutzern steigen Fehlerquote/Antwortzeit“) und begründen.

## Danach aufräumen

Testdatenbank `ticko_lasttest` und Ordner `C:\xampp\htdocs\ticko-lasttest` löschen.

## Auswerten und vergleichen

```
python auswerten.py        # Kennzahlen je Profil und Schritt + Fehlerursachen (→ ergebnisse/vergleich.json)
python vergleich_seite.py  # Vergleichsseite mit Diagrammen (→ ergebnisse/vergleich.html)
```

## Ergebnis vom 03.12.2026 (ein Rechner: JMeter + Apache + MariaDB, Java 11)

| Nutzer | Anfragen | Fehler | Median | 95 % | Anfr./s |
|---|---|---|---|---|---|
| 10 | 150 | 0 % | 79 ms | 1,2 s | 11,6 |
| 50 | 500 | 0 % | 126 ms | 4,0 s | 24,3 |
| 100 | 1 000 | 0 % | 294 ms | 10,2 s | 23,2 |
| 1000 | 5 000 | 46 % | 732 ms | 30 s | 51,7 |

**Engpass: die Anmeldung.** Eine Passwortprüfung mit Argon2id (PHP-Standard: 64 MB, 4 Durchläufe) dauert hier ~445 ms –
gewollt, damit Passwort-Raten teuer ist. Im Szenario meldet sich jeder Nutzer bei jeder Wiederholung neu an; die Logins
stauen sich, alle Seiten danach bleiben schnell (Median 200–300 ms bei 100 Nutzern). Bei 1000 Nutzern sind alle
Apache-Arbeitsplätze mit Logins belegt → Zeitüberschreitungen (> 30 s) und Folgefehler.
Im echten Betrieb meldet man sich einmal am Tag an und arbeitet dann – das Szenario ist bewusst ein ungünstiger Fall.
