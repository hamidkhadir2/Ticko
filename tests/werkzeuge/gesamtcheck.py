"""Gesamtcheck für Ticko – NUR gegen eine lokale Entwicklungs- oder Testinstallation ausführen.

Meldet sich mit jeder Demo-Rolle an (Admin, IT-Support, Mitarbeiter), ruft alle Seiten ab und prüft:
  * HTTP-Status, PHP-Warnungen/Fehler im HTML
  * Sicherheitsheader (CSP, X-Frame-Options, nosniff, X-Robots-Tag)
  * doppelte id-Attribute, <img> ohne alt, lang="de", genau eine <h1>, leere Links
  * Rechte: verbotene Seiten müssen 302/403/404 liefern (z. B. Mitarbeiter → IT-Queue)
  * eigene 404-Seite für unbekannte Adressen (nur unter Apache mit public/.htaccess)

Aufruf:
  python gesamtcheck.py [--url http://127.0.0.1:8000/] [--speichern ORDNER]
  --speichern: abgerufene Seiten als HTML ablegen (für a11y-baum.mjs, ueberlauf.mjs, stilabbild.mjs)

Passwort der Demo-Konten: Umgebungsvariable TICKO_TEST_PASSWORT, sonst aus install.php (DEMO_PASSWORT).
Rückgabe: 0 = alles in Ordnung, 1 = Probleme gefunden
"""
import argparse
import http.cookiejar
import os
import re
import sys
import urllib.error
import urllib.parse
import urllib.request
from collections import Counter

PROJEKT = os.path.abspath(os.path.join(os.path.dirname(__file__), '..', '..'))
SICHERHEITSHEADER = ('content-security-policy', 'x-frame-options', 'x-content-type-options', 'x-robots-tag')
PHP_MELDUNGEN = ('Warning:', 'Notice:', 'Deprecated:', 'Fatal error', 'Uncaught', 'Stack trace')

ROLLEN = {
    'admin': ('admin@ticko.local', ['dashboard.php', 'queue.php', 'ticket.php?id=1042', 'admin_benutzer.php',
                                    'admin_kategorien.php', 'admin_kategorien.php?bearbeiten=1', 'ticket_neu.php',
                                    'passwort_aendern.php', 'impressum.php', 'datenschutz.php']),
    'support': ('murat.yilmaz@ticko.local', ['dashboard.php', 'queue.php', 'queue.php?filter=mir',
                                             'queue.php?filter=alle&q=drucker', 'ticket.php?id=1043']),
    'employee': ('sabine.klein@ticko.local', ['dashboard.php', 'meine_tickets.php', 'meine_tickets.php?filter=geloest',
                                              'ticket_neu.php', 'ticket.php?id=1042']),
}
VERBOTEN = {
    'employee': ['queue.php', 'admin_benutzer.php', 'admin_kategorien.php', 'ticket.php?id=1043'],
    'support': ['admin_benutzer.php', 'admin_kategorien.php'],
}
OEFFENTLICH = [('login.php', 200), ('impressum.php', 200), ('datenschutz.php', 200),
               ('dashboard.php', 302), ('queue.php', 302), ('robots.txt', 200)]


class OhneWeiterleitung(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *args, **kwargs):
        return None


class Pruefer:
    def __init__(self, basis, speicherordner):
        self.basis = basis
        self.speicherordner = speicherordner
        self.probleme = 0
        if speicherordner:
            os.makedirs(speicherordner, exist_ok=True)

    def oeffner(self, jar, weiterleiten=True):
        handler = [urllib.request.HTTPCookieProcessor(jar)]
        if not weiterleiten:
            handler.append(OhneWeiterleitung())
        return urllib.request.build_opener(*handler)

    def holen(self, oeffner, pfad, daten=None):
        """Gibt (status, header_klein, html) zurück; Header-Namen in Kleinbuchstaben."""
        kodiert = urllib.parse.urlencode(daten).encode() if daten else None
        try:
            antwort = oeffner.open(self.basis + pfad, data=kodiert, timeout=20)
            return antwort.status, {k.lower(): v for k, v in antwort.headers.items()}, antwort.read().decode('utf-8', 'replace')
        except urllib.error.HTTPError as fehler:
            return fehler.code, {k.lower(): v for k, v in fehler.headers.items()}, fehler.read().decode('utf-8', 'replace')

    def melden(self, ok, text):
        print(f'{"OK " if ok else "!! "} {text}')
        if not ok:
            self.probleme += 1

    def seite_pruefen(self, name, status, kopf, html, erwartet=200):
        befunde = [f'Status {status} statt {erwartet}'] if status != erwartet else []
        befunde += [f'PHP-Meldung „{m}“' for m in PHP_MELDUNGEN if m in html]
        if status == 200 and 'text/html' in kopf.get('content-type', ''):
            befunde += [f'Header {h} fehlt' for h in SICHERHEITSHEADER if h not in kopf]
            doppelt = [i for i, n in Counter(re.findall(r'\sid="([^"]+)"', html)).items() if n > 1]
            if doppelt:
                befunde.append('doppelte id: ' + ', '.join(doppelt[:5]))
            if any('alt=' not in img for img in re.findall(r'<img\b[^>]*>', html)):
                befunde.append('<img> ohne alt')
            if '<html lang="de"' not in html:
                befunde.append('lang="de" fehlt')
            anzahl_h1 = len(re.findall(r'<h1\b', html))
            if anzahl_h1 != 1:
                befunde.append(f'{anzahl_h1}× <h1>')
            if re.search(r'<a\b[^>]*>\s*</a>', html):
                befunde.append('leerer Link')
            self.speichern(name, html)
        self.melden(not befunde, f'{name:<40} {status}  {"; ".join(befunde)}')

    def speichern(self, name, html):
        if not self.speicherordner:
            return
        pfad = os.path.join(self.speicherordner, name + '.html')
        with open(pfad, 'w', encoding='utf-8') as datei:
            datei.write(html.replace('<head>', f'<head><base href="{self.basis}">', 1))

    def anmelden(self, oeffner, email, passwort):
        _, _, login = self.holen(oeffner, 'login.php')
        token = re.search(r'name="csrf_token" value="([^"]+)"', login)
        if not token:
            return False, ''
        _, _, html = self.holen(oeffner, 'login.php', {'csrf_token': token.group(1), 'email': email, 'passwort': passwort})
        return 'Abmelden' in html, html


def passwort_ermitteln():
    if os.environ.get('TICKO_TEST_PASSWORT'):
        return os.environ['TICKO_TEST_PASSWORT']
    with open(os.path.join(PROJEKT, 'install.php'), encoding='utf-8') as datei:
        treffer = re.search(r"const DEMO_PASSWORT = '([^']+)'", datei.read())
    if not treffer:
        sys.exit('Demo-Passwort nicht gefunden – TICKO_TEST_PASSWORT setzen.')
    return treffer.group(1)


def main():
    parser = argparse.ArgumentParser(description='Ticko Gesamtcheck (nur lokal!)')
    parser.add_argument('--url', default=os.environ.get('TICKO_URL', 'http://127.0.0.1:8000/'))
    parser.add_argument('--speichern', metavar='ORDNER')
    argumente = parser.parse_args()
    basis = argumente.url.rstrip('/') + '/'
    if not re.match(r'https?://(127\.0\.0\.1|localhost|\[::1\])(:\d+)?/', basis):
        sys.exit('Abbruch: nur gegen localhost erlaubt (erzeugt Anmeldungen mit Demo-Konten).')

    pruefer = Pruefer(basis, argumente.speichern)
    passwort = passwort_ermitteln()

    print('--- ohne Anmeldung')
    for pfad, erwartet in OEFFENTLICH:
        status, kopf, html = pruefer.holen(pruefer.oeffner(http.cookiejar.CookieJar(), weiterleiten=False), pfad)
        pruefer.seite_pruefen('oeffentlich-' + pfad.replace('.php', ''), status, kopf, html, erwartet)

    for rolle, (email, seiten) in ROLLEN.items():
        jar = http.cookiejar.CookieJar()
        oeffner = pruefer.oeffner(jar)
        angemeldet, _ = pruefer.anmelden(oeffner, email, passwort)
        print(f'--- {rolle} ({email})')
        pruefer.melden(angemeldet, 'Anmeldung')
        if not angemeldet:
            continue
        for pfad in seiten:
            status, kopf, html = pruefer.holen(oeffner, pfad)
            name = f'{rolle}-' + re.sub(r'[^a-z0-9]+', '-', pfad.replace('.php', '')).strip('-')
            pruefer.seite_pruefen(name, status, kopf, html)
        ohne = pruefer.oeffner(jar, weiterleiten=False)
        for pfad in VERBOTEN.get(rolle, []):
            status, _, _ = pruefer.holen(ohne, pfad)
            pruefer.melden(status in (302, 403, 404), f'{rolle} darf {pfad} nicht → Status {status}')
        _, _, seite = pruefer.holen(oeffner, 'dashboard.php')
        token = re.search(r'name="csrf_token" value="([^"]+)"', seite)
        if token:
            pruefer.holen(oeffner, 'logout.php', {'csrf_token': token.group(1)})

    status, _, _ = pruefer.holen(pruefer.oeffner(http.cookiejar.CookieJar()), 'gibt-es-nicht.php')
    print(f'{"OK " if status == 404 else "?? "} unbekannte Seite → {status}'
          + ('' if status == 404 else '  (eigene 404-Seite nur unter Apache)'))

    print(f'== {pruefer.probleme} Probleme')
    sys.exit(1 if pruefer.probleme else 0)


if __name__ == '__main__':
    main()
