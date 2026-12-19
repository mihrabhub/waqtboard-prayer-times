# Mihrab Prayer Times — WordPress plugin

Islamic prayer times for any WordPress site, computed **100% offline in the visitor's browser** by the [Mihrab Prayer](https://github.com/mihrabhub/mihrab-prayer) engine — calibrated against official national calendars in 23 countries, with a global astronomical solver everywhere else. No API keys, no external requests, no tracking.

![Mihrab Prayer Times on a laptop, a mosque TV and a phone](docs/promo.png)

## Features

- Works for any location worldwide: the 23 calibrated countries follow their official calendars, every other country (or an empty country code) uses the global astronomical solver.
- Shortcode `[mihrab_prayer_times]` and a classic sidebar widget.
- Next-prayer panel with a live countdown; after Isha it switches to tomorrow's Fajr.
- Gregorian and Hijri (Umm al-Qura) date.
- 12 languages — Arabic, English, Turkish, French, Urdu, Indonesian, Malay, Dari/Persian (Afghanistan), Bengali, Russian, German, Spanish (right-to-left handled automatically), light / dark / automatic theme in MihrabHub colours.
- Responsive by default (`layout="auto"`): a compact list in sidebars and on phones, six tiles in wide content areas — decided by the width the card actually gets, not by a fixed setting.
- Isolated styles: theme rules for lists, links and headings do not leak into the card.
- Loading skeleton, clear error message for invalid settings, and a no-JavaScript notice.
- Settings page with a live preview and copyable shortcodes.
- Mosque screen mode for TVs (see below).

## Installation

1. Download this repository as a ZIP (**Code → Download ZIP**) and rename the folder inside to `mihrab-prayer-times` if needed.
2. In WordPress go to **Plugins → Add New → Upload Plugin**, choose the ZIP, then **Activate**.
3. Open **Settings → Mihrab Prayer Times**, enter your city, ISO-2 country code, coordinates and IANA time zone, and save.
4. Add `[mihrab_prayer_times]` to a page, post or Shortcode block, or add the **Mihrab Prayer Times** widget to a sidebar.

Requires WordPress 5.8+ and PHP 7.4+.

## Shortcode attributes

Every attribute is optional and overrides the saved settings for that one card.

| Attribute | Values | Example |
|---|---|---|
| `city` | Name shown on the card | `city="Istanbul"` |
| `country` | ISO-2 code (selects the official calibration) | `country="TR"` |
| `lat`, `lng` | Decimal degrees | `lat="41.0082" lng="28.9784"` |
| `elev` | Elevation in metres | `elev="39"` |
| `tz` | IANA time zone | `tz="Europe/Istanbul"` |
| `lang` | `ar` (default), `en`, `tr`, `fr`, `ur`, `id`, `ms`, `fa`, `bn`, `ru`, `de`, `es` | `lang="tr"` |
| `theme` | `auto` (default), `light`, `dark` | `theme="dark"` |
| `hijri_offset` | `0` (default) … `-2` to `2`: days added to the Umm al-Qura Hijri date, to follow the local moon sighting | `hijri_offset="-1"` |
| `logo` | Logo in the card header: empty (default) = Mihrab logo, `none` = no logo, or the URL of your own image | `logo="none"` · `logo="https://example.org/logo.png"` |
| `layout` | `auto` (default: list when narrow, six tiles when there is room), `card` (always the compact list), `wide` (always tiles: 6 in a row, 3×2 on phones) | `layout="card"` |

### Hiding or replacing the logo

The card shows the Mihrab logo by default. To hide it, use `logo="none"`; to show your mosque's or site's logo
instead, give the URL of an image (square images look best). The same choice is in **Settings → Mihrab Prayer
Times → Card logo**, which applies to every card and widget. The line “Powered by Mihrab Prayer - mihrabhub.com”
is separate and stays.

```
[mihrab_prayer_times logo="none"]
[mihrab_prayer_times logo="https://example.org/wp-content/uploads/mosque-logo.png"]
```

```text
[mihrab_prayer_times city="Istanbul" country="TR" lat="41.0082" lng="28.9784" tz="Europe/Istanbul" layout="wide"]
```

Officially calibrated countries: AE, BH, DZ, EG, ID, IQ, JO, KG, KW, KZ, LB, LY, MA, MY, OM, PS, QA, SA, SG, SY, TN, TR, YE.

## Mosque screen

A full-screen display for mosque TVs, in two ways:

- **Standalone page:** open `https://your-site.com/?mihrab-screen=1` on the TV (no theme, header or menus). Can be turned off in the settings.
- **Shortcode:** `[mihrab_mosque_screen]` in any page.

How it behaves:

1. **Normal:** big clock, Gregorian and Hijri date, mosque name (only if set), adhan and iqama time of every prayer, countdown to the next adhan, optional news ticker.
2. **After the adhan:** the clock in the centre is replaced by a countdown to the iqama with a progress bar (amber in the last minute); the name, date and prayer tiles stay on screen.
3. **At the iqama:** "Iqama time" blinks gently and the counter shows the time elapsed since the iqama with a minus sign (e.g. `-00:42`) for one minute.
4. **During the prayer (optional):** the screen goes black and wakes up by itself after the chosen number of minutes from the iqama.
5. **Friday:** at the Dhuhr adhan there is no iqama countdown; the screen goes black for the chosen minutes (0 = treat Friday like any other day).

A web page cannot switch a TV off, so "off" is a fully black screen. On mouse movement a "Full screen" button appears; the page asks the browser to keep the screen awake where supported.

### Options

Everything has a default, can be saved in **Settings → Mihrab Prayer Times → Mosque screen**, and can be overridden per screen with a shortcode attribute or, on the standalone page, a URL parameter with the same name (e.g. `?mihrab-screen=1&blackout=off`).

| Attribute | Default | Meaning |
|---|---|---|
| `mode` | `mosque` | `mosque`: adhan + iqama times, iqama countdown, optional black screen. `display`: general screen for homes, airports or shops — adhan times only, no iqama, never goes black |
| `mosque` | empty | Title at the top in both modes; empty = “مواقيت الصلاة / Prayer Times”, `none` = no title |
| `iqama` | `20,15,15,10,15` | Minutes from adhan to iqama for Fajr, Dhuhr, Asr, Maghrib, Isha |
| `iqama_fajr` … `iqama_isha` | 20 / 15 / 15 / 10 / 15 | Same, one prayer at a time |
| `blackout` | `on` | Black screen during the prayer (`on` / `off`, mosque mode only) |
| `blackout_minutes` | `15` | Minutes after the iqama before the screen wakes up: one number for all prayers, or five (`20,15,15,10,15` for Fajr, Dhuhr, Asr, Maghrib, Isha); `0` keeps the screen on for that prayer |
| `iqama_message` | `60` | Seconds the blinking "Iqama time" and the elapsed counter stay |
| `friday_minutes` | `45` | Friday: black screen from the Dhuhr adhan for this many minutes (`0` = off) |
| `news` | empty | Ticker announcements separated by `\|` (one per line in the settings); empty = no ticker |
| `news_speed` | `60` | Ticker speed |
| `background` | Mihrab green | Image URL chosen by the mosque |
| `overlay` | `0.65` | Darkening over the image (0 – 0.95) so text stays readable |
| `scale` | `normal` | `large` for big halls |
| `lang`, `city`, `country`, `lat`, `lng`, `elev`, `tz` | settings | Same as the card |
| `demo` | — | `normal`, `adhan`, `iqama` or `blackout`: shows that state now, for testing |

```text
[mihrab_mosque_screen mosque="Al-Noor Mosque" iqama="20,15,15,10,15" blackout_minutes="15" friday_minutes="45" news="Tafsir lesson after Maghrib|Quran circle for children after Asr"]
```

For developers, the final configuration passes through a filter:

```php
add_filter( 'mihrab_prayer_screen_config', function ( $cfg ) {
	$cfg['iqama']['isha'] = 20;          // minutes
	$cfg['iqamaMessageSeconds'] = 90;    // how long "Iqama time" + elapsed counter stays (default 60)
	$cfg['wakeLock'] = false;            // let the device sleep
	return $cfg;
} );
```

Preview without WordPress: `preview/screen.html?demo=adhan` (add `mode=display`, `blackout=off`, `mosque=` to try the options; also `normal`, `iqama`, `blackout`, `lang=en`, `news=a|b`, `bg=<image url>`).

## Languages

Each display language is one small JSON file in `languages/` (under 1 KB). Only the language a card or screen uses is sent to the visitor, and the prayer engine is shared, so adding languages barely changes the package size. Dates and Hijri month names come from the browser.

To add a language, copy `languages/en.json` to `languages/<code>.json`, translate it (`dir` is `rtl` or `ltr`, `{p}` is the prayer name) and register it:

```php
add_filter( 'mihrab_prayer_languages', function ( $langs ) {
	$langs['id'] = 'Bahasa Indonesia';
	return $langs;
} );
```

## Contributing translations

The current translations were not written or reviewed by language experts or native speakers, so corrections are very welcome. To fix or add a language:

1. Edit `languages/<code>.json`, or copy `languages/en.json` to a new `<code>.json` and translate the values (`dir` is `rtl` or `ltr`, `{p}` is replaced by the prayer name).
2. For a new language, add it to `mihrab_prayer_languages()` in `mihrab-prayer-times.php`.
3. Open a pull request.

## Preview without WordPress

`preview/index.html` renders the same markup inside a page that imitates typical theme styles. Serve the plugin folder with any static server and open it:

```sh
python -m http.server 8000
# then open http://localhost:8000/preview/
```

## Attribution and licence

The plugin code is under **GPL-2.0-or-later** ([LICENSE](LICENSE)). The bundled engine, `assets/prayer-engine.js`,
is the unmodified [Mihrab Prayer](https://github.com/mihrabhub/mihrab-prayer) engine under **MPL-2.0**
([licenses/](licenses/)). The names “MihrabHub” and “Mihrab Prayer” and the logo are not licensed; see
[licenses/TRADEMARKS.md](licenses/TRADEMARKS.md). Details: [COPYING.md](COPYING.md).

The card and the screen show “Powered by Mihrab Prayer - mihrabhub.com”. The license does not require it, but we ask
you to keep it: it tells users where the times come from and keeps this waqf known.
