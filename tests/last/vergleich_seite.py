"""Erzeugt ergebnisse/vergleich.html aus ergebnisse/vergleich.json (vorher: python auswerten.py).
Reines HTML + SVG, keine externen Dateien – lässt sich direkt im Browser öffnen oder in den Bericht übernehmen.

Aufruf:  python vergleich_seite.py
"""
import html
import json
import math
import os

ORDNER = os.path.join(os.path.dirname(os.path.abspath(__file__)), 'ergebnisse')
daten = {int(k): v for k, v in json.load(open(os.path.join(ORDNER, 'vergleich.json'), encoding='utf-8')).items()}
profile = sorted(daten)
SCHRITTE = ['01 Login-Seite', '02 Anmelden', '03 IT-Queue', '03 Meine Tickets', '04 Ticket öffnen', '05 Abmelden']


def ms(w):
    return f'{w / 1000:.1f} s'.replace('.', ',') if w >= 1000 else f'{w} ms'


def zahl(w):
    return (f'{w:.0f}' if float(w).is_integer() else f'{w:.1f}').replace('.', ',')


def gruppen_balken_log(titel, gruppen, reihen, beschriftung):
    """Gruppierte Balken auf logarithmischer Achse (Werte über mehrere Zehnerpotenzen)."""
    breite, hoehe, links, unten, oben = 640, 300, 56, 40, 24
    plot_h = hoehe - unten - oben
    lo, hi = 10, 100000
    y = lambda v: oben + plot_h * (1 - (math.log10(max(v, lo)) - math.log10(lo)) / (math.log10(hi) - math.log10(lo)))
    teile = [f'<svg viewBox="0 0 {breite} {hoehe}" role="img" aria-labelledby="t-{id(titel)}"><title id="t-{id(titel)}">{html.escape(titel)}</title>']
    for t, txt in [(10, '10 ms'), (100, '100 ms'), (1000, '1 s'), (10000, '10 s'), (100000, '100 s')]:
        teile.append(f'<line class="gitter" x1="{links}" x2="{breite - 8}" y1="{y(t):.1f}" y2="{y(t):.1f}"/>'
                     f'<text class="achse" x="{links - 8}" y="{y(t) + 4:.1f}" text-anchor="end">{txt}</text>')
    gruppe_b = (breite - links - 16) / len(gruppen)
    balken_b = min(52, (gruppe_b - 16) / len(reihen))
    for gi, g in enumerate(gruppen):
        x0 = links + gi * gruppe_b + (gruppe_b - balken_b * len(reihen) - 2 * (len(reihen) - 1)) / 2
        for ri, (name, klasse, werte) in enumerate(reihen):
            v = werte[gi]
            x = x0 + ri * (balken_b + 2)
            teile.append(f'<rect class="{klasse}" x="{x:.1f}" y="{y(v):.1f}" width="{balken_b:.1f}" height="{oben + plot_h - y(v):.1f}" rx="4">'
                         f'<title>{html.escape(beschriftung(g))} · {name}: {ms(v)}</title></rect>'
                         f'<text class="wert" x="{x + balken_b / 2:.1f}" y="{y(v) - 5:.1f}" text-anchor="middle">{ms(v)}</text>')
        teile.append(f'<text class="achse" x="{links + gi * gruppe_b + gruppe_b / 2:.1f}" y="{hoehe - 14}" text-anchor="middle">{html.escape(beschriftung(g))}</text>')
    teile.append(f'<line class="basis" x1="{links}" x2="{breite - 8}" y1="{oben + plot_h}" y2="{oben + plot_h}"/></svg>')
    return ''.join(teile)


def runde_hoch(wert):
    """Nächster „glatter“ Achsenwert (1, 2, 2,5, 5 × 10^n), damit die Achse runde Zahlen zeigt."""
    stufe = 10 ** math.floor(math.log10(wert))
    return next(f * stufe for f in (1, 2, 2.5, 5, 10) if f * stufe >= wert)


def balken(titel, gruppen, werte, klasse, format_wert, beschriftung, maximum=None):
    breite, hoehe, links, unten, oben = 420, 240, 52, 36, 24
    plot_h = hoehe - unten - oben
    hoechst = maximum or runde_hoch(max(max(werte), 1) * 1.1)
    y = lambda v: oben + plot_h * (1 - v / hoechst)
    teile = [f'<svg viewBox="0 0 {breite} {hoehe}" role="img" aria-labelledby="t-{id(titel)}"><title id="t-{id(titel)}">{html.escape(titel)}</title>']
    for i in range(5):
        t = hoechst * i / 4
        teile.append(f'<line class="gitter" x1="{links}" x2="{breite - 8}" y1="{y(t):.1f}" y2="{y(t):.1f}"/>'
                     f'<text class="achse" x="{links - 8}" y="{y(t) + 4:.1f}" text-anchor="end">{format_wert(t)}</text>')
    gruppe_b = (breite - links - 16) / len(gruppen)
    balken_b = min(56, gruppe_b - 24)
    for gi, g in enumerate(gruppen):
        v = werte[gi]
        x = links + gi * gruppe_b + (gruppe_b - balken_b) / 2
        hoehe_b = max(oben + plot_h - y(v), 0)
        teile.append(f'<rect class="{klasse}" x="{x:.1f}" y="{oben + plot_h - hoehe_b:.1f}" width="{balken_b:.1f}" height="{hoehe_b:.1f}" rx="4">'
                     f'<title>{html.escape(beschriftung(g))}: {format_wert(v)}</title></rect>'
                     f'<text class="wert" x="{x + balken_b / 2:.1f}" y="{oben + plot_h - hoehe_b - 6:.1f}" text-anchor="middle">{format_wert(v)}</text>'
                     f'<text class="achse" x="{x + balken_b / 2:.1f}" y="{hoehe - 14}" text-anchor="middle">{html.escape(beschriftung(g))}</text>')
    teile.append(f'<line class="basis" x1="{links}" x2="{breite - 8}" y1="{oben + plot_h}" y2="{oben + plot_h}"/></svg>')
    return ''.join(teile)


nutzer = lambda p: f'{p} Nutzer'
diagramm_zeit = gruppen_balken_log(
    'Antwortzeit nach Nutzerzahl: Median und 95-%-Wert, logarithmische Achse', profile,
    [('Median', 'reihe-1', [daten[p]['gesamt']['median_ms'] for p in profile]),
     ('95 %', 'reihe-2', [daten[p]['gesamt']['p95_ms'] for p in profile])], nutzer)
diagramm_fehler = balken('Fehlerquote nach Nutzerzahl', profile, [daten[p]['gesamt']['fehler_prozent'] for p in profile],
                         'reihe-1', lambda v: zahl(v) + ' %', nutzer, maximum=100)
diagramm_durchsatz = balken('Durchsatz nach Nutzerzahl (Anfragen pro Sekunde)', profile,
                            [daten[p]['gesamt']['durchsatz'] for p in profile], 'reihe-1', lambda v: zahl(v) + '/s', nutzer)
profil_schritte = 100 if 100 in daten else profile[-1]
schritte = [s for s in SCHRITTE if s in daten[profil_schritte]['schritte']]
diagramm_schritte = gruppen_balken_log(
    f'Antwortzeit je Schritt bei {profil_schritte} Nutzern', schritte,
    [('Median', 'reihe-1', [daten[profil_schritte]['schritte'][s]['median_ms'] for s in schritte]),
     ('95 %', 'reihe-2', [daten[profil_schritte]['schritte'][s]['p95_ms'] for s in schritte])], lambda s: s[3:])

zeilen = ''.join(
    f'<tr><th scope="row">{p}</th><td>{d["anfragen"]}</td><td>{d["dauer_s"]} s</td><td>{zahl(d["fehler_prozent"])} %</td>'
    f'<td>{ms(d["median_ms"])}</td><td>{ms(d["p95_ms"])}</td><td>{ms(d["max_ms"])}</td><td>{zahl(d["durchsatz"])}</td></tr>'
    for p in profile for d in [daten[p]['gesamt']])
ursachen = ''.join(f'<li><b>{p} Nutzer:</b> ' + '; '.join(f'{n}× {html.escape(u)}' for u, n in daten[p]['ursachen']) + '</li>'
                   for p in profile if daten[p]['ursachen'])
legende = '<p class="legende"><span class="punkt reihe-1"></span>Median (typische Anfrage) <span class="punkt reihe-2"></span>95 % (langsamste 5 % ausgenommen)</p>'

seite = f'''<!DOCTYPE html>
<html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Ticko Lasttest – Vergleich</title>
<style>
:root {{ color-scheme: light; --flaeche: #ffffff; --seite: #f4f5f7; --text: #191919; --text-2: #5e6c84; --linie: #dfe1e6;
  --reihe-1: #257de0; --reihe-2: #f47230; }}
@media (prefers-color-scheme: dark) {{ :root {{ color-scheme: dark; --flaeche: #191919; --seite: #111111; --text: #efefef;
  --text-2: #9c9c9c; --linie: #333333; --reihe-1: #338ced; --reihe-2: #e76624; }} }}
body {{ margin: 0; padding: 24px 16px; font: 15px/1.5 "Segoe UI", system-ui, sans-serif; background: var(--seite); color: var(--text); }}
main {{ max-width: 980px; margin: 0 auto; }}
h1 {{ font-size: 24px; margin: 0 0 4px; }} h2 {{ font-size: 17px; margin: 0 0 8px; }}
.unter {{ color: var(--text-2); margin: 0 0 20px; }}
.karte {{ background: var(--flaeche); border: 1px solid var(--linie); border-radius: 4px; padding: 16px; margin-bottom: 16px; }}
.raster {{ display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 16px; }}
.raster .karte {{ margin: 0; }}
svg {{ width: 100%; height: auto; display: block; font-family: inherit; }}
.gitter {{ stroke: var(--linie); stroke-width: 1; }} .basis {{ stroke: var(--text-2); stroke-width: 1; }}
.achse {{ fill: var(--text-2); font-size: 12px; }} .wert {{ fill: var(--text); font-size: 12px; font-weight: 600; }}
.reihe-1 {{ fill: var(--reihe-1); }} .reihe-2 {{ fill: var(--reihe-2); }}
rect:hover {{ opacity: .8; }}
.legende {{ color: var(--text-2); font-size: 13px; margin: 0 0 8px; }}
.punkt {{ display: inline-block; width: 10px; height: 10px; border-radius: 2px; margin: 0 6px 0 12px; vertical-align: middle; }}
.punkt.reihe-1 {{ background: var(--reihe-1); }} .punkt.reihe-2 {{ background: var(--reihe-2); }}
table {{ width: 100%; border-collapse: collapse; font-size: 14px; }}
th, td {{ padding: 6px 8px; border-bottom: 1px solid var(--linie); text-align: right; }}
th:first-child {{ text-align: left; }} thead th {{ color: var(--text-2); font-weight: 600; }}
.befund li {{ margin-bottom: 6px; }}
</style></head>
<body><main>
<h1>Ticko – Lasttest im Vergleich</h1>
<p class="unter">Apache JMeter 5.6.3 · Szenario: Login → Dashboard → IT-Queue bzw. Meine Tickets → Ticket → Logout ·
JMeter, Apache und MariaDB auf demselben Rechner · Testdatenbank <code>ticko_lasttest</code></p>

<section class="karte"><h2>Antwortzeit nach Nutzerzahl</h2>{legende}{diagramm_zeit}</section>
<div class="raster">
  <section class="karte"><h2>Fehlerquote</h2>{diagramm_fehler}</section>
  <section class="karte"><h2>Durchsatz</h2>{diagramm_durchsatz}</section>
</div>
<section class="karte"><h2>Wo die Zeit entsteht – je Schritt bei {profil_schritte} Nutzern</h2>{legende}{diagramm_schritte}</section>

<section class="karte"><h2>Tabelle</h2>
<table><thead><tr><th scope="col">Nutzer</th><th scope="col">Anfragen</th><th scope="col">Dauer</th><th scope="col">Fehler</th>
<th scope="col">Median</th><th scope="col">95 %</th><th scope="col">Max</th><th scope="col">Anfr./s</th></tr></thead>
<tbody>{zeilen}</tbody></table></section>

<section class="karte befund"><h2>Fehlerursachen</h2><ul>{ursachen or '<li>keine Fehler</li>'}</ul></section>
</main></body></html>'''

with open(os.path.join(ORDNER, 'vergleich.html'), 'w', encoding='utf-8') as datei:
    datei.write(seite)
print('geschrieben:', os.path.join(ORDNER, 'vergleich.html'))
