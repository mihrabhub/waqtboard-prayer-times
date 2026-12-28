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
  var DIAG_KEY = 'mihrab_prayer_diag_log';

  function logDiag(type, detail) {
    try {
      var raw = localStorage.getItem(DIAG_KEY);
      var arr = raw ? JSON.parse(raw) : [];
      if (!Array.isArray(arr)) arr = [];
      arr.unshift({
        t: new Date().toISOString(),
        type: String(type || 'error').slice(0, 32),
        msg: String(detail || '').slice(0, 180)
      });
      if (arr.length > 15) arr.length = 15;
      localStorage.setItem(DIAG_KEY, JSON.stringify(arr));
    } catch (e) {}
  }

  function isDate(d) { return d instanceof Date && !isNaN(d.getTime()); }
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

    function fail(reason) {
      if (reason) logDiag('engine_error', reason);
      root.setAttribute('data-state', 'error');
      var e = q('.mihrab-screen__error');
      if (e) e.textContent = T.error;
    }

    if (!window.MihrabPrayer || typeof window.MihrabPrayer.appPrayerTimes !== 'function') { fail('engine_missing'); return; }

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
    var adhkarOn = cfg.adhkar === true;
    var adhkarMin = Math.max(1, Math.min(30, num(cfg.adhkarMinutes, 10)));
    var adhkarScript = cfg.adhkarScript === 'local' ? 'local' : 'ar';
    var adhkarTranslit = cfg.adhkarTranslit !== false;
    var adhkarMeaning = cfg.adhkarMeaning !== false;
    var adhkarLang = String(cfg.adhkarLang || lang);
    var adhkarBase = String(cfg.adhkarBase || '');
    var adhkarArData = null;
    var adhkarLangData = null;
    var adhkarEnData = null;
    var adhkarLoading = false;
    var lastAdhkarSlide = '';
    var adhkarBarNeedsSync = true;
    var adhkarBarRaf = 0;

    var slidesOn = cfg.slides === true;
    var slidesDurSec = Math.max(4, Math.min(120, num(cfg.slidesDuration, 12)));
    var slidesCounter = cfg.slidesCounter === true;
    var slidesItems = Array.isArray(cfg.slidesItems) ? cfg.slidesItems.filter(function (it) {
      return it && (it.image || it.title || it.text);
    }) : [];
    var badSlideImgs = {};
    var preloadedSlideImgs = {};
    var lastSlideKey = '';
    var slideSeq = 0;
    var slidesBarNeedsSync = true;
    var slidesBarRaf = 0;
    var slideNextTimer = 0;
    var playedSlots = {};
    var activeSlot = null;
    var slotsDay = '';

    function preloadSlideUrl(url) {
      var u = String(url || '');
      if (!u || !/^https?:\/\//i.test(u) || badSlideImgs[u]) return null;
      if (preloadedSlideImgs[u]) return preloadedSlideImgs[u];
      var entry = { img: null, ready: false, bgSrc: '', viewSrc: '', promise: null };
      preloadedSlideImgs[u] = entry;
      if (typeof Image !== 'function') { entry.ready = true; entry.promise = Promise.resolve(true); return entry; }
      var im = new Image();
      im.decoding = 'async';
      entry.img = im;
      var prepareBitmaps = function () {
        var nw = im.naturalWidth || 0;
        var nh = im.naturalHeight || 0;
        if (!nw || !nh || typeof document === 'undefined' || !document.createElement) return;
        if (!entry.bgSrc) {
          try {
            var cv = document.createElement('canvas');
            cv.width = 64;
            cv.height = 36;
            var ctx = cv.getContext && cv.getContext('2d');
            if (ctx) {
              ctx.drawImage(im, 0, 0, 64, 36);
              entry.bgSrc = cv.toDataURL('image/jpeg', 0.6);
            }
          } catch (e) { entry.bgSrc = ''; }
        }
        if (!entry.viewSrc && (nw > 1920 || nh > 1080)) {
          try {
            var scale = Math.min(1920 / nw, 1080 / nh);
            var tw = Math.max(1, Math.round(nw * scale));
            var th = Math.max(1, Math.round(nh * scale));
            var cv2 = document.createElement('canvas');
            cv2.width = tw;
            cv2.height = th;
            var ctx2 = cv2.getContext && cv2.getContext('2d');
            if (ctx2) {
              ctx2.drawImage(im, 0, 0, tw, th);
              entry.viewSrc = cv2.toDataURL('image/jpeg', 0.88);
            }
          } catch (e) { entry.viewSrc = ''; }
        }
      };
      entry.promise = new Promise(function (resolve) {
        var settled = false;
        var finish = function (ok) {
          if (settled) return;
          settled = true;
          if (ok) { prepareBitmaps(); entry.ready = true; resolve(true); }
          else { badSlideImgs[u] = 1; resolve(false); }
        };
        im.onload = function () {
          if (typeof im.decode === 'function') {
            im.decode().then(function () { finish(true); }, function () { finish(true); });
          } else {
            finish(true);
          }
        };
        im.onerror = function () { finish(false); };
        im.src = u;
        if (im.complete && im.naturalWidth > 0) {
          if (typeof im.decode === 'function') {
            im.decode().then(function () { finish(true); }, function () { finish(true); });
          } else {
            finish(true);
          }
        }
      });
      return entry;
    }
    function preloadGroup(grp) {
      if (!Array.isArray(grp)) return;
      grp.forEach(function (it) {
        if (it && it.image) preloadSlideUrl(it.image);
      });
    }

    function parseScheduleToken(tok) {
      var t = String(tok || '').trim();
      if (!t) return null;
      var m = /^(\d{1,2}):(\d{2})(?::(\d{2}))?$/.exec(t);
      if (m) {
        var h = +m[1], n = +m[2], s = m[3] ? +m[3] : 0;
        if (h >= 0 && h <= 23 && n >= 0 && n <= 59 && s >= 0 && s <= 59) {
          return { type: 'fixed', hhmm: (h < 10 ? '0' : '') + h + ':' + (n < 10 ? '0' : '') + n, ss: s };
        }
        return null;
      }
      m = /^(fajr|sunrise|dhuhr|asr|maghrib|isha)-(\d{1,3})(?::(\d{2}))?$/i.exec(t);
      if (m) {
        var min = +m[2], ss = m[3] ? +m[3] : 0;
        if (min >= 0 && min <= 360 && ss >= 0 && ss <= 59) {
          return { type: 'rel', anchor: m[1].toLowerCase(), sec: min * 60 + ss };
        }
      }
      return null;
    }
    function resolveGroupSlots(day, times, groups) {
      var slots = [];
      groups.forEach(function (grp, gi) {
        var raw = '';
        for (var k = 0; k < grp.length; k++) {
          if (grp[k].schedule) { raw = String(grp[k].schedule); break; }
        }
        if (!raw) return;
        var durMs = grp.length * slidesDurSec * 1000;
        raw.split(/[,;\r\n]+/).forEach(function (tok, si) {
          var p = parseScheduleToken(tok);
          if (!p) return;
          var schedMs = NaN;
          if (p.type === 'fixed') {
            var dt = buildDateInTz(day, p.hhmm, tz);
            if (isDate(dt)) schedMs = dt.getTime() + p.ss * 1000;
          } else if (times && isDate(times[p.anchor])) {
            schedMs = times[p.anchor].getTime() + p.sec * 1000;
          }
          if (isFinite(schedMs)) {
            slots.push({ key: day + '|' + gi + '|' + si + '|' + schedMs, group: grp, schedMs: schedMs, durMs: durMs });
          }
        });
      });
      slots.sort(function (a, b) { return a.schedMs - b.schedMs; });
      return slots;
    }

    function validSlides() {
      return slidesItems.filter(function (it) {
        var hasImg = it.image && /^https?:\/\//i.test(String(it.image)) && !badSlideImgs[it.image];
        return hasImg || it.title || it.text;
      });
    }
    function groupedSlides() {
      var list = validSlides();
      var map = {};
      var order = [];
      list.forEach(function (it) {
        var g = String(it.group || 'General').trim() || 'General';
        if (!map[g]) { map[g] = []; order.push(g); }
        map[g].push(it);
      });
      return order.map(function (g) { return map[g]; });
    }
    function fillWords(el, text, mode) {
      while (el.firstChild) el.removeChild(el.firstChild);
      if (mode !== 'words') { el.textContent = text; return; }
      var lines = String(text).split(/\r?\n/);
      var wi = 0;
      lines.forEach(function (line, li) {
        if (li > 0) el.appendChild(document.createElement('br'));
        line.split(/\s+/).filter(Boolean).forEach(function (word, idx) {
          if (idx > 0) el.appendChild(document.createTextNode(' '));
          var sp = document.createElement('span');
          sp.className = 'mihrab-screen__word';
          sp.style.animationDelay = Math.min(1400, wi * 55) + 'ms';
          sp.textContent = word;
          el.appendChild(sp);
          wi++;
        });
      });
    }
    function renderSlide(elapsedSec, nowDate, listOverride) {
      var list = Array.isArray(listOverride) && listOverride.length ? listOverride : validSlides();
      if (!list.length) return false;
      var total = list.length * slidesDurSec;
      var pos = ((elapsedSec % total) + total) % total;
      var idx = Math.floor(pos / slidesDurSec);
      var slideElapsed = pos - idx * slidesDurSec;
      var item = list[idx];
      var imgUrl = (item.image && /^https?:\/\//i.test(String(item.image)) && !badSlideImgs[item.image]) ? String(item.image) : '';
      var animIn = item.anim_in || 'soft';
      var animText = item.anim_text || 'words';
      var animLoop = item.anim_loop || 'float_sheen';
      var animOut = item.anim_out || 'fade';
      var key = idx + ':' + (item.group || 'General') + ':' + imgUrl + ':' + (item.title || '') + ':' + (item.text || '') + ':' + animIn + ':' + animText + ':' + animLoop + ':' + animOut;
      var clk = q('.mihrab-screen__slides-clock');
      if (clk) clk.textContent = hm(nowDate);
      var syncSlidesBar = function () {
        var bar = q('.mihrab-screen__slides-bar > span');
        if (!bar) return;
        var startRatio = Math.max(0, Math.min(1, slideElapsed / Math.max(1, slidesDurSec)));
        var remaining = Math.max(0.1, slidesDurSec - slideElapsed);
        if (slidesBarRaf && typeof cancelAnimationFrame === 'function') cancelAnimationFrame(slidesBarRaf);
        if (slideNextTimer) { clearTimeout(slideNextTimer); slideNextTimer = 0; }
        bar.style.transition = 'none';
        bar.style.transform = 'scaleX(' + startRatio.toFixed(4) + ')';
        void bar.offsetWidth;
        var startAnim = function () {
          slidesBarRaf = 0;
          bar.style.transition = 'transform ' + remaining.toFixed(2) + 's linear';
          bar.style.transform = 'scaleX(1)';
        };
        if (typeof requestAnimationFrame === 'function') slidesBarRaf = requestAnimationFrame(startAnim);
        else startAnim();
        slideNextTimer = setTimeout(function () {
          slideNextTimer = 0;
          if (typeof loop === 'function') loop();
        }, Math.max(50, Math.round(remaining * 1000) + 20));
      };
      if (key === lastSlideKey) {
        if (slidesBarNeedsSync) { slidesBarNeedsSync = false; syncSlidesBar(); }
        return true;
      }
      lastSlideKey = key;
      slidesBarNeedsSync = false;
      var mySeq = ++slideSeq;
      var nextItem = list[(idx + 1) % list.length];
      if (nextItem && nextItem.image) preloadSlideUrl(nextItem.image);
      var pre = imgUrl ? preloadSlideUrl(imgUrl) : null;
      var stage = q('.mihrab-screen__slide-stage');
      var bgEl = q('.mihrab-screen__slides-bg');
      var applySlide = function () {
        if (mySeq !== slideSeq) return;
        syncSlidesBar();
        var ix = q('.mihrab-screen__slides-idx');
        if (ix) {
          ix.hidden = !slidesCounter;
          ix.textContent = slidesCounter ? ((idx + 1) + ' / ' + list.length) : '';
        }
        var hasText = Boolean((item.title && String(item.title).trim()) || (item.text && String(item.text).trim()));
        var isImgOnly = Boolean(imgUrl) && !hasText;
        if (bgEl) {
          bgEl.decoding = 'async';
          bgEl.hidden = !isImgOnly;
          if (isImgOnly) {
            var bgTarget = (pre && pre.bgSrc) ? pre.bgSrc : imgUrl;
            if (bgEl.getAttribute('src') !== bgTarget) bgEl.src = bgTarget;
          } else {
            bgEl.removeAttribute('src');
          }
        }
        var media = q('.mihrab-screen__slide-media');
        var imgEl = q('.mihrab-screen__slide-img');
        var copy = q('.mihrab-screen__slide-copy');
        var tEl = q('.mihrab-screen__slide-title');
        var rEl = q('.mihrab-screen__slide-rule');
        var xEl = q('.mihrab-screen__slide-text');
        if (media && imgEl) {
          imgEl.decoding = 'async';
          media.hidden = !imgUrl;
          if (imgUrl) {
            imgEl.onerror = function () {
              badSlideImgs[imgUrl] = 1;
              logDiag('slide_error', imgUrl);
              lastSlideKey = '';
              if (typeof loop === 'function') loop();
            };
            var imgTarget = (pre && pre.viewSrc) ? pre.viewSrc : imgUrl;
            if (imgEl.getAttribute('src') !== imgTarget) imgEl.src = imgTarget;
          } else {
            imgEl.onerror = null;
            imgEl.removeAttribute('src');
          }
        }
        var tStr = item.title ? String(item.title) : '';
        var xStr = item.text ? String(item.text) : '';
        if (tEl) {
          tEl.hidden = !tStr;
          if (tStr) fillWords(tEl, tStr, animText);
          else tEl.textContent = '';
        }
        if (rEl) rEl.hidden = !(tStr && xStr);
        if (xEl) {
          xEl.hidden = !xStr;
          if (xStr) fillWords(xEl, xStr, animText);
          else xEl.textContent = '';
        }
        if (copy) copy.hidden = !hasText;
        if (stage) {
          stage.setAttribute('data-in', animIn);
          stage.setAttribute('data-loop', animLoop);
          stage.setAttribute('data-out', animOut);
          stage.classList.toggle('is-img-only', isImgOnly);
          stage.classList.toggle('is-text-only', !imgUrl && hasText);
          stage.classList.toggle('is-split', Boolean(imgUrl) && hasText);
          stage.classList.remove('is-fading');
          stage.classList.remove('is-enter');
          void stage.offsetWidth;
          stage.classList.add('is-enter');
        }
      };
      var runSwap = function () {
        if (mySeq !== slideSeq) return;
        if (typeof requestAnimationFrame === 'function') {
          requestAnimationFrame(function () { if (mySeq === slideSeq) applySlide(); });
        } else {
          applySlide();
        }
      };
      if (stage && root.getAttribute('data-state') === 'slides') {
        stage.classList.add('is-fading');
        setTimeout(runSwap, 160);
      } else {
        runSwap();
      }
      return true;
    }

    function loadAdhkar() {
      if (!adhkarOn || adhkarLoading || adhkarArData) return;
      if (typeof fetch !== 'function') return;
      adhkarLoading = true;
      var pAr = fetch(adhkarBase + 'assets/adhkar-ar.json').then(function (r) { return r.ok ? r.json() : null; }).catch(function () { return null; });
      var needLang = adhkarLang !== 'ar' && (adhkarScript === 'local' || adhkarTranslit || adhkarMeaning);
      var pEn = needLang
        ? fetch(adhkarBase + 'languages/adhkar-en.json').then(function (r) { return r.ok ? r.json() : null; }).catch(function () { return null; })
        : Promise.resolve(null);
      var pLang = (needLang && adhkarLang !== 'en')
        ? fetch(adhkarBase + 'languages/adhkar-' + encodeURIComponent(adhkarLang) + '.json').then(function (r) { return r.ok ? r.json() : null; }).catch(function () { return null; })
        : Promise.resolve(null);
      Promise.all([pAr, pEn, pLang]).then(function (res) {
        adhkarArData = Array.isArray(res[0]) ? res[0] : [];
        adhkarEnData = res[1] && typeof res[1] === 'object' ? res[1] : null;
        adhkarLangData = adhkarLang === 'en' ? adhkarEnData : (res[2] && typeof res[2] === 'object' ? res[2] : null);
        adhkarLoading = false;
        if (typeof loop === 'function') loop();
      }).catch(function () { adhkarLoading = false; logDiag('adhkar_error', 'load_failed'); });
    }
    function adhkarRepeatFor(item, prayer) {
      var v = item.repeat && typeof item.repeat === 'object' ? num(item.repeat[prayer], num(item.repeat.default, 1)) : num(item.repeat, 1);
      return Math.max(1, Math.round(v));
    }
    function adhkarDurFor(item, prayer) {
      var baseSec = Math.max(10, num(item.sec, 18));
      var rep = adhkarRepeatFor(item, prayer);
      if (item.repeat && typeof item.repeat === 'object' && rep > 1) return Math.round(baseSec * 2.1);
      return baseSec;
    }
    function adhkarSlidesFor(prayer) {
      if (!Array.isArray(adhkarArData)) return [];
      return adhkarArData.filter(function (item) {
        var ps = item && item.prayers;
        return Array.isArray(ps) && (ps.indexOf('all') >= 0 || ps.indexOf(prayer) >= 0);
      });
    }
    function renderAdhkar(prayer, elapsedSec, nowDate) {
      if (!adhkarArData) { loadAdhkar(); return false; }
      var slides = adhkarSlidesFor(prayer);
      if (!slides.length) return false;
      var total = 0;
      slides.forEach(function (it) { total += adhkarDurFor(it, prayer); });
      var pos = ((elapsedSec % total) + total) % total;
      var acc = 0, idx = 0, slideElapsed = 0, slideDur = 18;
      for (var s = 0; s < slides.length; s++) {
        var d = adhkarDurFor(slides[s], prayer);
        if (pos < acc + d) { idx = s; slideElapsed = pos - acc; slideDur = d; break; }
        acc += d;
      }
      var item = slides[idx];
      var key = prayer + ':' + item.id + ':' + adhkarLang + ':' + adhkarScript + ':' + (adhkarTranslit ? 1 : 0) + ':' + (adhkarMeaning ? 1 : 0);
      var clk = q('.mihrab-screen__adhkar-clock');
      if (clk) clk.textContent = hm(nowDate);
      var syncBar = function () {
        var bar = q('.mihrab-screen__adhkar-bar > span');
        if (!bar) return;
        var startRatio = Math.max(0, Math.min(1, slideElapsed / Math.max(1, slideDur)));
        var remaining = Math.max(0.1, slideDur - slideElapsed);
        if (adhkarBarRaf && typeof cancelAnimationFrame === 'function') cancelAnimationFrame(adhkarBarRaf);
        bar.style.transition = 'none';
        bar.style.transform = 'scaleX(' + startRatio.toFixed(4) + ')';
        void bar.offsetWidth;
        var startAnim = function () {
          adhkarBarRaf = 0;
          bar.style.transition = 'transform ' + remaining.toFixed(2) + 's linear';
          bar.style.transform = 'scaleX(1)';
        };
        if (typeof requestAnimationFrame === 'function') adhkarBarRaf = requestAnimationFrame(startAnim);
        else startAnim();
      };
      if (key === lastAdhkarSlide) {
        if (adhkarBarNeedsSync) { adhkarBarNeedsSync = false; syncBar(); }
        return true;
      }
      lastAdhkarSlide = key;
      adhkarBarNeedsSync = false;
      syncBar();
      var body = q('.mihrab-screen__adhkar-body');
      var apply = function () {
        var ix = q('.mihrab-screen__adhkar-idx');
        if (ix) ix.textContent = (idx + 1) + ' / ' + slides.length;
        var repVal = adhkarRepeatFor(item, prayer);
        var repEl = q('.mihrab-screen__adhkar-rep');
        if (repEl) {
          repEl.hidden = false;
          repEl.textContent = '×' + repVal;
        }
        var locItem = adhkarLangData && adhkarLangData[item.id] ? adhkarLangData[item.id] : null;
        var enItem = adhkarEnData && adhkarEnData[item.id] ? adhkarEnData[item.id] : null;
        var trRaw = (locItem && locItem.tr) ? String(locItem.tr) : ((enItem && enItem.tr) ? String(enItem.tr) : '');
        var hasLocMeaning = Boolean(locItem && locItem.meaning);
        var mnRaw = hasLocMeaning ? String(locItem.meaning) : ((enItem && enItem.meaning) ? String(enItem.meaning) : '');
        var mnDir = (hasLocMeaning && (adhkarLang === 'ur' || adhkarLang === 'fa')) ? 'rtl' : 'ltr';
        var useLocal = adhkarScript === 'local' && Boolean(mnRaw);
        var arEl = q('.mihrab-screen__adhkar-ar');
        var arTxt = String(item.ar || '');
        if (arEl) {
          arEl.hidden = Boolean(useLocal);
          if (!useLocal) {
            arEl.textContent = arTxt;
            arEl.classList.toggle('is-long', arTxt.length > 155);
            arEl.classList.toggle('is-quran', Boolean(item.quran));
          }
        }
        var trEl = q('.mihrab-screen__adhkar-tr');
        var trTxt = (!useLocal && adhkarTranslit && trRaw) ? trRaw : '';
        if (trEl) {
          trEl.hidden = !trTxt;
          trEl.setAttribute('dir', 'ltr');
          trEl.textContent = trTxt;
        }
        var mnEl = q('.mihrab-screen__adhkar-mean');
        var mnTxt = ((useLocal || adhkarMeaning) && mnRaw) ? mnRaw : '';
        if (mnEl) {
          mnEl.hidden = !mnTxt;
          mnEl.setAttribute('dir', mnDir);
          mnEl.classList.toggle('is-primary', Boolean(useLocal));
          mnEl.classList.toggle('is-long', Boolean(useLocal) && mnTxt.length > 190);
          mnEl.textContent = mnTxt;
        }
        var sepEl = q('.mihrab-screen__adhkar-sep');
        if (sepEl) sepEl.hidden = useLocal || (!trTxt && !mnTxt);
        var srcEl = q('.mihrab-screen__adhkar-src');
        if (srcEl) {
          srcEl.textContent = (locItem && locItem.src) ? String(locItem.src) : ((enItem && enItem.src) ? String(enItem.src) : String(item.src || ''));
        }
        if (body) body.classList.toggle('is-dense', !useLocal && Boolean(trTxt || mnTxt) && arTxt.length > 220);
        if (body) body.classList.remove('is-fading');
      };
      if (body && root.getAttribute('data-state') === 'adhkar') {
        body.classList.add('is-fading');
        setTimeout(apply, 220);
      } else {
        apply();
      }
      return true;
    }
    if (adhkarOn) loadAdhkar();

    var loc = {
      lat: num(cfg.lat, NaN), lng: num(cfg.lng, NaN),
      countryCode: String(cfg.country || '').toUpperCase(),
      city: cfg.city || '', asciiName: cfg.city || '',
      elevationM: num(cfg.elev, 0), tz: tz
    };
    if (!isFinite(loc.lat) || !isFinite(loc.lng)) { fail('invalid_coords'); return; }

    var hijriShift = Math.max(-2, Math.min(2, Math.round(num(cfg.hijriOffset, 0)))) * 86400000;
    var fmtHM, fmtDay, fmtWeek, dateFmt, hijriFmt, clockFmt;
    try {
      fmtHM = new Intl.DateTimeFormat('en-GB', { hour: '2-digit', minute: '2-digit', hour12: false, timeZone: tz });
      clockFmt = new Intl.DateTimeFormat('en-GB', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false, timeZone: tz });
      fmtDay = new Intl.DateTimeFormat('en-CA', { year: 'numeric', month: '2-digit', day: '2-digit', timeZone: tz });
      fmtWeek = new Intl.DateTimeFormat('en-US', { weekday: 'short', timeZone: tz });
      dateFmt = new Intl.DateTimeFormat(T.locale, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric', timeZone: tz });
      try { hijriFmt = new Intl.DateTimeFormat(T.hijri, { day: 'numeric', month: 'long', year: 'numeric', timeZone: tz }); } catch (e) { hijriFmt = null; logDiag('hijri_error', e && e.message ? e.message : 'unsupported'); }
    } catch (e) { fail('tz_error: ' + (e && e.message ? e.message : tz)); return; }

    var hm = function (d) { return isDate(d) ? fmtHM.format(d) : '--:--'; };
    var timetable = (cfg.timetable && typeof cfg.timetable === 'object') ? cfg.timetable : null;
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

    // Demo mode (preview / testing): shift the clock to a moment of a given state.
    var offset = 0;
    function now() { return new Date(Date.now() + offset); }
    if (cfg.demo) {
      try {
        var t0 = timesFor(fmtDay.format(new Date()));
        var base = t0.asr.getTime() + iq.asr * MIN;
        var dp = (cfg.demoPrayer && PRAYERS.indexOf(cfg.demoPrayer) >= 0) ? cfg.demoPrayer : 'asr';
        var dpTime = t0[dp] || t0.asr;
        var dpBase = dpTime.getTime() + iq[dp] * MIN;
        var dpBo = blackoutOn ? blackoutMin[dp] * MIN : iqamaMsgSec * 1000;
        var friDay = fmtDay.format(new Date());
        for (var fi = 0; fi < 7; fi++) {
          var cand = new Date(Date.now() + fi * 86400000);
          if (fmtWeek.format(cand) === 'Fri') { friDay = fmtDay.format(cand); break; }
        }
        var friTimes = timesFor(friDay);
        var targets = {
          adhan: t0.asr.getTime() + Math.max(1, iq.asr - 4) * MIN + 23000,
          iqama: base + 3000,
          blackout: base + (iqamaMsgSec + 60) * 1000,
          adhkar: dpBase + dpBo + 2000,
          slides: t0.dhuhr.getTime() - 47 * MIN,
          friday: (friTimes && isDate(friTimes.dhuhr)) ? (friTimes.dhuhr.getTime() + 3000) : base,
          normal: t0.dhuhr.getTime() - 47 * MIN
        };
        if (targets[cfg.demo]) offset = targets[cfg.demo] - Date.now();
      } catch (e) { offset = 0; }
    }

    // Multi-background rotation with smooth cross-fade and broken-URL auto-skip.
    var bgImgs = root.querySelectorAll('.mihrab-screen__bg-img');
    var bgList = Array.isArray(cfg.backgrounds) && cfg.backgrounds.length
      ? cfg.backgrounds.filter(function (u) { return /^https?:\/\//i.test(String(u || '')); })
      : (cfg.background && /^https?:\/\//i.test(String(cfg.background)) ? [cfg.background] : []);
    var bgRotate = cfg.backgroundRotate || 'prayer';
    var bgIntervalMs = Math.max(1, Math.min(1440, num(cfg.backgroundInterval, 30))) * MIN;
    var badBgs = {};
    var activeBgSlot = 0;
    var shownBgUrl = bgList[0] || '';
    var pendingBgUrl = '';

    function dropAllBg() {
      root.classList.remove('has-image');
      Array.prototype.forEach.call(bgImgs, function (im) { im.classList.remove('is-active'); im.removeAttribute('src'); });
    }
    function validBgs() {
      return bgList.filter(function (u) { return !badBgs[u]; });
    }
    function pickBg(day, times, t) {
      var list = validBgs();
      if (!list.length) return '';
      if (list.length === 1 || bgRotate === 'fixed') return list[0];
      if (bgRotate === 'daily') {
        var dp = day.split('-');
        var doy = Math.floor(Date.UTC(+dp[0], +dp[1] - 1, +dp[2]) / 86400000);
        return list[((doy % list.length) + list.length) % list.length];
      }
      if (bgRotate === 'interval') {
        return list[Math.floor(t / bgIntervalMs) % list.length];
      }
      // Default: "prayer" — rotate after each prayer (Fajr, Sunrise, Dhuhr, Asr, Maghrib, Isha).
      var idx = 0;
      for (var i = 0; i < ORDER.length; i++) {
        var dt = times[ORDER[i]];
        if (isDate(dt) && t >= dt.getTime()) idx = i;
      }
      return list[idx % list.length];
    }
    function showBg(url) {
      if (!url) { dropAllBg(); return; }
      if (url === shownBgUrl || url === pendingBgUrl || !bgImgs.length) return;
      pendingBgUrl = url;
      var probe = new Image();
      probe.onload = function () {
        if (pendingBgUrl !== url) return;
        pendingBgUrl = '';
        shownBgUrl = url;
        root.classList.add('has-image');
        if (bgImgs.length >= 2) {
          var nextSlot = activeBgSlot === 0 ? 1 : 0;
          bgImgs[nextSlot].src = url;
          bgImgs[nextSlot].classList.add('is-active');
          bgImgs[activeBgSlot].classList.remove('is-active');
          activeBgSlot = nextSlot;
        } else {
          bgImgs[0].src = url;
          bgImgs[0].classList.add('is-active');
        }
      };
      probe.onerror = function () {
        badBgs[url] = 1;
        logDiag('bg_error', url);
        pendingBgUrl = '';
        if (shownBgUrl === url) shownBgUrl = '';
        var left = validBgs();
        if (!left.length) dropAllBg();
        else showBg(left[0]);
      };
      probe.src = url;
    }
    function syncBg(day, times, t) {
      if (!bgList.length || !bgImgs.length) return;
      var want = pickBg(day, times, t);
      if (!want) { dropAllBg(); return; }
      showBg(want);
    }
    if (bgImgs.length && bgImgs[0].getAttribute('src')) {
      var firstImg = bgImgs[0];
      firstImg.addEventListener('error', function () {
        var bad = firstImg.getAttribute('src') || '';
        if (bad) { badBgs[bad] = 1; logDiag('bg_error', bad); }
        shownBgUrl = '';
        var left = validBgs();
        if (!left.length) dropAllBg();
        else showBg(left[0]);
      }, { once: true });
      if (firstImg.complete && firstImg.naturalWidth === 0) {
        var bad0 = firstImg.getAttribute('src') || '';
        if (bad0) { badBgs[bad0] = 1; logDiag('bg_error', bad0); }
        shownBgUrl = '';
        var left0 = validBgs();
        if (!left0.length) dropAllBg();
        else showBg(left0[0]);
      }
    }

    // News ticker.
    var news = (cfg.news || []).filter(function (s) { return String(s).trim() !== ''; });
    var ticker = q('.mihrab-screen__news');
    if (ticker) {
      if (news.length) {
        var track = q('.mihrab-screen__news-track');
        var chunk = news.map(function (s) { return '<span>' + esc(s) + '</span>'; }).join('<i aria-hidden="true"></i>') + '<i aria-hidden="true"></i>';
        var speed = Math.max(20, num(cfg.newsSpeed, 60));
        root.classList.add('has-news');
        var layoutTicker = function () {
          track.innerHTML = '<div>' + chunk + '</div>';
          var oneW = track.firstElementChild ? track.firstElementChild.getBoundingClientRect().width : 0;
          var viewW = ticker.clientWidth;
          var reps = oneW > 0 && viewW > 0 ? Math.max(1, Math.ceil(viewW / oneW) + 1) : 1;
          var half = new Array(reps + 1).join(chunk);
          track.innerHTML = '<div>' + half + '</div><div aria-hidden="true">' + half + '</div>';
          var halfW = oneW > 0 ? oneW * reps : viewW;
          var pxPerSec = speed * 1.15;
          var dur = halfW > 0 ? Math.max(8, halfW / pxPerSec) : Math.max(15, news.join(' ').length * 60 / speed);
          track.style.animationDuration = dur.toFixed(2) + 's';
        };
        layoutTicker();
        if (window.ResizeObserver) new ResizeObserver(layoutTicker).observe(ticker);
        else window.addEventListener('resize', layoutTicker);
        if (document.fonts && document.fonts.ready) document.fonts.ready.then(layoutTicker);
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
      var csvHijri = resolveCsvHijri(timetable, day);
      var h = csvHijri ? csvHijri : (hijriFmt ? hijriFmt.format(new Date(d.getTime() + hijriShift)) : '');
      if (!csvHijri && cfg.lang === 'bn') h = h.replace(/যুগ\s*$/, 'হিজরি');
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
      if (s !== 'slides' && slideNextTimer) { clearTimeout(slideNextTimer); slideNextTimer = 0; }
      if (root.getAttribute('data-state') !== s) root.setAttribute('data-state', s);
    }

    function frame() {
      var n = now();
      var day = fmtDay.format(n);
      var times = timesFor(day);
      if (!times || !isDate(times.fajr)) throw new Error('no times');
      // Jumu'ah label from Thursday after Isha until Friday Isha; blackout applies only to Friday Dhuhr.
      var wk = fmtWeek.format(n);
      var afterIsha = isDate(times.isha) && n.getTime() >= times.isha.getTime();
      var fridayLabel = (wk === 'Thu' && afterIsha) || (wk === 'Fri' && !afterIsha);
      var fridayBlackout = (wk === 'Fri' && !afterIsha);
      if (day + fridayLabel !== renderedDay) paintDay(day, times, fridayLabel);

      var t = n.getTime();
      syncBg(day, times, t);
      q('.mihrab-screen__clock').innerHTML = (function (s) {
        return s.slice(0, 5) + '<small>' + s.slice(5) + '</small>';
      })(clockFmt.format(n));

      if (day !== slotsDay) {
        slotsDay = day;
        playedSlots = {};
        activeSlot = null;
      }

      // Active prayer window? Core events always take priority; any running slide is silently deferred.
      for (var i = 0; isMosque && i < PRAYERS.length; i++) {
        var p = PRAYERS[i];
        var a = times[p];
        if (!isDate(a)) continue;
        var adhan = a.getTime();
        if (p === 'dhuhr' && fridayBlackout && fridayMin > 0) {
          if (t >= adhan && t < adhan + fridayMin * MIN) { activeSlot = null; setState('blackout'); return; }
          continue;
        }
        var iqama = adhan + iq[p] * MIN;
        if (t >= adhan && t < iqama) {
          activeSlot = null;
          markCurrent(p, t, times);
          var left = Math.ceil((iqama - t) / 1000);
          q('.mihrab-screen__big-name').textContent = '';
          q('.mihrab-screen__big-label').textContent = (T.iqamaIn || '').indexOf('{p}') >= 0 ? T.iqamaIn.replace('{p}', T[p]) : (T[p] + ' · ' + T.iqamaIn);
          root.classList.remove('is-now');
          q('.mihrab-screen__big-count').textContent = pad(Math.floor(left / 60)) + ':' + pad(left % 60);
          q('.mihrab-screen__bar > span').style.transform = 'scaleX(' + Math.max(0, Math.min(1, (iqama - t) / Math.max(1, iq[p] * MIN))) + ')';
          root.classList.toggle('is-final', left <= 60);
          setState('iqama');
          return;
        }
        if (t >= iqama && t < iqama + iqamaMsgSec * 1000) {
          activeSlot = null;
          markCurrent(p, t, times);
          q('.mihrab-screen__big-name').textContent = '';
          q('.mihrab-screen__big-label').textContent = (T.iqamaNow || '').indexOf('{p}') >= 0 ? T.iqamaNow.replace('{p}', T[p]) : (T[p] + ' · ' + T.iqamaNow);
          q('.mihrab-screen__big-count').textContent = '00:00';
          q('.mihrab-screen__bar > span').style.transform = 'scaleX(0)';
          root.classList.remove('is-final');
          root.classList.add('is-now');
          setState('iqama-now');
          return;
        }
        if (blackoutOn && t >= iqama && t < iqama + blackoutMin[p] * MIN) { activeSlot = null; setState('blackout'); return; }
        if (adhkarOn) {
          var adhkarStart = blackoutOn ? (iqama + blackoutMin[p] * MIN) : (iqama + iqamaMsgSec * 1000);
          var adhkarEnd = adhkarStart + adhkarMin * MIN;
          if (t >= adhkarStart && t < adhkarEnd) {
            activeSlot = null;
            if (!adhkarArData) {
              loadAdhkar();
              if (root.getAttribute('data-state') === 'loading') setState(blackoutOn ? 'blackout' : 'adhkar');
              return;
            }
            if (adhkarSlidesFor(p).length) {
              setState('adhkar');
              renderAdhkar(p, (t - adhkarStart) / 1000, n);
              return;
            }
          }
        }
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
      var label = (nextKey === 'dhuhr' && fridayLabel && fridayMin > 0) ? T.jumuah : T[nextKey];
      var s = Math.max(0, Math.floor((nextTime.getTime() - t) / 1000));
      q('.mihrab-screen__next-label').textContent = nextKey === 'sunrise' ? T.sunriseIn : T.adhanOf.replace('{p}', label);
      q('.mihrab-screen__next-count').textContent = pad(Math.floor(s / 3600)) + ':' + pad(Math.floor((s % 3600) / 60)) + ':' + pad(s % 60);
      var groups = slidesOn ? groupedSlides() : [];
      if (slidesOn && groups.length > 0) {
        if (cfg.demo === 'slides') {
          var demoList = validSlides();
          if (demoList.length) {
            if (!cfg.demoInitMs) {
              cfg.demoInitMs = t;
              preloadGroup(demoList);
            }
            if ((t - cfg.demoInitMs) < 3000) {
              setState('normal');
              return;
            }
            if (!cfg.demoSlideStart) cfg.demoSlideStart = t;
            setState('slides');
            renderSlide((t - cfg.demoSlideStart) / 1000, n, demoList);
            return;
          }
        } else {
          var slots = resolveGroupSlots(day, times, groups);
          var preloadWin = 120 * 1000;
          var deferWin = 4 * 3600 * 1000;
          for (var pi = 0; pi < slots.length; pi++) {
            var psl = slots[pi];
            if (!playedSlots[psl.key] && psl.schedMs - t <= preloadWin && (t - psl.schedMs) <= deferWin) {
              preloadGroup(psl.group);
            }
          }
          if (s > 180) {
            if (activeSlot) {
              var elSec = (t - activeSlot.startMs) / 1000;
              if (elSec < activeSlot.durMs / 1000) {
                setState('slides');
                renderSlide(elSec, n, activeSlot.group);
                return;
              }
              playedSlots[activeSlot.key] = true;
              activeSlot = null;
            }
            for (var si = 0; si < slots.length; si++) {
              var sl = slots[si];
              if (!playedSlots[sl.key] && sl.schedMs <= t && (t - sl.schedMs) <= deferWin) {
                activeSlot = { key: sl.key, group: sl.group, startMs: t, durMs: sl.durMs };
                setState('slides');
                renderSlide(0, n, activeSlot.group);
                return;
              }
            }
          } else if (activeSlot) {
            // Silently defer until after the upcoming adhan/prayer/adhkar process finishes.
            activeSlot = null;
          }
        }
      }
      setState('normal');
    }

    var timer;
    function loop() {
      try { frame(); } catch (e) { fail(e && e.message ? e.message : 'runtime_error'); clearInterval(timer); }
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
    document.addEventListener('visibilitychange', function () {
      if (document.visibilityState === 'visible') {
        adhkarBarNeedsSync = true;
        slidesBarNeedsSync = true;
        if (typeof loop === 'function' && root.getAttribute('data-state') !== 'error') loop();
      }
      if (!lock || lock.released) wake();
    });
  }

  function boot() {
    var els = document.querySelectorAll('.mihrab-screen[data-state="loading"]');
    for (var i = 0; i < els.length; i++) init(els[i]);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot);
  else boot();
})();
