# Ticko – Benutzerhandbuch

Ticko ist das interne IT-Ticketsystem. Mitarbeitende melden IT-Probleme als **Ticket**, der **IT-Support** bearbeitet sie, die **Administration** verwaltet Benutzer und Kategorien.

---

## 1. Rollen auf einen Blick

| Aufgabe | Mitarbeiter | IT-Support | Admin |
|---|:---:|:---:|:---:|
| Dashboard mit eigenen Kennzahlen | ✓ | – | – |
| Dashboard mit Gesamtzahlen | – | ✓ | ✓ |
| Ticket erstellen | ✓ | – | – |
| Eigene Tickets sehen („Meine Tickets“) | ✓ | – | – |
| Alle Tickets sehen („IT-Queue“) | – | ✓ | ✓ |
| Auf Tickets antworten | ✓ (eigene) | ✓ | ✓ |
| Interne Notiz schreiben (nur IT sichtbar) | – | ✓ | ✓ |
| Ticket sich selbst zuweisen („Mir zuweisen“) | – | ✓ | ✓ |
| Status, Priorität, Zuständigkeit ändern | – | ✓ | ✓ |
| Lösung bestätigen und Ticket schließen | ✓ (eigene) | – | – |
| Benutzer anlegen, Rolle ändern, (de)aktivieren | – | – | ✓ |
| Kategorien anlegen, bearbeiten, löschen | – | – | ✓ |

Woran erkenne ich meine Rolle? Oben links in der Seitenleiste und in der Pfadleiste steht der Bereich – **Mitarbeiter-Bereich**, **Support-Bereich** oder **Admin-Bereich** – mit einem eigenen Profilbild (hellblau = Mitarbeiter, blau mit Headset = Support, dunkelblau mit Schild = Admin).

---

## 2. Anmelden

1. `login.php` öffnen, dienstliche E-Mail und Passwort eingeben.
2. **Erste Anmeldung:** Ticko verlangt sofort ein eigenes Passwort – mindestens **15 Zeichen**, höchstens 64. Ein Satz ist leichter zu merken als kryptische Zeichen.
3. Nach **5 Fehlversuchen** ist die Anmeldung für **15 Minuten** gesperrt.
4. Nach **30 Minuten ohne Aktivität** endet die Sitzung automatisch.
5. Abmelden: unten in der Seitenleiste auf **Abmelden**.

Konten werden nur von der Administration angelegt – eine Selbstregistrierung gibt es nicht.

---

## 3. Mitarbeiter

**Menü:** Dashboard · Meine Tickets · Ticket erstellen

### Ticket erstellen
1. **Ticket erstellen** öffnen.
2. **Betreff** (max. 150 Zeichen), **Kategorie**, **Priorität** und **Beschreibung** (max. 5000 Zeichen) ausfüllen. Tipp: Was ist passiert? Seit wann? Was haben Sie schon versucht?
3. Absenden – das Ticket hat jetzt den Status **Offen**.

### Tickets verfolgen
- **Meine Tickets** zeigt alle eigenen Tickets mit den Filtern **Alle**, **Offen** und **Gelöst**.
- Das Suchfeld filtert die Tabelle schon **beim Tippen**.
- Ein Klick **irgendwo in die Zeile** öffnet das Ticket.

### Auf Rückfragen antworten
- Steht ein Ticket auf **Wartend**, hat die IT eine Frage gestellt. Sobald Sie antworten, geht es automatisch zurück auf **In Bearbeitung**.

### Lösung bestätigen
- Hat die IT das Ticket auf **Gelöst** gesetzt, steht die Lösung grün im Verlauf.
- Funktioniert alles: **Lösung bestätigen** – das Ticket wird **geschlossen**.
- Geschlossene Tickets können nicht mehr beantwortet werden.

### Neuigkeiten
- Eine **rote Zahl** neben „Meine Tickets“ und neben dem Betreff zeigt **neue Antworten** der IT, die Sie noch nicht gelesen haben. Sie verschwindet, sobald Sie das Ticket öffnen.

---

## 4. IT-Support

**Menü:** Dashboard · IT-Queue

### Dashboard
- Kennzahlen: **Tickets gesamt**, **Offen**, **Kritisch**, **Nicht zugewiesen** und die zuletzt aktualisierten Tickets.

### IT-Queue
- Filter: Alle · Offen · Nicht zugewiesen · Mir zugewiesen · Kritisch · Gelöst.
- Sortierung: **kritische Tickets zuerst**, danach die neuesten.
- Suchfeld (Betreff oder Name) filtert sofort beim Tippen; mit Enter wird auf dem Server gesucht.
- **Mir zuweisen:** übernimmt ein freies Ticket. Ein offenes Ticket springt dabei automatisch auf **In Bearbeitung**. Hat jemand anderes es gleichzeitig übernommen, erscheint ein Hinweis – doppelte Zuweisung ist ausgeschlossen.
- **Rote Zahl** neben „IT-Queue“: neue Tickets, die Sie noch nicht geöffnet haben, plus neue Nachrichten. In der Tabelle markiert **NEU** ein noch nicht geöffnetes Ticket.

### Ticket bearbeiten (Panel „Ticketdaten“ rechts)
- **Status** – nur erlaubte Wechsel werden angeboten (siehe Abschnitt 6).
- **Priorität** – Niedrig, Mittel, Hoch, Kritisch.
- **Zugewiesen an** – nur aktive IT-Support- oder Admin-Konten.
- **Lösung** – Pflichtfeld, wenn Sie auf **Gelöst** setzen (max. 2000 Zeichen).
- **Änderungen speichern** – jeder Statuswechsel wird im Verlauf festgehalten.

### Antworten und interne Notizen
- **Antwort senden:** sieht die meldende Person (blau hinterlegt im Verlauf).
- **Als interne Notiz speichern:** nur für IT und Admin sichtbar (gelb, gestrichelt, mit Schloss).

---

## 5. Admin

**Menü:** Dashboard · IT-Queue · Benutzer · Kategorien

Der Admin kann **alles, was der IT-Support kann** (Abschnitt 4), und zusätzlich:

### Benutzerverwaltung
- **Benutzer anlegen:** Name, E-Mail, Rolle und **Startpasswort** (mind. 15 Zeichen). Die Person muss es bei der ersten Anmeldung ändern.
- **Rolle ändern:** Auswahl in der Zeile und **Ändern**. Die eigene Rolle kann nicht geändert werden („du“).
- **Deaktivieren / Aktivieren:** Deaktivierte Konten können sich nicht mehr anmelden; ihre Tickets bleiben erhalten. Vor dem Deaktivieren fragt Ticko nach.

### Kategorienverwaltung
- Kategorien **anlegen** und **bearbeiten** (Name, Beschreibung).
- **Löschen** nur, wenn der Kategorie **keine Tickets** zugeordnet sind – sonst steht „nicht löschbar“ in der Zeile.

---

## 6. Lebenszyklus eines Tickets

```
Offen ──► In Bearbeitung ──► Gelöst ──► Geschlossen
              ▲   │            │
              │   ▼            │
              Wartend          └──► In Bearbeitung (wieder geöffnet)
```

| Von | Erlaubt nach | Wer |
|---|---|---|
| Offen | In Bearbeitung | IT (auch automatisch bei „Mir zuweisen“) |
| In Bearbeitung | Wartend, Gelöst | IT |
| Wartend | In Bearbeitung | IT, oder automatisch durch Antwort des Mitarbeiters |
| Gelöst | Geschlossen | Mitarbeiter („Lösung bestätigen“) oder IT |
| Gelöst | In Bearbeitung | IT (Problem besteht weiter) |
| Geschlossen | – | Endzustand |

---

## 7. Bedienhinweise

- **Ganze Tabellenzeile anklickbar:** öffnet das Ticket. Strg/Cmd + Klick öffnet es in einem neuen Tab.
- **Tabellenkopf bleibt stehen** beim Scrollen langer Listen (auf breiten Bildschirmen).
- **Grüne Erfolgsmeldungen** verschwinden nach 2 Sekunden, **rote Fehlermeldungen** bleiben stehen.
- **Tastatur:** „Zum Inhalt springen“ erscheint mit der Tab-Taste; alle Funktionen sind ohne Maus erreichbar.
- **Bewegung reduzieren:** Ist diese Einstellung im Betriebssystem aktiv, schaltet Ticko alle Animationen ab.
- **Mobil:** Die Seitenleiste wird zur Leiste oben, breite Tabellen lassen sich seitlich wischen.

---

## 8. Testkonten (nur lokale Installation)

Nach `install.php?mode=install` stehen Testkonten bereit: ein Admin, zwei IT-Support-Konten und drei Mitarbeiter-Konten. E-Mail-Adressen und das gemeinsame Demo-Passwort stehen im Kommentar oben in `install.php`. Die Demodaten gelten nach der Installation als **gelesen** – rote Zähler erscheinen erst für echte neue Tickets und Nachrichten.

---

## 9. Rechtliches

Impressum und Datenschutzerklärung sind über den Footer jeder Seite erreichbar – auch ohne Anmeldung.

Protokolle werden automatisch bereinigt (nach jeder erfolgreichen Anmeldung): Anmeldeversuche nach 30 Tagen gelöscht, im Sicherheitsprotokoll die IP-Adresse nach 90 Tagen anonymisiert und der Eintrag nach 365 Tagen gelöscht. Die Fristen stehen in `config/config.php`. Die Firmenangaben dort sind fiktive Beispieldaten (Ausbildungsprojekt).
