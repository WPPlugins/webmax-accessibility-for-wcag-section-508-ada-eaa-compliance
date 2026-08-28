# Widget source (Guideline 4)

This directory is the human-readable TypeScript source for `../public/js/main.js`.

## Build

```bash
npm install
npm run build
cp dist/main.js ../public/js/main.js
```

Webpack uses `mode: production` and `devtool: false` (no `eval()`).

The WordPress plugin serves a patched copy of `main.js` that rewrites remote init and CSS URLs to same-origin plugin endpoints.

This WordPress build does not inject a “Powered by” credit or load remote `custom_script` URLs.
