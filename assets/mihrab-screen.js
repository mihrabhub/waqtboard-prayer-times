/*
 * Mihrab Prayer Times — mosque screen.
 * Reads its whole configuration from the data-config JSON on .mihrab-screen,
 * so every behaviour can be changed from the shortcode, the settings page,
 * the standalone page URL or the `mihrab_prayer_screen_config` PHP filter.
 *
 * States: normal → iqama (countdown after adhan) → iqama-now (short message)
 *         → blackout (optional, black screen during the prayer) → normal.
 * Friday Dhuhr: normal → blackout for `friday` minutes (when friday > 0).
 */
(function () {
  'use strict';

  var PRAYERS = ['fajr', 'dhuhr', 'asr', 'maghrib', 'isha'];
  var ORDER = ['fajr', 'sunrise', 'dhuhr', 'asr', 'maghrib', 'isha'];
  var TEXT = {
    ar: {
      fajr: 'الفجر', sunrise: 'الشروق', dhuhr: 'الظهر', asr: 'العصر', maghrib: 'المغرب', isha: 'العشاء', jumuah: 'الجمعة',
      adhanIn: 'الأذان بعد', iqamaIn: 'الإقامة بعد', iqama: 'الإقامة', iqamaNow: 'حان وقت الإقامة',
      fullscreen: 'ملء الشاشة',
      adhanOf: 'أذان {p} بعد', sunriseIn: 'الشروق بعد',
      error: 'تعذّر حساب مواقيت الصلاة. تحقّق من الإحداثيات والمنطقة الزمنية.',
      locale: 'ar-u-nu-latn', hijri: 'ar-u-ca-islamic-umalqura-nu-latn'
    },
    en: {
      fajr: 'Fajr', sunrise: 'Sunrise', dhuhr: 'Dhuhr', asr: 'Asr', maghrib: 'Maghrib', isha: 'Isha', jumuah: "Jumu'ah",
      adhanIn: 'Adhan in', iqamaIn: 'Iqama in', iqama: 'Iqama', iqamaNow: 'Iqama time',
      fullscreen: 'Full screen',
      adhanOf: '{p} adhan in', sunriseIn: 'Sunrise in',
      error: 'Prayer times could not be calculated. Check the coordinates and time zone.',
      locale: 'en-GB', hijri: 'en-u-ca-islamic-umalqura'
    }
  };
  var DEFAULT_IQAMA = { fajr: 20, dhuhr: 15, asr: 15, maghrib: 10, isha: 15 };
  var MIN = 60000;

  function isDate(d) { return d instanceof Date && !isNaN(d.getTime()); }
  function pad(n) { return (n < 10 ? '0' : '') + n; }
  function num(v, def) { var n = parseFloat(v); return isFinite(n) ? n : def; }
  function esc(s) {
    return String(s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  function init(root) {
    var cfg;
    try { cfg = JSON.parse(root.getAttribute('data-config') || '{}'); } catch (e) { cfg = {}; }
    var lang = cfg.lang || 'ar';
    var T = cfg.i18n ? Object.assign({}, TEXT.en, cfg.i18n) : (TEXT[lang] || TEXT.en);
    var tz = cfg.tz || Intl.DateTimeFormat().resolvedOptions().timeZone || 'UTC';
    var q = function (sel) { return root.querySelector(sel); };

    function fail() {
      root.setAttribute('data-state', 'error');
      var e = q('.mihrab-screen__error');
      if (e) e.textContent = T.error;
    }

    if (!window.MihrabPrayer || typeof window.MihrabPrayer.appPrayerTimes !== 'function') { fail(); return; }

    var iq = {};
    PRAYERS.forEach(function (p) {
      iq[p] = Math.max(0, num(cfg.iqama && cfg.iqama[p], DEFAULT_IQAMA[p]));
    });
    var isMosque = cfg.mode !== 'display';
    root.setAttribute('data-mode', isMosque ? 'mosque' : 'display');
    var blackoutOn = isMosque && cfg.blackout !== false;
    var blackoutMin = {};
    PRAYERS.forEach(function (p) {
      var b = cfg.blackoutMinutes;
      blackoutMin[p] = Math.max(0, num(b && typeof b === 'object' ? b[p] : b, 15));
    });
    var fridayMin = isMosque ? Math.max(0, num(cfg.fridayMinutes, 45)) : 0;
    var iqamaMsgSec = Math.max(5, num(cfg.iqamaMessageSeconds, 60));

    var loc = {
      lat: num(cfg.lat, NaN), lng: num(cfg.lng, NaN),
      countryCode: String(cfg.country || '').toUpperCase(),
      city: cfg.city || '', asciiName: cfg.city || '',
      elevationM: num(cfg.elev, 0), tz: tz
    };
    if (!isFinite(loc.lat) || !isFinite(loc.lng)) { fail(); return; }

    var hijriShift = Math.max(-2, Math.min(2, Math.round(num(cfg.hijriOffset, 0)))) * 86400000;
    var fmtHM, fmtDay, fmtWeek, dateFmt, hijriFmt, clockFmt;
    try {
      fmtHM = new Intl.DateTimeFormat('en-GB', { hour: '2-digit', minute: '2-digit', hour12: false, timeZone: tz });
      clockFmt = new Intl.DateTimeFormat('en-GB', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false, timeZone: tz });
      fmtDay = new Intl.DateTimeFormat('en-CA', { year: 'numeric', month: '2-digit', day: '2-digit', timeZone: tz });
      fmtWeek = new Intl.DateTimeFormat('en-US', { weekday: 'short', timeZone: tz });
      dateFmt = new Intl.DateTimeFormat(T.locale, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric', timeZone: tz });
      try { hijriFmt = new Intl.DateTimeFormat(T.hijri, { day: 'numeric', month: 'long', year: 'numeric', timeZone: tz }); } catch (e) { hijriFmt = null; }
    } catch (e) { fail(); return; }

    var hm = function (d) { return isDate(d) ? fmtHM.format(d) : '--:--'; };
    var cache = {};
    function timesFor(day) {
      if (!cache[day]) cache[day] = window.MihrabPrayer.appPrayerTimes(loc, {}, day, tz);
      return cache[day];
    }

    // Demo mode (preview / testing): shift the clock to a moment of a given state.
    var offset = 0;
    function now() { return new Date(Date.now() + offset); }
    if (cfg.demo) {
      try {
        var t0 = timesFor(fmtDay.format(new Date()));
        var base = t0.asr.getTime() + iq.asr * MIN;
        var targets = {
          adhan: t0.asr.getTime() + Math.max(1, iq.asr - 4) * MIN + 23000,
          iqama: base + 3000,
          blackout: base + (iqamaMsgSec + 60) * 1000,
          normal: t0.dhuhr.getTime() - 47 * MIN
        };
        if (targets[cfg.demo]) offset = targets[cfg.demo] - Date.now();
      } catch (e) { offset = 0; }
    }

    // News ticker.
    var news = (cfg.news || []).filter(function (s) { return String(s).trim() !== ''; });
    var ticker = q('.mihrab-screen__news');
    if (ticker) {
      if (news.length) {
        var line = news.map(function (s) { return '<span>' + esc(s) + '</span>'; }).join('<i aria-hidden="true"></i>');
        q('.mihrab-screen__news-track').innerHTML = '<div>' + line + '<i aria-hidden="true"></i></div><div aria-hidden="true">' + line + '<i aria-hidden="true"></i></div>';
        var speed = Math.max(20, num(cfg.newsSpeed, 60));
        var len = news.join(' ').length;
        q('.mihrab-screen__news-track').style.animationDuration = Math.max(15, len * 60 / speed) + 's';
        root.classList.add('has-news');
      } else {
        ticker.remove();
      }
    }

    var tiles = {};
    ORDER.forEach(function (k) { tiles[k] = q('[data-key="' + k + '"]'); });
    var renderedDay = null;

    function paintDay(day, times, friday) {
      ORDER.forEach(function (k) {
        var tile = tiles[k];
        if (!tile) return;
        tile.querySelector('.mihrab-screen__adhan').textContent = hm(times[k]);
        var iqEl = tile.querySelector('.mihrab-screen__iqama');
        if (!iqEl) return;
        if (k === 'dhuhr' && friday && fridayMin > 0) {
          tile.querySelector('.mihrab-screen__tile-name').textContent = T.jumuah;
          iqEl.textContent = '';
          iqEl.parentNode.hidden = true;
        } else {
          tile.querySelector('.mihrab-screen__tile-name').textContent = T[k];
          iqEl.parentNode.hidden = false;
          iqEl.textContent = isDate(times[k]) ? hm(new Date(times[k].getTime() + iq[k] * MIN)) : '--:--';
        }
      });
      var d = now();
      var g = dateFmt.format(d);
      var h = hijriFmt ? hijriFmt.format(new Date(d.getTime() + hijriShift)) : '';
      q('.mihrab-screen__date').textContent = g;
      q('.mihrab-screen__hijri').textContent = h;
      renderedDay = day + friday;
    }

    function markCurrent(key, t, times) {
      ORDER.forEach(function (k) {
        if (!tiles[k]) return;
        tiles[k].classList.toggle('is-next', k === key);
        tiles[k].classList.toggle('is-past', k !== key && isDate(times[k]) && times[k].getTime() <= t);
      });
    }

    function setState(s) {
      if (root.getAttribute('data-state') !== s) root.setAttribute('data-state', s);
    }

    function frame() {
      var n = now();
      var day = fmtDay.format(n);
      var times = timesFor(day);
      if (!times || !isDate(times.fajr)) throw new Error('no times');
      // Friday until Isha; after Isha the next prayers are Saturday's, so Dhuhr replaces Jumu'ah.
      var friday = fmtWeek.format(n) === 'Fri' && !(isDate(times.isha) && n.getTime() >= times.isha.getTime());
      if (day + friday !== renderedDay) paintDay(day, times, friday);

      var t = n.getTime();
      q('.mihrab-screen__clock').innerHTML = (function (s) {
        return s.slice(0, 5) + '<small>' + s.slice(5) + '</small>';
      })(clockFmt.format(n));

      // Active prayer window?
      for (var i = 0; isMosque && i < PRAYERS.length; i++) {
        var p = PRAYERS[i];
        var a = times[p];
        if (!isDate(a)) continue;
        var adhan = a.getTime();
        if (p === 'dhuhr' && friday && fridayMin > 0) {
          if (t >= adhan && t < adhan + fridayMin * MIN) { setState('blackout'); return; }
          continue;
        }
        var iqama = adhan + iq[p] * MIN;
        if (t >= adhan && t < iqama) {
          markCurrent(p, t, times);
          var left = Math.ceil((iqama - t) / 1000);
          q('.mihrab-screen__big-name').textContent = T[p];
          q('.mihrab-screen__big-label').textContent = T.iqamaIn;
          root.classList.remove('is-now');
          q('.mihrab-screen__big-count').textContent = pad(Math.floor(left / 60)) + ':' + pad(left % 60);
          q('.mihrab-screen__bar > span').style.transform = 'scaleX(' + Math.max(0, Math.min(1, (iqama - t) / Math.max(1, iq[p] * MIN))) + ')';
          root.classList.toggle('is-final', left <= 60);
          setState('iqama');
          return;
        }
        if (t >= iqama && t < iqama + iqamaMsgSec * 1000) {
          var since = Math.floor((t - iqama) / 1000);
          markCurrent(p, t, times);
          q('.mihrab-screen__big-name').textContent = T[p];
          q('.mihrab-screen__big-label').textContent = T.iqamaNow;
          q('.mihrab-screen__big-count').textContent = '-' + pad(Math.floor(since / 60)) + ':' + pad(since % 60);
          root.classList.remove('is-final');
          root.classList.add('is-now');
          setState('iqama-now');
          return;
        }
        if (blackoutOn && t >= iqama && t < iqama + blackoutMin[p] * MIN) { setState('blackout'); return; }
      }

      // Normal: highlight the next adhan.
      var nextKey = null, nextTime = null;
      for (var j = 0; j < ORDER.length; j++) {
        var k = ORDER[j];
        if (isDate(times[k]) && times[k].getTime() > t) { nextKey = k; nextTime = times[k]; break; }
      }
      if (!nextKey) {
        var tomorrow = fmtDay.format(new Date(t + 20 * 3600 * 1000));
        if (tomorrow === day) tomorrow = fmtDay.format(new Date(t + 28 * 3600 * 1000));
        nextKey = 'fajr';
        nextTime = timesFor(tomorrow).fajr;
      }
      ORDER.forEach(function (k) {
        if (!tiles[k]) return;
        tiles[k].classList.toggle('is-next', k === nextKey);
        tiles[k].classList.toggle('is-past', isDate(times[k]) && times[k].getTime() <= t && k !== nextKey);
      });
      var label = (nextKey === 'dhuhr' && friday && fridayMin > 0) ? T.jumuah : T[nextKey];
      var s = Math.max(0, Math.floor((nextTime.getTime() - t) / 1000));
      q('.mihrab-screen__next-label').textContent = nextKey === 'sunrise' ? T.sunriseIn : T.adhanOf.replace('{p}', label);
      q('.mihrab-screen__next-count').textContent = pad(Math.floor(s / 3600)) + ':' + pad(Math.floor((s % 3600) / 60)) + ':' + pad(s % 60);
      setState('normal');
    }

    var timer;
    function loop() {
      try { frame(); } catch (e) { fail(); clearInterval(timer); }
    }
    loop();
    if (root.getAttribute('data-state') !== 'error') timer = setInterval(loop, 1000);

    // Full screen button + keep the screen awake where supported.
    var fsBtn = q('.mihrab-screen__fs');
    if (fsBtn) {
      fsBtn.textContent = T.fullscreen;
      if (!root.requestFullscreen) fsBtn.remove();
      else fsBtn.addEventListener('click', function () {
        if (document.fullscreenElement) document.exitFullscreen();
        else root.requestFullscreen().catch(function () {});
      });
    }
    var idle;
    root.addEventListener('mousemove', function () {
      root.classList.add('show-ui');
      clearTimeout(idle);
      idle = setTimeout(function () { root.classList.remove('show-ui'); }, 2500);
    });
    var lock = null;
    function wake() {
      if (cfg.wakeLock === false || !navigator.wakeLock || document.visibilityState !== 'visible') return;
      navigator.wakeLock.request('screen').then(function (l) { lock = l; }).catch(function () {});
    }
    wake();
    document.addEventListener('visibilitychange', function () { if (!lock || lock.released) wake(); });
  }

  function boot() {
    var els = document.querySelectorAll('.mihrab-screen[data-state="loading"]');
    for (var i = 0; i < els.length; i++) init(els[i]);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
