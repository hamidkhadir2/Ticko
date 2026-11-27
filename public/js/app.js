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

	// 2) Bestätigung vor Löschen/Deaktivieren (N6)
	document.querySelectorAll('form[data-bestaetigen]').forEach((formular) => {
		formular.addEventListener('submit', (ereignis) => {
			const frage = formular.dataset.bestaetigen;
			if (frage && !window.confirm(frage)) {
				ereignis.preventDefault();
			}
		});
	});
});
