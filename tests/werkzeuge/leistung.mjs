// Leistung (Core Web Vitals): misst je Seite Serverantwort (TTFB), Ladezeit, LCP, CLS,
// Anzahl Anfragen und übertragene Datenmenge – ohne Browser-Cache.
//
// Aufruf:  node leistung.mjs [ziele…] [--langsam]
//   --langsam: simuliert schwaches Netz (Slow 4G) und 4× langsamere CPU
// Sinnvoll nur mit live geladenen Seiten (URLs/Seitennamen), nicht mit gespeicherten Dateien.
import { starteChrome, zieleAus, kurzname } from './cdp.mjs';

const langsam = process.argv.includes('--langsam');
const ziele = zieleAus(process.argv.slice(2).filter((a) => a !== '--langsam'));
const chrome = await starteChrome();
await chrome.cdp('Network.enable');
await chrome.cdp('Network.setCacheDisabled', { cacheDisabled: true });
if (langsam) {
  await chrome.cdp('Network.emulateNetworkConditions', { offline: false, latency: 150, downloadThroughput: 1.6e6 / 8, uploadThroughput: 750e3 / 8 });
  await chrome.cdp('Emulation.setCPUThrottlingRate', { rate: 4 });
}
await chrome.cdp('Page.addScriptToEvaluateOnNewDocument', { source: `
  window.__lcp = 0; window.__cls = 0;
  new PerformanceObserver((l) => { for (const e of l.getEntries()) window.__lcp = e.startTime; }).observe({ type: 'largest-contentful-paint', buffered: true });
  new PerformanceObserver((l) => { for (const e of l.getEntries()) if (!e.hadRecentInput) window.__cls += e.value; }).observe({ type: 'layout-shift', buffered: true });` });

console.log(`Modus: ${langsam ? 'Slow 4G + CPU 4×' : 'ungedrosselt'}   (Ziele: LCP < 2500 ms, CLS < 0,1)`);
console.log('Seite'.padEnd(30), 'TTFB'.padStart(6), 'Load'.padStart(7), 'LCP'.padStart(7), 'CLS'.padStart(7), 'Anfr.'.padStart(6), 'KB'.padStart(6));
let schlecht = 0;
for (const url of ziele) {
  await chrome.lade(url, 2500);
  const w = await chrome.auswerten(`(() => {
    const n = performance.getEntriesByType('navigation')[0]; const r = performance.getEntriesByType('resource');
    const bytes = r.reduce((s, x) => s + (x.transferSize || x.encodedBodySize || 0), 0) + (n.transferSize || n.encodedBodySize || 0);
    return { ttfb: n.responseStart, load: n.loadEventEnd, lcp: window.__lcp, cls: window.__cls, anz: r.length + 1, kb: bytes / 1024 };
  })()`);
  // LCP 0 = vom Browser nicht gemeldet (z. B. reine Textseite ohne großes Element) → nicht bewerten
  const lcpText = w.lcp > 0 ? String(Math.round(w.lcp)) : '–';
  const gut = (w.lcp === 0 || w.lcp < 2500) && w.cls < 0.1;
  if (!gut) schlecht++;
  console.log(`${gut ? '' : '!! '}${kurzname(url)}`.padEnd(30), String(Math.round(w.ttfb)).padStart(6), String(Math.round(w.load)).padStart(7),
    lcpText.padStart(7), w.cls.toFixed(3).padStart(7), String(w.anz).padStart(6), w.kb.toFixed(0).padStart(6));
}
chrome.beenden();
process.exit(schlecht ? 1 : 0);
