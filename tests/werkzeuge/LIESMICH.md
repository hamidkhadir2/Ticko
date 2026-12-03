# Ticko – Prüfwerkzeuge

Automatische Prüfungen für Sicherheit, Barrierefreiheit, Responsive Design, Leistung und CSS-Änderungen.
Sie wurden bei der Entwicklung von Version 0.9.0 eingesetzt und lassen sich jederzeit wiederholen.

> **Nur lokal ausführen.** `gesamtcheck.py` meldet sich mit den Demo-Konten an und bricht ab,
> wenn die Adresse nicht `localhost`/`127.0.0.1` ist.

## Voraussetzungen

- Ticko läuft lokal, z. B. `php -S 127.0.0.1:8000 -t public` (Standardadresse der Werkzeuge)
  – andere Adresse: Umgebungsvariable `TICKO_URL` bzw. `--url`
- **Python 3.10+** (nur Standardbibliothek) und **Node.js 22+** (nur eingebaute Module, kein `npm install`)
- **Google Chrome** – anderer Ort: Umgebungsvariable `CHROME_PATH`
- Demo-Daten aus `install.php`; Passwort wird aus `install.php` gelesen oder über `TICKO_TEST_PASSWORT` gesetzt

## Werkzeuge

| Datei | Prüft | Aufruf (im Ordner `tests/werkzeuge`) |
|---|---|---|
| `gesamtcheck.py` | Alle Seiten mit allen drei Rollen: Status, PHP-Warnungen, Sicherheitsheader, doppelte IDs, `alt`, `lang`, genau eine `h1`, **Rechte** (verbotene Seiten → 403/404) | `python gesamtcheck.py --speichern ausgabe/seiten` |
| `a11y-baum.mjs` | Accessibility-Baum (was Screenreader hören): Elemente ohne Namen, Bilder ohne Text, Orientierungsbereiche, Überschriften-Reihenfolge | `node a11y-baum.mjs ausgabe/seiten` |
| `ueberlauf.mjs` | Responsive / WCAG 1.4.10: Seite breiter als Fenster bei 390, 640 (= 200 % Zoom) und 1280 px | `node ueberlauf.mjs ausgabe/seiten` |
| `leistung.mjs` | Core Web Vitals: TTFB, Ladezeit, LCP, CLS, Anfragen, Datenmenge; `--langsam` = Slow 4G + CPU 4× | `node leistung.mjs login.php datenschutz.php --langsam` |
| `ansichten.mjs` | Bildschirmfotos: Windows-Kontrastmodus, 200 % Zoom, Smartphone | `node ansichten.mjs ausgabe/fotos ausgabe/seiten` |
| `stilabbild.mjs` + `stilvergleich.py` | CSS-Regressionstest: berechnete Stile jedes Elements vorher/nachher vergleichen | siehe unten |
| `cdp.mjs` | gemeinsames Hilfsmodul (startet Chrome, Chrome-DevTools-Protokoll) | – |

**Ziele** für die Node-Werkzeuge: Seitennamen (`login.php`), vollständige URLs oder ein Ordner mit gespeicherten Seiten.
Seiten hinter der Anmeldung erreicht man über den Ordner, den `gesamtcheck.py --speichern` anlegt
(die gespeicherten Seiten laden CSS/JS weiterhin vom laufenden Server).

Alle Werkzeuge geben am Ende `== …` aus und liefern den Rückgabewert **0 = in Ordnung**, **1 = Befund** –
damit lassen sie sich später auch in einer CI-Pipeline verwenden.

## Typischer Komplett-Durchlauf

```
cd tests\werkzeuge
python gesamtcheck.py --speichern ausgabe/seiten
node a11y-baum.mjs ausgabe/seiten
node ueberlauf.mjs ausgabe/seiten
node leistung.mjs login.php impressum.php datenschutz.php
```

## CSS gefahrlos ändern (Regressionstest)

```
python gesamtcheck.py --speichern ausgabe/seiten
node stilabbild.mjs ausgabe/vorher.json ausgabe/seiten
   … style.css ändern …
node stilabbild.mjs ausgabe/nachher.json ausgabe/seiten
python stilvergleich.py ausgabe/vorher.json ausgabe/nachher.json
```

`== 0 Abweichungen` bedeutet: Kein Element hat sich in Farbe, Größe oder Position verändert
(geprüft in 1280, 820 und 390 px). Hover-/Fokus-Zustände und Animationen werden dabei nicht erfasst.

## Ergebnisse von Version 0.9.0 (03.12.2026)

- Gesamtcheck: 26 Seiten/Prüfungen, 0 Probleme; Rechte korrekt (403/404)
- Accessibility-Baum: 23 von 23 Seiten ohne Befund
- Überlauf: 0 bei 390 / 640 / 1280 px
- Leistung (lokal): LCP ≈ 0,25 s, CLS 0
- CSS-Bereinigung: 0 Abweichungen in 30 Ansichten

Der Ordner `ausgabe/` steht in `.gitignore`. Lasttests mit JMeter: siehe `../last/LIESMICH.md`.
