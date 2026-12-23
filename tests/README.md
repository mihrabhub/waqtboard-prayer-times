# Tests

`engine-parity.cjs` runs the bundled engine (`assets/prayer-engine.js`) on the golden vectors of the
[mihrab-prayer](https://github.com/mihrabhub/mihrab-prayer) library and fails on any difference.

```sh
node tests/engine-parity.cjs                 # ../mihrab-prayer/data/golden.json, or tests/golden.json
node tests/engine-parity.cjs path/to/golden.json
```

The GitHub workflow `.github/workflows/engine-parity.yml` runs it on every push, on pull requests and
weekly against the library's latest `golden.json`. When the library changes its results, update
`assets/prayer-engine.js`, `assets/region-*.js` and `tests/golden.json` together.
