# Licensing of this plugin

This repository contains two works under two licenses.

| Files | License |
|---|---|
| Everything not listed below: the PHP code, `assets/mihrab-prayer*.{js,css}`, `assets/mihrab-screen.{js,css}`, `languages/`, `includes/`, docs and tests | **GPL-2.0-or-later**, see [LICENSE](LICENSE) |
| `assets/prayer-engine.js` (the Mihrab Prayer engine, bundled unmodified) and its data files `assets/region-*.js` | **MPL-2.0**, see [licenses/MPL-2.0.txt](licenses/MPL-2.0.txt) and [licenses/ENGINE-NOTICE](licenses/ENGINE-NOTICE) |
| `assets/logo.svg`, the names “MihrabHub” and “Mihrab Prayer” | Not licensed; see [licenses/TRADEMARKS.md](licenses/TRADEMARKS.md) |

MPL-2.0 is compatible with the GPL (MPL-2.0 Section 3.3), so the plugin as a whole can be distributed under the GPL
while the engine file stays under the MPL.

A fork may replace `assets/logo.svg` with its own logo; the plugin's `logo` option already allows any image.
