=== Mihrab Prayer Times ===
Contributors: mihrabhub
Tags: prayer times, islam, salah, adhan, mosque
Requires at least: 5.8
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.2.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Fast, 100% offline Islamic prayer times widget and shortcode calibrated against official national calendars in 23 countries.

== Description ==

**Mihrab Prayer Times** displays accurate Islamic prayer times on any WordPress page, post, or sidebar — computed 100% locally in the visitor's browser with **zero external API calls**, **zero tracking**, and **zero API keys**.

* **Officially calibrated for 23 countries** (Saudi Arabia, Egypt, Turkey, Morocco, Indonesia, Malaysia, UAE, Jordan, Oman, Qatar, Kuwait, Bahrain, Tunisia, Algeria, Libya, Lebanon, Syria, Iraq, Palestine, Yemen, Kazakhstan, Kyrgyzstan, Singapore) + global astronomical solver everywhere else.
* **Shortcode & Widget**: Use `[mihrab_prayer_times]` anywhere, or override per-page with `city`, `country`, `lat`, `lng`, `tz`, `lang="ar|en|tr|fr|ur|id|ms|fa|bn|ru|de|es"`, `theme="light|dark|auto"` and `layout="auto|card|wide"` (auto adapts to the available width).
* **Light & Dark mode**: Automatically adapts to your visitors' system theme.

Learn more at [mihrabhub.com](https://mihrabhub.com/prayer/library).

== Installation ==

1. Upload the `mihrab-prayer-times` folder to `/wp-content/plugins/` or install via the WordPress Plugins screen.
2. Activate the plugin.
3. Configure your default city under **Settings -> Mihrab Prayer Times**.
4. Add `[mihrab_prayer_times]` to any page, post, or widget.

== Changelog ==

= 1.2.0 =
* Morocco: new rule following the Ministry's tables for every city, by the terrain height of the place.
* Malaysia: times follow the JAKIM zone of the place.
* The two countries' data is a separate file, loaded only for places there.

= 1.1.0 =
* Redesigned card in MihrabHub colours: next-prayer hero with live countdown, Hijri date, past/next states.
* Fixed theme styles leaking into the card (list bullets, margins, link colours).
* After Isha the card now shows tomorrow's Fajr time and countdown.
* Loading skeleton, error state and no-JS message; responsive layout with automatic layout that switches between a list and six tiles depending on the available width (`layout="auto|card|wide"`).
* Redesigned settings page with live preview and copyable shortcodes.
* 12 display languages: Arabic, English, Turkish, French, Urdu, Indonesian, Malay, Dari/Persian (Afghanistan), Bengali, Russian, German, Spanish (one small JSON file per language in `languages/`).
* New mosque screen: `[mihrab_mosque_screen]` and a standalone full-screen page (`?mihrab-screen=1`) with adhan and iqama times, iqama countdown, optional black screen during the prayer and on Friday, news ticker, custom background. Every option is configurable from the settings, shortcode attributes, URL parameters or the `mihrab_prayer_screen_config` filter.

= 1.0.0 =
* Initial release with 23-country official calibration, shortcode, widget, settings page, Arabic/English support, and automatic light/dark theme.
