# Widget build notes

`main.js` is a production Webpack build of the TypeScript in `../../widget-src/`
(`mode: production`, `devtool: false`, no `eval()`).

Rebuild:

```bash
cd ../../widget-src
npm install
npm run build
cp dist/main.js ../public/js/main.js
```

Third-party libraries bundled here are listed in `../../licenses.txt`.
The WordPress plugin rewrites remote init/CSS URLs to same-origin endpoints
when serving `?webmax_widget_script=1`.
