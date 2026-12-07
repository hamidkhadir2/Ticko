/* =====================================================================
   Ticko – kleines JavaScript für Komfort-Funktionen
   Keine Inline-Skripte (CSP, S13): alles über addEventListener.
   textContent statt innerHTML (S3).
   ===================================================================== */

document.addEventListener('DOMContentLoaded', () => {

	// 1) Zeichenzähler für Textfelder mit data-zaehler
	document.querySelectorAll('textarea[data-zaehler]').forEach((feld) => {
		const anzeige = document.getElementById(feld.dataset.zaehler);
		const max = feld.maxLength;
		const aktualisieren = () => {
			anzeige.textContent = `${feld.value.length} / ${max} Zeichen`;
		};
		feld.addEventListener('input', aktualisieren);
		aktualisieren();
	});

	// 2) Bestätigung vor Löschen/Deaktivieren (N6) – eigener Dialog statt window.confirm
	//    <dialog> ist barrierefrei: Fokus bleibt im Dialog, Esc = Abbrechen.
	const dialog = document.createElement('dialog');
	dialog.className = 'bestaetigung';
	dialog.setAttribute('aria-labelledby', 'bestaetigung-titel');
	dialog.setAttribute('aria-describedby', 'bestaetigung-text');
	const symbolKreis = document.createElement('div');
	symbolKreis.className = 'bestaetigung-symbol';
	symbolKreis.setAttribute('aria-hidden', 'true');
	symbolKreis.textContent = '!';
	const titel = document.createElement('h2');
	titel.id = 'bestaetigung-titel';
	const text = document.createElement('p');
	text.id = 'bestaetigung-text';
	const knoepfe = document.createElement('div');
	knoepfe.className = 'bestaetigung-knoepfe';
	const abbrechen = document.createElement('button');
	abbrechen.type = 'button';
	abbrechen.className = 'btn btn-secondary';
	abbrechen.textContent = 'Abbrechen';
	const ok = document.createElement('button');
	ok.type = 'button';
	ok.className = 'btn btn-danger';
	knoepfe.append(abbrechen, ok);
	dialog.append(symbolKreis, titel, text, knoepfe);
	document.body.appendChild(dialog);

	let offenesFormular = null;
	let ausloeser = null;
	abbrechen.addEventListener('click', () => dialog.close());
	ok.addEventListener('click', () => {
		const formular = offenesFormular;
		dialog.close();
		if (formular) {
			formular.dataset.bestaetigt = '1';
			// gedrückten Knopf (name="aktion") mitsenden
			formular.requestSubmit(ausloeser || undefined);
		}
	});
	// Klick auf den abgedunkelten Hintergrund schließt den Dialog
	dialog.addEventListener('click', (e) => {
		if (e.target === dialog) {
			dialog.close();
		}
	});

	document.querySelectorAll('form[data-bestaetigen]').forEach((formular) => {
		formular.addEventListener('submit', (ereignis) => {
			if (formular.dataset.bestaetigt === '1') {
				delete formular.dataset.bestaetigt;
				return; // bereits bestätigt → normal absenden
			}
			ereignis.preventDefault();
			offenesFormular = formular;
			ausloeser = ereignis.submitter;
			const knopfText = ausloeser ? ausloeser.textContent.trim() : 'Bestätigen';
			titel.textContent = `${knopfText}?`;
			text.textContent = formular.dataset.bestaetigen;
			ok.textContent = knopfText;
			ok.className = /aktivieren/i.test(knopfText) && !/deaktiv/i.test(knopfText) ? 'btn btn-primary' : 'btn btn-danger';
			dialog.showModal();
			abbrechen.focus(); // sichere Wahl zuerst
		});
	});
	// 3) Passwort anzeigen/verbergen (Auge-Symbol) – progressive Erweiterung
	const svgNs = 'http://www.w3.org/2000/svg';
	const AUGE = 'M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z M12 9a3 3 0 1 0 0 6a3 3 0 1 0 0-6z';
	const AUGE_ZU = 'M3 3l18 18 M10.6 5.1A10.9 10.9 0 0 1 12 5c7 0 11 7 11 7a18.6 18.6 0 0 1-3.2 4.2 M6.6 6.6C3.4 8.6 1 12 1 12s4 7 11 7a10.8 10.8 0 0 0 5.4-1.4 M9.9 9.9a3 3 0 0 0 4.2 4.2';
	const symbol = (pfad) => {
		const svg = document.createElementNS(svgNs, 'svg');
		svg.setAttribute('viewBox', '0 0 24 24');
		svg.setAttribute('aria-hidden', 'true');
		const p = document.createElementNS(svgNs, 'path');
		p.setAttribute('d', pfad);
		svg.appendChild(p);
		return svg;
	};
	document.querySelectorAll('input[type="password"]').forEach((feld) => {
		const huelle = document.createElement('div');
		huelle.className = 'pw-feld';
		feld.parentNode.insertBefore(huelle, feld);
		huelle.appendChild(feld);
		const knopf = document.createElement('button');
		knopf.type = 'button';
		knopf.className = 'pw-auge';
		knopf.setAttribute('aria-label', 'Passwort anzeigen');
		knopf.setAttribute('aria-pressed', 'false');
		knopf.appendChild(symbol(AUGE));
		knopf.addEventListener('click', () => {
			const sichtbar = feld.type === 'password';
			feld.type = sichtbar ? 'text' : 'password';
			knopf.setAttribute('aria-pressed', String(sichtbar));
			knopf.setAttribute('aria-label', sichtbar ? 'Passwort verbergen' : 'Passwort anzeigen');
			knopf.replaceChildren(symbol(sichtbar ? AUGE_ZU : AUGE));
			feld.focus();
		});
		huelle.appendChild(knopf);
	});

	// 4) Kennzahlen zählen beim Laden von 0 hoch (nur ohne „Bewegung reduzieren“)
	const wenigBewegung = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	if (!wenigBewegung) {
		document.querySelectorAll('.kpi-value').forEach((feld) => {
			const ziel = Number.parseInt(feld.textContent, 10);
			if (!Number.isFinite(ziel) || ziel <= 0) {
				return;
			}
			const dauer = 2400; // langsam und ruhig hochzählen
			const start = performance.now();
			const schritt = (jetzt) => {
				const anteil = Math.min((jetzt - start) / dauer, 1);
				const weich = (1 - Math.cos(Math.PI * anteil)) / 2; // sanft anlaufen und sanft auslaufen
				feld.textContent = String(Math.round(ziel * weich));
				if (anteil < 1) {
					requestAnimationFrame(schritt);
				}
			};
			feld.textContent = '0';
			requestAnimationFrame(schritt);
		});
	}

	// 5) Erfolgsmeldung (grün) nach 2 Sekunden ausblenden; Fehlermeldungen bleiben stehen.
	//    WCAG 2.2.1: Zeit hält an, solange Maus oder Tastaturfokus auf der Meldung liegen; ✕ schließt sofort.
	document.querySelectorAll('.alert-success').forEach((hinweis) => {
		const entfernen = () => {
			if (wenigBewegung) {
				hinweis.remove();
				return;
			}
			hinweis.classList.add('ausblenden');
			hinweis.addEventListener('transitionend', () => hinweis.remove(), { once: true });
		};

		const schliessen = document.createElement('button');
		schliessen.type = 'button';
		schliessen.className = 'alert-schliessen';
		schliessen.setAttribute('aria-label', 'Meldung schließen');
		schliessen.textContent = '✕';
		schliessen.addEventListener('click', entfernen);
		hinweis.appendChild(schliessen);

		let timer = window.setTimeout(entfernen, 2000);
		const anhalten = () => window.clearTimeout(timer);
		const weiter = () => {
			window.clearTimeout(timer);
			if (!hinweis.matches(':hover') && !hinweis.contains(document.activeElement)) {
				timer = window.setTimeout(entfernen, 2000);
			}
		};
		hinweis.addEventListener('mouseenter', anhalten);
		hinweis.addEventListener('focusin', anhalten);
		hinweis.addEventListener('mouseleave', weiter);
		hinweis.addEventListener('focusout', () => window.setTimeout(weiter, 0));
	});

	// WCAG 2.2.2: Schalter „Animationen anhalten“ im Footer; Wahl wird im Browser gespeichert
	const schalter = document.querySelector('.bewegung-schalter');
	if (schalter) {
		const setzen = (aus) => {
			document.documentElement.classList.toggle('bewegung-aus', aus);
			schalter.setAttribute('aria-pressed', String(aus));
			schalter.textContent = aus ? 'Animationen fortsetzen' : 'Animationen anhalten';
		};
		let gespeichert = false;
		try {
			gespeichert = window.localStorage.getItem('ticko-bewegung') === 'aus';
		} catch (fehler) {
			gespeichert = false;   // Speicher gesperrt (privates Fenster) – Standard: Animationen an
		}
		setzen(gespeichert);
		// Platz war schon reserviert (kein Layout-Sprung) – jetzt sichtbar und bedienbar machen
		schalter.classList.remove('noch-unsichtbar');
		schalter.removeAttribute('tabindex');
		document.querySelector('.bewegung-trenner')?.classList.remove('noch-unsichtbar');
		schalter.addEventListener('click', () => {
			const aus = !document.documentElement.classList.contains('bewegung-aus');
			setzen(aus);
			try {
				window.localStorage.setItem('ticko-bewegung', aus ? 'aus' : 'an');
			} catch (fehler) {
				// nur für diese Seite wirksam
			}
		});
	}

	// 6) Sofortfilter: Tabelle filtert schon beim Tippen (Absenden sucht weiterhin serverseitig)
	document.querySelectorAll('input[data-sofortfilter]').forEach((feld) => {
		const tabelle = document.querySelector('.card-table table.data');
		const koerper = tabelle && tabelle.tBodies[0];
		if (!koerper) {
			return;
		}
		const zeilen = Array.from(koerper.rows).filter((zeile) => !zeile.querySelector('.cell-empty'));
		const spalten = tabelle.tHead ? tabelle.tHead.rows[0].cells.length : 1;

		// Hinweiszeile für „keine Treffer“ (textContent statt innerHTML, S3)
		const leer = document.createElement('tr');
		const leerZelle = document.createElement('td');
		leerZelle.colSpan = spalten;
		leerZelle.className = 'cell-empty';
		leer.appendChild(leerZelle);
		leer.hidden = true;
		koerper.appendChild(leer);

		// Anzahl der Treffer für Screenreader ansagen
		const ansage = document.createElement('p');
		ansage.className = 'sr-only';
		ansage.setAttribute('role', 'status');
		feld.closest('form').appendChild(ansage);

		const filtern = () => {
			const begriff = feld.value.trim().toLocaleLowerCase('de');
			let treffer = 0;
			zeilen.forEach((zeile) => {
				const passt = begriff === '' || zeile.textContent.toLocaleLowerCase('de').includes(begriff);
				zeile.hidden = !passt;
				if (passt) {
					treffer += 1;
				}
			});
			leer.hidden = treffer > 0 || zeilen.length === 0;
			// Bei mehreren Seiten filtert das Feld nur die sichtbare Seite – Enter sucht in allen
			const mehrSeiten = document.querySelector('.blaettern') ? ' Enter drücken, um alle Seiten zu durchsuchen.' : '';
			leerZelle.textContent = `Keine ${feld.dataset.sofortfilter || 'Tickets'} zu „${feld.value.trim()}“ gefunden.${mehrSeiten}`;
			ansage.textContent = begriff === '' ? '' : `${treffer} Treffer`;
		};
		feld.addEventListener('input', filtern);
	});

	// 7) „Mir zuweisen“: Ladezustand nach dem Klick, verhindert Doppelklick
	document.querySelectorAll('.btn-zuweisen').forEach((knopf) => {
		knopf.form.addEventListener('submit', () => {
			knopf.classList.add('laedt');
			knopf.setAttribute('aria-busy', 'true');
			const text = knopf.querySelector('span');
			if (text && knopf.dataset.laedtText) {
				text.textContent = knopf.dataset.laedtText;
			}
			// erst nach dem Absenden sperren, sonst würde das Formular nicht gesendet
			window.setTimeout(() => { knopf.disabled = true; }, 0);
		});
	});

	// 8) Ganze Tabellenzeile öffnet das Ticket (nicht nur der Betreff-Link)
	//    Klicks auf Buttons, Formulare oder andere Links in der Zeile bleiben unberührt.
	document.querySelectorAll('table.data tbody tr').forEach((zeile) => {
		const link = zeile.querySelector('a.row-link');
		if (!link) {
			return;
		}
		zeile.classList.add('zeile-klickbar');
		zeile.addEventListener('click', (ereignis) => {
			if (ereignis.target.closest('a, button, input, select, textarea, label, form')) {
				return;
			}
			// Text markieren soll nicht navigieren
			if (window.getSelection && String(window.getSelection()).length > 0) {
				return;
			}
			// Strg/Cmd-Klick oder mittlere Maustaste: in neuem Tab öffnen, wie bei einem Link
			if (ereignis.ctrlKey || ereignis.metaKey) {
				window.open(link.href, '_blank', 'noopener');
			} else {
				window.location.href = link.href;
			}
		});
		zeile.addEventListener('auxclick', (ereignis) => {
			if (ereignis.button === 1 && !ereignis.target.closest('a, button, input, select, textarea, label, form')) {
				window.open(link.href, '_blank', 'noopener');
			}
		});
	});

	// Mobile Menüleiste: aktiven Menüpunkt sichtbar machen, falls die Leiste seitlich scrollt
	const menue = document.querySelector('.nav-links');
	const aktiv = menue && menue.querySelector('[aria-current="page"]');
	if (aktiv && menue.scrollWidth > menue.clientWidth) {
		menue.scrollLeft = aktiv.offsetLeft - (menue.clientWidth - aktiv.offsetWidth) / 2;
	}
});
