"""Wertet die JMeter-Ergebnisse (ergebnisse/lauf-*.jtl) aus: Kennzahlen je Profil und je Schritt,
dazu die häufigsten Fehlerursachen. Schreibt zusätzlich ergebnisse/vergleich.json für die Vergleichsseite.

Aufruf:  python auswerten.py
"""
import csv
import glob
import json
import os
import re
from collections import Counter, defaultdict

ORDNER = os.path.join(os.path.dirname(os.path.abspath(__file__)), 'ergebnisse')


def perzentil(werte, p):
    if not werte:
        return 0
    werte = sorted(werte)
    return werte[min(len(werte) - 1, int(round(p / 100 * (len(werte) - 1))))]


def kennzahlen(zeilen):
    zeiten = [int(z['elapsed']) for z in zeilen]
    fehler = sum(1 for z in zeilen if z['success'] != 'true')
    beginn = min(int(z['timeStamp']) for z in zeilen)
    ende = max(int(z['timeStamp']) + int(z['elapsed']) for z in zeilen)
    return {
        'anfragen': len(zeilen),
        'fehler_prozent': round(100 * fehler / len(zeilen), 1),
        'mittel_ms': round(sum(zeiten) / len(zeiten)),
        'median_ms': perzentil(zeiten, 50),
        'p95_ms': perzentil(zeiten, 95),
        'max_ms': max(zeiten),
        'durchsatz': round(len(zeilen) / max(1, (ende - beginn) / 1000), 1),
        'dauer_s': round((ende - beginn) / 1000),
    }


def fehlerursache(zeile):
    text = (zeile.get('failureMessage') or zeile.get('responseMessage') or '').strip()
    code = zeile.get('responseCode', '')
    if 'timed out' in text.lower() or 'SocketTimeout' in code:
        return 'Zeitüberschreitung (> 30 s)'
    if 'Connection refused' in text or 'refused' in code:
        return 'Verbindung abgelehnt'
    if code.startswith('5'):
        return f'Serverfehler HTTP {code}'
    if 'Anmeldung fehlgeschlagen' in text:
        return 'Anmeldung fehlgeschlagen (Folgefehler)'
    return re.sub(r'\s+', ' ', text)[:70] or f'HTTP {code}'


ergebnis = {}
def profilnummer(pfad):
    return int(re.search(r'lauf-(\d+)\.jtl$', os.path.basename(pfad)).group(1))


for pfad in sorted(glob.glob(os.path.join(ORDNER, 'lauf-*.jtl')), key=profilnummer):
    profil = profilnummer(pfad)
    with open(pfad, encoding='utf-8') as datei:
        # Teilschritte von Weiterleitungen ("02 Anmelden-0", "-1") nicht doppelt zählen
        zeilen = [z for z in csv.DictReader(datei) if not re.search(r'-\d+$', z['label'])]
    gesamt = kennzahlen(zeilen)
    je_schritt = defaultdict(list)
    for z in zeilen:
        je_schritt[z['label']].append(z)
    ursachen = Counter(fehlerursache(z) for z in zeilen if z['success'] != 'true')
    ergebnis[profil] = {'gesamt': gesamt, 'schritte': {k: kennzahlen(v) for k, v in sorted(je_schritt.items())},
                        'ursachen': ursachen.most_common(5)}

    print(f'\n===== {profil} Nutzer: {gesamt["anfragen"]} Anfragen in {gesamt["dauer_s"]} s · '
          f'Fehler {gesamt["fehler_prozent"]} % · Mittel {gesamt["mittel_ms"]} ms · Median {gesamt["median_ms"]} ms · '
          f'95 % {gesamt["p95_ms"]} ms · {gesamt["durchsatz"]} Anfr./s')
    print(f'  {"Schritt":<22}{"Anzahl":>7}{"Fehler %":>9}{"Mittel":>8}{"Median":>8}{"95 %":>8}')
    for name, k in ergebnis[profil]['schritte'].items():
        print(f'  {name:<22}{k["anfragen"]:>7}{k["fehler_prozent"]:>9}{k["mittel_ms"]:>8}{k["median_ms"]:>8}{k["p95_ms"]:>8}')
    for ursache, anzahl in ursachen.most_common(5):
        print(f'  Fehler: {anzahl}× {ursache}')

with open(os.path.join(ORDNER, 'vergleich.json'), 'w', encoding='utf-8') as datei:
    json.dump(ergebnis, datei, ensure_ascii=False, indent=1)
