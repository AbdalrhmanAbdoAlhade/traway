// node extract.js <file> <outDir>
const fs = require('fs'), path = require('path');
const [, , file, out] = process.argv;
const line = fs.readFileSync(file, 'utf8').split('\n').find(l => l.startsWith('window.TW_SCREENS = '));
const o = JSON.parse(line.replace('window.TW_SCREENS = ', '').replace(/;\s*$/, ''));
fs.mkdirSync(out, { recursive: true });
for (const [n, v] of Object.entries(o)) {
  const t = v.tpl.replace(/<style[\s\S]*?<\/style>/g, ' ').replace(/<svg[\s\S]*?<\/svg>/g, ' ')
    .replace(/<[^>]+>/g, '\n').split('\n').map(s => s.trim()).filter(Boolean).join(' | ');
  fs.writeFileSync(path.join(out, n.replace('.dc.html', '') + '.txt'), t);
  fs.writeFileSync(path.join(out, n.replace('.dc.html', '') + '.js'), v.js || '');
}
