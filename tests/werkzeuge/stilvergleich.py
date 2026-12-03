"""CSS-Regressionstest, Teil 2: vergleicht zwei Abbilder von stilabbild.mjs (vorher/nachher)
und listet jede Abweichung bei Stil oder Position auf.

Aufruf:  python stilvergleich.py vorher.json nachher.json
Rückgabe: 0 = keine Abweichung, 1 = Abweichungen gefunden
"""
import json
import sys

MAX_AUSGABE = 60    # nur die ersten Abweichungen ausführlich zeigen


def laden(pfad):
    with open(pfad, encoding='utf-8') as datei:
        return json.load(datei)


def vergleichen(vorher, nachher):
    namen = vorher['eigenschaften']
    abweichungen = 0
    for ansicht, elemente_vorher in vorher['daten'].items():
        elemente_nachher = nachher['daten'].get(ansicht)
        if elemente_nachher is None or len(elemente_nachher) != len(elemente_vorher):
            print(f'!! {ansicht}: Seite fehlt oder Elementanzahl verschieden')
            abweichungen += 1
            continue
        for alt, neu in zip(elemente_vorher, elemente_nachher):
            for teil in ('box', 'el', '::before', '::after'):
                a, b = alt.get(teil), neu.get(teil)
                if a == b:
                    continue
                abweichungen += 1
                if abweichungen > MAX_AUSGABE:
                    continue
                ort = f'{ansicht} <{alt["tag"].lower()} .{alt["cls"]}>'
                if teil == 'box' or a is None or b is None:
                    print(f'{ort} {teil}: {a} → {b}')
                    continue
                for name, x, y in zip(namen, a.split('|'), b.split('|')):
                    if x != y:
                        print(f'{ort} {teil} {name}: {x} → {y}')
    return abweichungen


if __name__ == '__main__':
    if len(sys.argv) != 3:
        sys.exit(__doc__)
    anzahl = vergleichen(laden(sys.argv[1]), laden(sys.argv[2]))
    print(f'== {anzahl} Abweichungen')
    sys.exit(1 if anzahl else 0)
