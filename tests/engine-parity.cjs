#!/usr/bin/env node
// Engine parity check: the plugin's bundled engine (assets/prayer-engine.js) must give
// exactly the same times as the mihrab-prayer library's golden vectors.
// Usage: node tests/engine-parity.cjs [path/to/golden.json]
// Default golden path: ../mihrab-prayer/data/golden.json, or tests/golden.json when vendored.
'use strict';
const fs = require('fs'), path = require('path'), vm = require('vm');
const root = path.join(__dirname, '..');
const goldenPath = process.argv[2] ||
  [path.join(root, '..', 'mihrab-prayer', 'data', 'golden.json'), path.join(__dirname, 'golden.json')].find(fs.existsSync);
if (!goldenPath) { console.error('golden.json not found'); process.exit(2); }
const ctx = { window: {}, console, Intl, Date, Math, JSON };
ctx.self = ctx.window; ctx.globalThis = ctx.window;
ctx.atob = ctx.window.atob = atob;
vm.createContext(ctx);
for (const region of ['ma', 'my']) vm.runInContext(fs.readFileSync(path.join(root, 'assets', `region-${region}.js`), 'utf8'), ctx);
vm.runInContext(fs.readFileSync(path.join(root, 'assets', 'prayer-engine.js'), 'utf8'), ctx);
const MP = ctx.window.MihrabPrayer;
if (!MP || typeof MP.appPrayerTimes !== 'function') { console.error('engine did not load'); process.exit(2); }
const keys = ['fajr', 'sunrise', 'dhuhr', 'asr', 'maghrib', 'isha'];
const golden = JSON.parse(fs.readFileSync(goldenPath, 'utf8'));
let bad = 0;
for (const v of golden) {
  const i = v.input;
  const loc = { countryCode: i.countryCode, lat: i.lat, lng: i.lng, elevationM: i.elevationM, timeZone: i.timeZone, city: i.city, asciiName: i.asciiName, cityId: i.cityId };
  let r;
  try { r = MP.appPrayerTimes(loc, {}, i.dateStr, i.timeZone); } catch (e) { r = { error: String(e) }; }
  const diffs = keys.filter(k => {
    const got = r && r[k] && (r[k].timeMs ?? (r[k] instanceof Date ? r[k].getTime() : r[k]));
    return got !== v.expected[k].timeMs;
  });
  if (diffs.length) {
    bad++;
    if (bad <= 10) console.log('MISMATCH', i.countryCode, i.asciiName || i.city, i.dateStr, diffs.join(','), JSON.stringify(r && r[diffs[0]]));
  }
}
console.log(`${golden.length - bad}/${golden.length} vectors match (${path.relative(process.cwd(), goldenPath)})`);
process.exit(bad ? 1 : 0);
