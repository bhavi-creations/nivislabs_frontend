// Conservative CSS minifier: strips comments and redundant whitespace only.
// Strings and url(...) contents are preserved verbatim.
const fs = require('fs');
const { gzipSync } = require('node:zlib');

function minify(css) {
  // 1. Tokenise: protect strings and url(), drop comments.
  const keep = [];
  let out = '';
  for (let i = 0; i < css.length; ) {
    const c = css[i];
    if (c === '/' && css[i + 1] === '*') {
      const end = css.indexOf('*/', i + 2);
      i = end === -1 ? css.length : end + 2;
      out += ' ';
      continue;
    }
    if (c === '"' || c === "'") {
      let j = i + 1;
      while (j < css.length && css[j] !== c) { if (css[j] === '\\') j++; j++; }
      keep.push(css.slice(i, j + 1));
      out += '\u0000' + (keep.length - 1) + '\u0000';
      i = j + 1;
      continue;
    }
    if (/^url\(/i.test(css.slice(i, i + 4))) {
      const end = css.indexOf(')', i);
      keep.push(css.slice(i, end + 1));
      out += '\u0000' + (keep.length - 1) + '\u0000';
      i = end + 1;
      continue;
    }
    out += c;
    i++;
  }
  // 2. Whitespace.
  out = out.replace(/\s+/g, ' ');
  out = out.replace(/ ?([{};,>~]) ?/g, '$1');   // never touches + - : (calc / selectors)
  out = out.replace(/;}/g, '}');
  out = out.replace(/: /g, ':').replace(/ !important/g, '!important');
  out = out.trim();
  // 3. Restore protected tokens.
  return out.replace(/\u0000(\d+)\u0000/g, (_, n) => keep[+n]);
}

for (const f of process.argv.slice(2)) {
  if (f === '--storefront') {
    const sources = [
      'assets/css/style.min.css',
      'assets/css/new_style.min.css',
      'assets/css/theme.min.css'
    ];
    const bundle = sources.map(file => fs.readFileSync(file, 'utf8').trim()).join('\n');
    const bundlePath = 'assets/css/storefront.min.css';
    fs.writeFileSync(bundlePath, bundle + '\n');
    for (const path of [bundlePath, 'assets/vendor/bootstrap-5.3.3.min.css']) {
      fs.writeFileSync(path + '.gz', gzipSync(fs.readFileSync(path), { level: 9 }));
    }
    console.log('assets/css/storefront.min.css', bundle.length);
    continue;
  }
  const src = fs.readFileSync(f, 'utf8');
  const min = minify(src);
  const dest = f.replace(/\.css$/, '.min.css');
  fs.writeFileSync(dest, min);
  console.log(dest, src.length, '->', min.length);
}
