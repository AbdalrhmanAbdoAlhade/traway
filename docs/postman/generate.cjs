#!/usr/bin/env node
/* Generate the Postman collection, environment and the API reference from the
 * live route table. Run: php artisan route:list --json > storage/app/routes.json
 * then: node docs/postman/generate.cjs
 */
const fs = require('fs');
const path = require('path');
const { execSync } = require('child_process');

const root = path.resolve(__dirname, '../..');
const routeJson = execSync('php artisan route:list --json', { cwd: root, encoding: 'utf8', maxBuffer: 20 * 1024 * 1024 });
const routes = JSON.parse(routeJson)
  .filter((route) => route.uri.startsWith('api/'))
  .sort((a, b) => a.uri.localeCompare(b.uri) || a.method.localeCompare(b.method));

const actors = {
  Public: { token: null, description: 'No authentication. Catalogue, content and auth endpoints.' },
  Auth: { token: '{{customer_token}}', description: 'Registration, login, verification and account recovery.' },
  'Customer (Mobile)': { token: '{{customer_token}}', description: 'Signed-in customer application.' },
  Admin: { token: '{{platform_token}}', description: 'Traway platform staff. Every request needs the permission listed in its description.' },
  'Tour Companies (Owner/Staff)': { token: '{{partner_token}}', description: 'Company owner/staff workspace; the token must be bound to the organization.' },
  'Hotels (Owner/Staff)': { token: '{{partner_token}}', description: 'Hotel owner/staff workspace; the token must be bound to the organization.' },
  'Flight Provider (Blocked)': { token: '{{customer_token}}', description: 'Flight provider contract is not connected. Search returns the standard 503 envelope.' },
  Webhooks: { token: null, description: 'Provider callbacks. Signature verification is required; no bearer token.' },
};

const screens = [
  ['admin/notifications', 'D05 Admin notifications'],
  ['admin/finance', 'D16 Admin finance'],
  ['admin/offers', 'D18 Offers'],
  ['admin/featured-destinations', 'D18 Destinations'],
  ['admin/faqs', 'D18 FAQ'],
  ['admin/legal', 'D18 Legal pages'],
  ['admin/support', 'D23 Support inbox'],
  ['organizations/{organization}/roles', 'D25 / D32 Role editor'],
  ['organizations/{organization}/members', 'D32 Hotel staff'],
  ['hotel-reports/summary', 'D34 Hotel reports'],
  ['hotel-reports/export', 'D34 Hotel reports export'],
  ['hotel-reports/overview', 'D28 Hotel overview'],
  ['company/visa-requests', 'D23 Visa desk'],
  ['payments', 'Payment history'],
  ['search', 'Search screen'],
  ['locations', 'City picker'],
  ['offers', 'Offers'],
  ['featured-destinations', 'Destinations'],
  ['faq', 'Support / FAQ'],
  ['legal', 'Terms'],
  ['support', 'Support / Live chat'],
  ['notification-preferences', 'Notification settings'],
  ['favorites', 'Favorites'],
  ['visa-applications', 'Visa application'],
  ['flights', 'Flight search (blocked)'],
];

function actorFor(route) {
  const uri = route.uri;
  const middleware = Array.isArray(route.middleware) ? route.middleware.join(' ') : String(route.middleware || '');
  if (uri.includes('payments/webhook')) return 'Webhooks';
  if (uri.includes('/flights')) return 'Flight Provider (Blocked)';
  if (uri.includes('/admin/')) return 'Admin';
  if (uri.startsWith('api/v1/auth/')) return 'Auth';
  if (uri.includes('/company/')) return 'Tour Companies (Owner/Staff)';
  if (uri.includes('/organizations/') && uri.includes('/hotels')) return 'Hotels (Owner/Staff)';
  if (uri.includes('/organizations/')) {
    return middleware.includes('sanctum') ? 'Tour Companies (Owner/Staff)' : 'Public';
  }
  return middleware.includes('sanctum') ? 'Customer (Mobile)' : 'Public';
}

function moduleFor(route) {
  const parts = route.uri.replace(/^api\/v1\//, '').split('/').filter(Boolean);
  if (parts[0] === 'admin' || parts[0] === 'company') return parts[1] || parts[0];
  if (parts[0] === 'organizations') {
    const index = parts.findIndex((part) => ['roles', 'members', 'hotels', 'documents', 'invitations'].includes(part));
    return index >= 0 ? parts[index] : 'organizations';
  }
  if (parts[0] === 'auth') return parts[1] || 'auth';
  if (parts[0] === 'payments' && parts[1] === 'webhook') return 'webhooks';
  return parts[0] || 'general';
}

function screenFor(uri) {
  return screens.find(([needle]) => uri.includes(needle))?.[1] || 'API surface';
}

function queryFor(uri) {
  const common = {
    'api/v1/payments': [['status', 'string', 'pending|processing|captured|failed|refunded'], ['service', 'string', 'flight|hotel|tour|visa|esim'], ['from', 'date', 'YYYY-MM-DD'], ['to', 'date', 'YYYY-MM-DD'], ['per_page', 'integer', '1..100']],
    'api/v1/payments/summary': [['year', 'integer', 'defaults to the current year']],
    'api/v1/notifications': [['category', 'string', 'bookings|offers|payments'], ['type', 'string', 'exact notification type'], ['unread', 'boolean', 'only unread'], ['per_page', 'integer', '1..100']],
    'api/v1/offers': [['category', 'string', 'flight|hotel|tour|esim'], ['per_page', 'integer', '1..100']],
    'api/v1/featured-destinations': [['region', 'string', 'gulf|europe|asia|islands'], ['destination_of_month', 'boolean', 'featured destination'], ['has_visa', 'boolean', 'visa available'], ['has_esim', 'boolean', 'eSIM available'], ['per_page', 'integer', '1..100']],
    'api/v1/faq': [['category', 'string', 'support category'], ['q', 'string', 'search question/answer'], ['per_page', 'integer', '1..100']],
    'api/v1/locations': [['q', 'string', 'city/airport/IATA'], ['type', 'string', 'city|airport'], ['popular', 'boolean', 'popular first'], ['per_page', 'integer', '1..100']],
    'api/v1/search': [['q', 'string', 'required, 2..100'], ['types', 'array', 'tours,hotels,visa,esim,destinations'], ['limit', 'integer', '1..20']],
    'api/v1/search/history': [['type', 'string', 'destinations|hotels|tours|visa|esim'], ['query', 'string', 'search text'], ['filters', 'object', 'optional saved filters']],
    'api/v1/search/popular': [['type', 'string', 'destinations|hotels|tours|visa|esim'], ['limit', 'integer', '1..20']],
    'api/v1/admin/notifications': [['type', 'string', 'partner_application|document_expired|payout_ready|esim_sync|deletion_request|refund'], ['unread', 'boolean', 'only unread'], ['per_page', 'integer', '1..100']],
    'api/v1/admin/finance/summary': [['from', 'date', 'YYYY-MM-DD'], ['to', 'date', 'YYYY-MM-DD']],
    'api/v1/admin/support/tickets': [['status', 'string', 'open|pending|resolved|closed'], ['category', 'string', 'booking|payment|visa|esim|other'], ['q', 'string', 'reference or subject'], ['per_page', 'integer', '1..100']],
  };
  if (common[uri]) return common[uri];
  if (uri.endsWith('/hotel-reports/summary') || uri.endsWith('/hotel-reports/export')) {
    return [['period', 'string', '7d|month|year'], ['hotel_id', 'integer', 'optional hotel filter']];
  }
  return [];
}

function permissionFor(route) {
  const middleware = Array.isArray(route.middleware) ? route.middleware.join(' ') : String(route.middleware || '');
  const matches = [...middleware.matchAll(/(?:platform\.staff|EnsureAdminAccess|permission|can):([a-z0-9_.|,]+)/gi)].map((m) => m[1]);
  return matches.length ? matches.join(', ') : 'Authenticated role per folder';
}

function slug(value) {
  return value.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/(^-|-$)/g, '');
}

function rawUrl(uri) {
  return '{{base_url}}/' + uri.replace(/\{([^}]+)\}/g, '{{$1}}');
}

function postmanRequest(route, actor) {
  const method = route.method.split('|')[0];
  const params = [...route.uri.matchAll(/\{([^}]+)\}/g)].map((m) => m[1]);
  const description = [
    `Route: ${method} /${route.uri}`,
    `Actor: ${actor}`,
    `Permission/role: ${permissionFor(route)}`,
    `Screen: ${screenFor(route.uri)}`,
    '',
    'Success example: 200/201 with a `data` object or a paginator.',
    'Error example: `{ "code": "validation_error", "message": "...", "errors": {}, "request_id": "..." }`',
    '',
    params.length ? `Path parameters: ${params.map((p) => `{{${p}}}`).join(', ')}` : 'No path parameters.',
    'Send JSON in the body for POST/PATCH/PUT. Money is always integer USD cents.',
  ].join('\n');

  return {
    name: `${method} /${route.uri}`,
    request: {
      method,
      header: [{ key: 'Accept', value: 'application/json' }],
      ...(actor === 'Public' || actor === 'Webhooks'
        ? {}
        : { auth: { type: 'bearer', bearer: [{ key: 'token', value: actors[actor].token, type: 'string' }] } }),
      body: ['POST', 'PUT', 'PATCH'].includes(method)
        ? { mode: 'raw', raw: '{}', options: { raw: { language: 'json' } } }
        : undefined,
      url: {
        raw: rawUrl(route.uri),
        host: ['{{base_url}}'],
        path: route.uri.split('/').filter(Boolean),
      },
      description,
    },
    response: [],
  };
}

const groups = new Map();
for (const route of routes) {
  const actor = actorFor(route);
  const module = moduleFor(route);
  if (!groups.has(actor)) groups.set(actor, new Map());
  const modules = groups.get(actor);
  if (!modules.has(module)) modules.set(module, []);
  modules.get(module).push(postmanRequest(route, actor));
}

const collection = {
  info: {
    name: 'Traway API v1',
    description: 'Generated from the live route table. Every request has an actor, permission, screen and success/error note. Set base_url and the three tokens in the environment.',
    schema: 'https://schema.getpostman.com/json/collection/v2.1.0/collection.json',
  },
  variable: [
    { key: 'base_url', value: 'http://127.0.0.1:8000' },
    { key: 'customer_token', value: '' },
    { key: 'partner_token', value: '' },
    { key: 'platform_token', value: '' },
  ],
  item: [...groups.entries()].map(([actor, modules]) => ({
    name: actor,
    description: actors[actor].description,
    item: [...modules.entries()].map(([module, items]) => ({
      name: module.replace(/-/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase()),
      item: items,
    })),
  })),
};

fs.mkdirSync(path.join(root, 'docs/postman'), { recursive: true });
fs.writeFileSync(path.join(root, 'docs/postman/Traway.postman_collection.json'), JSON.stringify(collection, null, 2) + '\n');
fs.writeFileSync(path.join(root, 'docs/postman/Traway.postman_environment.json'), JSON.stringify({
  name: 'Traway local',
  values: [
    { key: 'base_url', value: 'http://127.0.0.1:8000', enabled: true },
    { key: 'customer_token', value: '', enabled: true },
    { key: 'partner_token', value: '', enabled: true },
    { key: 'platform_token', value: '', enabled: true },
  ],
  _postman_variable_scope: 'environment',
}, null, 2) + '\n');

for (const [actor, modules] of groups) {
  for (const [module, items] of modules) {
    const dir = path.join(root, 'docs/api', slug(actor));
    fs.mkdirSync(dir, { recursive: true });
    const lines = [
      `# ${actor} — ${module}`,
      '',
      `> Generated from the live route table (${items.length} endpoint${items.length === 1 ? '' : 's'}). Money is USD cents.`,
      `> Screen reference: ${screenFor(items[0].request.url.raw)}.`,
      '',
      '## Endpoints',
      '',
    ];
    for (const item of items) {
      const method = item.request.method;
      const route = item.request.description.split('\n')[0].replace('Route: ', '');
      const uri = route.replace(/^[A-Z]+ /, '');
      const pathParams = [...uri.matchAll(/\{([^}]+)\}/g)].map((m) => m[1]);
      lines.push(
        `### ${method} ${uri}`,
        '',
        `- **الغرض:** تنفيذ العملية الموصوفة في الشاشة \`${screenFor(uri)}\` ضمن نطاق الدور الحالي.`,
        `- **الدور/الصلاحية:** ${item.request.description.split('\n').find((line) => line.startsWith('Permission/role:'))?.replace('Permission/role: ', '') || 'حسب الدور'}.`,
        `- **الشاشة:** ${screenFor(uri)}.`,
        '',
        '| Parameter | In | Type | Required | Notes |',
        '|---|---|---|---|---|',
        ...(pathParams.length
          ? pathParams.map((name) => `| ${name} | path | integer/string | yes | معرف من الاستجابة السابقة. |`)
          : ['| — | — | — | — | لا توجد parameters في المسار. |']),
        ...queryFor(uri.replace(/^\/+/, '')).map(([name, type, notes]) => `| ${name} | query | ${type} | no | ${notes} |`),
        '| body | body | object | حسب العملية | نفس حقول النموذج في Postman. |',
        '',
        '**Request example**',
        '',
        '```http',
        `${method} {{base_url}}${uri.replace(/\{([^}]+)\}/g, '{{$1}}')}`,
        'Authorization: Bearer {{token}}',
        'Accept: application/json',
        '```',
        '',
        '**Success example**',
        '',
        '```json',
        '{ "data": {}, "meta": {} }',
        '```',
        '',
        '**Error example**',
        '',
        '```json',
        '{ "code": "validation_error", "message": "The given data was invalid.", "errors": {}, "request_id": "..." }',
        '```',
        '',
        '| HTTP | Code | Meaning |',
        '|---|---|---|',
        '| 401 | `unauthenticated` | التوكن غائب أو منتهي. |',
        '| 403 | `forbidden` | الدور لا يملك الصلاحية أو المؤسسة غير نشطة. |',
        '| 404 | `not_found` | المورد غير موجود أو يخص مستأجرًا آخر. |',
        '| 422 | `validation_error` / `business_rule` | حقول غير صحيحة أو قاعدة عمل مرفوضة. |',
        '| 503 | `provider_unavailable` | مزوّد خارجي غير متصل (طيران/دفع/eSIM/رسائل). |',
        '',
        '**Business rules:** tenant isolation إجباري؛ المبالغ USD cents؛ لا يتم إنشاء مورد عبر ID من مستأجر آخر؛ العمليات المالية لا تُنفّذ إلا بعد تحقق الحالة.',
        '',
        '**Frontend/Mobile notes:** اعرض `request_id` مع أي خطأ، وأعد جلب القائمة بعد أي mutation. استخدم `meta` للـ pagination.',
        '',
      );
    }
    fs.writeFileSync(path.join(dir, `${slug(module)}.md`), lines.join('\n'));
  }
}

console.log(`Generated ${routes.length} requests in ${groups.size} actor folders.`);
console.log(`Docs: ${[...groups.values()].reduce((n, m) => n + m.size, 0)} module files.`);
