(function () {
  'use strict';

  var ORDER = ['fajr', 'sunrise', 'dhuhr', 'asr', 'maghrib', 'isha'];
  var TEXT = {
    ar: {
      fajr: 'الفجر', sunrise: 'الشروق', dhuhr: 'الظهر', asr: 'العصر', maghrib: 'المغرب', isha: 'العشاء',
      next: 'الصلاة القادمة', nextSunrise: 'الشروق القادم', at: 'عند', tomorrow: 'غدًا',
      error: 'تعذّر حساب مواقيت الصلاة. تحقّق من الإحداثيات والمنطقة الزمنية في إعدادات الإضافة.',
      locale: 'ar-u-nu-latn', hijri: 'ar-u-ca-islamic-umalqura-nu-latn'
    },
    en: {
      fajr: 'Fajr', sunrise: 'Sunrise', dhuhr: 'Dhuhr', asr: 'Asr', maghrib: 'Maghrib', isha: 'Isha',
      next: 'Next prayer', nextSunrise: 'Next: sunrise', at: 'at', tomorrow: 'tomorrow',
      error: 'Prayer times could not be calculated. Check the coordinates and time zone in the plugin settings.',
      locale: 'en-GB', hijri: 'en-u-ca-islamic-umalqura'
    }
  };

  function isDate(d) {
    return d instanceof Date && !isNaN(d.getTime());
  }

  function pad(n) {
    return (n < 10 ? '0' : '') + n;
  }

  function isoDay(date, tz) {
    return new Intl.DateTimeFormat('en-CA', {
      year: 'numeric', month: '2-digit', day: '2-digit', timeZone: tz
    }).format(date);
  }

  function buildDateInTz(dayStr, hmStr, tz) {
    var dp = String(dayStr).split('-');
    var tp = String(hmStr).split(':');
    if (dp.length !== 3 || tp.length < 2) return null;
    var y = parseInt(dp[0], 10), m = parseInt(dp[1], 10), d = parseInt(dp[2], 10);
    var hh = parseInt(tp[0], 10), mm = parseInt(tp[1], 10);
    if (!isFinite(y) || !isFinite(m) || !isFinite(d) || !isFinite(hh) || !isFinite(mm)) return null;
    var targetMs = Date.UTC(y, m - 1, d, hh, mm, 0);
    var fmt = new Intl.DateTimeFormat('en-GB', { year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hour12: false, timeZone: tz });
    var guess = targetMs;
    for (var i = 0; i < 2; i++) {
      var parts = {};
      fmt.formatToParts(new Date(guess)).forEach(function (pt) { parts[pt.type] = pt.value; });
      var ch = parseInt(parts.hour, 10) % 24;
      var asUtc = Date.UTC(+parts.year, +parts.month - 1, +parts.day, ch, +parts.minute, 0);
      guess += (targetMs - asUtc);
    }
    return new Date(guess);
  }

  function makeFmt(tz) {
    var f = new Intl.DateTimeFormat('en-GB', { hour: '2-digit', minute: '2-digit', hour12: false, timeZone: tz });
    return function (d) { return isDate(d) ? f.format(d) : '--:--'; };
  }

  function setError(el, T) {
    el.setAttribute('data-state', 'error');
    el.setAttribute('aria-busy', 'false');
    var err = el.querySelector('.mihrab-pt__error');
    if (err) err.textContent = T.error;
  }

  function init(el) {
    var lang = el.getAttribute('data-lang') || 'ar';
    var T = TEXT[lang] || TEXT.en;
    try {
      var extra = JSON.parse(el.getAttribute('data-i18n') || 'null');
      if (extra) T = Object.assign({}, TEXT.en, extra);
    } catch (e) { /* keep built-in strings */ }

    if (!window.MihrabPrayer || typeof window.MihrabPrayer.appPrayerTimes !== 'function') {
      setError(el, T);
      return;
    }

    var tz = el.getAttribute('data-tz') || (Intl.DateTimeFormat().resolvedOptions().timeZone) || 'UTC';
    var lat = parseFloat(el.getAttribute('data-lat'));
    var lng = parseFloat(el.getAttribute('data-lng'));
    if (!isFinite(lat) || !isFinite(lng) || Math.abs(lat) > 90 || Math.abs(lng) > 180) {
      setError(el, T);
      return;
    }
    var city = el.getAttribute('data-city') || '';
    var loc = {
      lat: lat,
      lng: lng,
      countryCode: (el.getAttribute('data-country') || '').toUpperCase(),
      city: city,
      asciiName: city,
      elevationM: parseFloat(el.getAttribute('data-elev')) || 0,
      tz: tz
    };

    // Hijri correction in days (-2 … 2) for countries whose sighting differs from Umm al-Qura.
    var hijriShift = Math.max(-2, Math.min(2, parseInt(el.getAttribute('data-hijri-offset'), 10) || 0)) * 86400000;
    var fmt, dateFmt, hijriFmt;
    try {
      fmt = makeFmt(tz);
      dateFmt = new Intl.DateTimeFormat(T.locale, { weekday: 'long', day: 'numeric', month: 'long', timeZone: tz });
      try {
        hijriFmt = new Intl.DateTimeFormat(T.hijri, { day: 'numeric', month: 'long', year: 'numeric', timeZone: tz });
      } catch (e) {
        hijriFmt = null;
      }
    } catch (e) {
      setError(el, T);
      return;
    }

    var timetable = null;
    try {
      var ttRaw = el.getAttribute('data-timetable');
      if (ttRaw) { var ttParsed = JSON.parse(ttRaw); if (ttParsed && typeof ttParsed === 'object') timetable = ttParsed; }
    } catch (e) { timetable = null; }

    function resolveCsvHijri(tt, dayStr) {
      if (!tt || !dayStr) return '';
      if (tt[dayStr] && tt[dayStr].hijri) return String(tt[dayStr].hijri);
      var keys = Object.keys(tt).sort();
      var anchorDate = '';
      for (var i = 0; i < keys.length; i++) {
        if (keys[i] < dayStr && tt[keys[i]] && tt[keys[i]].hijri) anchorDate = keys[i];
      }
      if (!anchorDate || !/^\d{4}-\d{2}-\d{2}$/.test(anchorDate) || !/^\d{4}-\d{2}-\d{2}$/.test(dayStr)) return '';
      var ap = anchorDate.split('-'), dp = dayStr.split('-');
      var diffDays = Math.round((Date.UTC(+dp[0], +dp[1] - 1, +dp[2]) - Date.UTC(+ap[0], +ap[1] - 1, +ap[2])) / 86400000);
      if (diffDays <= 0) return '';
      var raw = String(tt[anchorDate].hijri).trim();
      var arD = '٠١٢٣٤٥٦٧٨٩', faD = '۰۱۲۳۴۵۶۷۸۹';
      var isAr = /[٠-٩]/.test(raw), isFa = !isAr && /[۰-۹]/.test(raw);
      var toAscii = function (s) {
        return s.replace(/[٠-٩]/g, function (c) { return String(arD.indexOf(c)); })
                .replace(/[۰-۹]/g, function (c) { return String(faD.indexOf(c)); });
      };
      var fmtDay = function (n, padLen) {
        var s = String(n);
        while (padLen && s.length < padLen) s = '0' + s;
        if (isAr) return s.replace(/\d/g, function (c) { return arD.charAt(+c); });
        if (isFa) return s.replace(/\d/g, function (c) { return faD.charAt(+c); });
        return s;
      };
      var norm = toAscii(raw);
      var m = norm.match(/^(\d{4})([\/\-])(\d{1,2})\2(\d{1,2})$/);
      if (m) {
        var aDay1 = +m[4], tDay1 = aDay1 + diffDays;
        if (aDay1 < 1 || aDay1 > 29 || tDay1 > 29) return '';
        var p1 = raw.match(/^(.*?)(\d+|[٠-٩]+|[۰-۹]+)$/);
        return p1 ? p1[1] + fmtDay(tDay1, m[4].length) : '';
      }
      var m2 = norm.match(/^(\d{1,2})([\/\-]\d{1,2}[\/\-]\d{4}|\s+.+)$/);
      if (m2) {
        var aDay2 = +m2[1], tDay2 = aDay2 + diffDays;
        if (aDay2 < 1 || aDay2 > 29 || tDay2 > 29) return '';
        var p2 = raw.match(/^(\d+|[٠-٩]+|[۰-۹]+)([\s\S]*)$/);
        return p2 ? fmtDay(tDay2, m2[1].length) + p2[2] : '';
      }
      return '';
    }

    var cache = {};
    function timesFor(day) {
      if (!cache[day]) {
        var row = timetable && timetable[day];
        if (row) {
          var base = null;
          var pick = function (k) {
            var d = row[k] ? buildDateInTz(day, row[k], tz) : null;
            if (!isDate(d)) {
              if (!base) base = window.MihrabPrayer.appPrayerTimes(loc, {}, day, tz);
              d = base ? base[k] : null;
            }
            return d;
          };
          var assembled = {
            fajr: pick('fajr'),
            sunrise: pick('sunrise'),
            dhuhr: pick('dhuhr'),
            asr: pick('asr'),
            maghrib: pick('maghrib'),
            isha: pick('isha')
          };
          var sane = true;
          for (var i = 1; i < ORDER.length; i++) {
            var prev = assembled[ORDER[i - 1]], cur = assembled[ORDER[i]];
            if (!isDate(prev) || !isDate(cur) || cur.getTime() <= prev.getTime()) { sane = false; break; }
          }
          cache[day] = sane ? assembled : (base || window.MihrabPrayer.appPrayerTimes(loc, {}, day, tz));
        } else {
          cache[day] = window.MihrabPrayer.appPrayerTimes(loc, {}, day, tz);
        }
      }
      return cache[day];
    }

    var els = {
      date: el.querySelector('.mihrab-pt__date'),
      nextLabel: el.querySelector('.mihrab-pt__next-label'),
      nextName: el.querySelector('.mihrab-pt__next-name'),
      nextAt: el.querySelector('.mihrab-pt__next-at'),
      countdown: el.querySelector('.mihrab-pt__countdown'),
      rows: {}
    };
    ORDER.forEach(function (k) {
      els.rows[k] = el.querySelector('[data-key="' + k + '"]');
    });

    var renderedDay = null;
    var target = null;

    function render() {
      var now = new Date();
      var today = isoDay(now, tz);
      var times = timesFor(today);
      if (!times || !ORDER.some(function (k) { return isDate(times[k]); })) {
        throw new Error('no times');
      }

      var nextKey = null;
      for (var i = 0; i < ORDER.length; i++) {
        if (isDate(times[ORDER[i]]) && times[ORDER[i]].getTime() > now.getTime()) {
          nextKey = ORDER[i];
          break;
        }
      }

      var tomorrow = false;
      var nextTime;
      if (nextKey) {
        nextTime = times[nextKey];
      } else {
        // After Isha: tomorrow's Fajr.
        var tDay = isoDay(new Date(now.getTime() + 20 * 3600 * 1000), tz);
        if (tDay === today) tDay = isoDay(new Date(now.getTime() + 28 * 3600 * 1000), tz);
        nextKey = 'fajr';
        nextTime = timesFor(tDay).fajr;
        tomorrow = true;
      }
      target = isDate(nextTime) ? nextTime : null;

      ORDER.forEach(function (k) {
        var row = els.rows[k];
        if (!row) return;
        var isNext = k === nextKey;
        var past = (tomorrow && k !== 'fajr') || (isDate(times[k]) && times[k].getTime() <= now.getTime());
        row.classList.toggle('is-next', isNext);
        row.classList.toggle('is-past', past && !isNext);
        if (isNext) row.setAttribute('aria-current', 'time');
        else row.removeAttribute('aria-current');
        var t = row.querySelector('.mihrab-pt__time');
        if (t && renderedDay !== today) t.textContent = fmt(times[k]);
      });

      if (renderedDay !== today && els.date) {
        var g = dateFmt.format(now);
        var csvHijri = resolveCsvHijri(timetable, today);
        var h = csvHijri ? csvHijri : (hijriFmt ? hijriFmt.format(new Date(now.getTime() + hijriShift)) : '');
        if (!csvHijri && lang === 'bn') h = h.replace(/যুগ\s*$/, 'হিজরি');
        els.date.textContent = h ? g + ' · ' + h : g;
      }
      renderedDay = today;

      if (els.nextLabel) els.nextLabel.textContent = nextKey === 'sunrise' ? T.nextSunrise : T.next;
      if (els.nextName) els.nextName.textContent = T[nextKey];
      if (els.nextAt) {
        els.nextAt.textContent = T.at + ' ' + fmt(nextTime) + (tomorrow ? ' · ' + T.tomorrow : '');
      }
      tick();
      el.setAttribute('data-state', 'ready');
      el.setAttribute('aria-busy', 'false');
    }

    function tick() {
      if (!els.countdown) return;
      if (!target) {
        els.countdown.textContent = '--:--:--';
        return;
      }
      var s = Math.max(0, Math.floor((target.getTime() - Date.now()) / 1000));
      els.countdown.textContent = pad(Math.floor(s / 3600)) + ':' + pad(Math.floor((s % 3600) / 60)) + ':' + pad(s % 60);
      if (s === 0) setTimeout(safeRender, 1000);
    }

    function safeRender() {
      try {
        render();
      } catch (e) {
        setError(el, T);
        if (timer) clearInterval(timer);
      }
    }

    var timer = null;
    safeRender();
    if (el.getAttribute('data-state') === 'ready') {
      timer = setInterval(function () {
        if (isoDay(new Date(), tz) !== renderedDay) safeRender();
        else tick();
      }, 1000);
    }
  }

  function boot() {
    var cards = document.querySelectorAll('.mihrab-pt[data-state="loading"]');
    for (var i = 0; i < cards.length; i++) init(cards[i]);
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
