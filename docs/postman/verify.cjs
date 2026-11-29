#!/usr/bin/env node
/*
 * Verify both Postman collections against the live route table.
 *
 * Checks:
 *  1. Every API route is covered at least once (across both files).
 *  2. No request without a matching route (numeric ids are normalized to {param}).
 *  3. No POST/PUT/PATCH that HAS a FormRequest validation and an empty body `{}`.
 *  4. No request without assertions (test script).
 *  5. No request without the 10 description sections (Arabic).
 *  6. No request without a saved response (example).
 *
 * Usage:
 *   php artisan route:list --json > storage/app/routes.json
 *   node docs/postman/verify.cjs
 */

const fs = require('fs');
const path = require('path');
const { execSync } = require('child_process');

const root = path.resolve(__dirname, '../..');

// ---------- Load routes with action ----------
const fullRoutes = JSON.parse(
  execSync('php artisan route:list --json', {
    cwd: root,
    encoding: 'utf8',
    maxBuffer: 50 * 1024 * 1024,
  })
).filter((r) => r.uri.startsWith('api/'));

const routes = fullRoutes.map((r) => ({
  method: r.method.split('|')[0],
  uri: r.uri,
  action: r.action || '',
}));

// ---------- Build uri -> FormRequest map ----------
const requestMap = JSON.parse(
  fs.readFileSync(path.join(root, 'storage/app/request_map.json'), 'utf8')
);

function normalize(uri) {
  let u = uri.replace(/\{\{base_url\}\}\//, '');
  u = u.replace(/\{\{[^}]+\}\}/g, '{param}'); // {{coupon}} -> {param}
  u = u.replace(/\{[^}]+\}/g, '{param}');     // {organization} -> {param}
  u = u.replace(/\/(\d+)(\/|$)/g, '/{param}$1'); // /999999 -> /{param}
  return u.replace(/\/+/, '/');
}
function shortClass(fqcn) {
  return fqcn.split('\\').pop();
}
const uriToFormRequest = new Map();
for (const r of routes) {
  const m = r.action.match(/([^\\]+Controller)@(\w+)$/);
  const short = m ? `${m[1]}@${m[2]}` : null;
  const fr = short && requestMap[short] ? requestMap[short] : null;
  uriToFormRequest.set(`${r.method}|${normalize(r.uri)}`, fr);
}

// ---------- Load requests from both collections ----------
const files = [
  'docs/postman/Traway-Dashboard.postman_collection.json',
  'docs/postman/Traway-Mobile.postman_collection.json',
];

const allRequests = [];
const fileRequests = {};
for (const file of files) {
  const p = path.join(root, file);
  if (!fs.existsSync(p)) {
    console.error(`MISSING FILE: ${file}`);
    process.exit(1);
  }
  const collection = JSON.parse(fs.readFileSync(p, 'utf8'));
  const requests = [];
  walkCollection(collection.item, requests, file);
  fileRequests[file] = requests;
  allRequests.push(...requests);
}

const routeKey = (r) => r.method + ' ' + normalize(r.uri);
const expected = new Set(routes.map(routeKey));
const actual = new Set(allRequests.map((r) => routeKey(r)));
const covered = new Set(allRequests.filter((r) => expected.has(routeKey(r))).map((r) => routeKey(r)));
const missing = routes.filter((r) => !actual.has(routeKey(r)));
const extra = allRequests.filter((r) => !expected.has(routeKey(r)));

let errors = 0;

console.log(`API routes in route:list : ${routes.length}`);
console.log(`Total Postman requests   : ${allRequests.length}`);
console.log(`Unique routes covered    : ${covered.size}`);
console.log(`Missing routes           : ${missing.length}`);
console.log(`Extra requests (no route): ${extra.length}`);
for (const r of missing) console.log(`  MISSING ROUTE ${r.method} ${r.uri}`);
for (const r of extra) console.log(`  EXTRA REQUEST ${r.method} ${r.uri} (${r.file})`);

for (const file of files) {
  const reqs = fileRequests[file];
  const cov = new Set(reqs.filter((r) => expected.has(routeKey(r))).map((r) => routeKey(r)));
  console.log(`${file}: ${reqs.length} requests, ${cov.size} unique routes covered`);
}

const WRITABLE = new Set(['POST', 'PUT', 'PATCH']);

// 3. Empty body only when a FormRequest validation exists
let emptyBodyCount = 0;
for (const r of allRequests) {
  const req = r.request;
  if (!req) continue;
  if (WRITABLE.has(r.method)) {
    const fr = uriToFormRequest.get(`${r.method}|${normalize(r.uri)}`);
    if (!fr) continue; // no form request -> empty body allowed
    const body = req.body;
    const raw = body && body.mode === 'raw' ? body.raw : '';
    const isEmpty = !raw || raw.trim() === '' || raw.trim() === '{}';
    if (isEmpty) {
      console.log(`  EMPTY BODY (has validation) ${r.method} ${r.uri} (${r.file})`);
      emptyBodyCount++;
    }
  }
}

// 4. Assertions
let noAssert = 0;
for (const r of allRequests) {
  const events = r.event || [];
  const hasTest = events.some(
    (e) => e.listen === 'test' && e.script && e.script.exec && e.script.exec.length > 0
  );
  if (!hasTest) {
    console.log(`  NO ASSERTIONS ${r.method} ${r.uri} (${r.file})`);
    noAssert++;
  }
}

// 5. Ten description sections
const SECTIONS = [
  '### الغرض',
  '### الدور والصلاحية',
  '### الشاشة المقابلة',
  '### Headers',
  '### المعاملات (Path / Query)',
  '### الـ Body',
  '### الاستجابة الناجحة',
  '### الأخطاء',
  '### قواعد العمل',
  '### ملاحظات لفريق الفرونت/الموبايل',
];
let noDesc = 0;
for (const r of allRequests) {
  const desc = r.request.description || '';
  const missingSections = SECTIONS.filter((s) => !desc.includes(s));
  if (missingSections.length) {
    console.log(`  MISSING SECTIONS ${r.method} ${r.uri} (${r.file}): ${missingSections.join(', ')}`);
    noDesc++;
  }
}

// 6. Saved responses
let noResp = 0;
for (const r of allRequests) {
  const responses = r.response || [];
  if (!responses || responses.length === 0) {
    console.log(`  NO SAVED RESPONSE ${r.method} ${r.uri} (${r.file})`);
    noResp++;
  }
}

if (missing.length) errors++;
if (extra.length) errors++;
if (emptyBodyCount) errors++;
if (noAssert) errors++;
if (noDesc) errors++;
if (noResp) errors++;

console.log('\n---');
if (errors === 0) {
  console.log('VERIFY PASSED: كل المسارات مغطاة، ولا زائد، ولا جسم فاضي مع تحقق، ولا طلب بدون ادعاءات/توثيق/مثال.');
  process.exit(0);
} else {
  console.log(`VERIFY FAILED with ${errors} error category/categories.`);
  process.exit(1);
}

function walkCollection(items, out, file) {
  for (const item of items) {
    if (item.item) {
      walkCollection(item.item, out, file);
    } else {
      out.push({
        ...item,
        file,
        method: item.request ? item.request.method : '',
        uri: item.request ? item.request.url.raw : '',
      });
    }
  }
}
