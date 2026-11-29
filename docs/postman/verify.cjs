#!/usr/bin/env node
/* Verify that every API route has exactly one Postman request.
 * Usage: php artisan route:list --json > storage/app/routes.json
 *        node docs/postman/verify.cjs
 */
const fs = require('fs');
const path = require('path');
const { execSync } = require('child_process');

const root = path.resolve(__dirname, '../..');
const routeJson = execSync('php artisan route:list --json', { cwd: root, encoding: 'utf8', maxBuffer: 20 * 1024 * 1024 });
const routes = JSON.parse(routeJson)
  .filter((route) => route.uri.startsWith('api/'))
  .map((route) => ({ method: route.method.split('|')[0], uri: route.uri }));

const collection = JSON.parse(fs.readFileSync(path.join(root, 'docs/postman/Traway.postman_collection.json'), 'utf8'));
const requests = [];

for (const folder of collection.item) {
  for (const module of folder.item) {
    for (const item of module.item) {
      const raw = item.request.url.raw
        .replace('{{base_url}}/', '')
        .replace(/\{\{([^}]+)\}\}/g, '{$1}');
      requests.push({ method: item.request.method, uri: raw });
    }
  }
}

const key = (r) => `${r.method} ${r.uri}`;
const expected = new Set(routes.map(key));
const actual = new Set(requests.map(key));

const missing = routes.filter((route) => !actual.has(key(route)));
const extra = requests.filter((request) => !expected.has(key(request)));

console.log(`API routes: ${routes.length}`);
console.log(`Postman requests: ${requests.length}`);
console.log(`Missing: ${missing.length}`);
console.log(`Extra: ${extra.length}`);

for (const route of missing) console.log(`MISSING ${key(route)}`);
for (const request of extra) console.log(`EXTRA ${key(request)}`);

process.exit(missing.length === 0 && extra.length === 0 && routes.length === requests.length ? 0 : 1);
