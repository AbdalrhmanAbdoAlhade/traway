#!/usr/bin/env node
/*
 * Traway Postman Collection Builder (source of truth).
 *
 * Generates:
 *   docs/postman/Traway-Dashboard.postman_collection.json
 *   docs/postman/Traway-Mobile.postman_collection.json
 *   docs/postman/Traway.postman_environment.json
 *   docs/api/<dashboard|mobile>/<module>.md
 *   docs/postman/{AUTH-GUIDE,ERRORS,MONEY,I18N,STATUS-ENUMS,BLOCKED-FEATURES}.md
 *   docs/postman/README.md
 *
 * Reads:
 *   storage/app/routes.json         (php artisan route:list --json)
 *   storage/app/request_map.json    (controller@method -> FormRequest)
 *
 * Run:  node docs/postman/build.cjs
 */

const fs = require('fs');
const path = require('path');
const { execSync } = require('child_process');

const root = path.resolve(__dirname, '../..');
const postmanDir = path.join(root, 'docs/postman');
const apiDir = path.join(root, 'docs/api');

fs.mkdirSync(postmanDir, { recursive: true });
fs.mkdirSync(apiDir, { recursive: true });

/* ------------------------------------------------------------------ */
/* 1. Load routes + request map                                       */
/* ------------------------------------------------------------------ */

const routeJson = execSync('php artisan route:list --json', {
  cwd: root,
  encoding: 'utf8',
  maxBuffer: 50 * 1024 * 1024,
});
const allRoutes = JSON.parse(routeJson);
const routes = allRoutes
  .filter((r) => r.uri.startsWith('api/'))
  .map((r) => ({
    method: r.method.split('|')[0],
    uri: r.uri,
    action: r.action || '',
    middleware: Array.isArray(r.middleware) ? r.middleware : [],
  }));

const requestMap = JSON.parse(
  fs.readFileSync(path.join(root, 'storage/app/request_map.json'), 'utf8')
);

/* ------------------------------------------------------------------ */
/* 2. FormRequest validation rules (single source of truth for bodies) */
/* ------------------------------------------------------------------ */

const F = {
  req: (v) => ({ required: true, ...v }),
  opt: (v) => ({ required: false, ...v }),
  nul: (v) => ({ required: false, nullable: true, ...v }),
};

const RULES = {
  // ---------- Auth ----------
  'Auth\\LoginRequest': {
    email: F.req({ type: 'string', format: 'email', example: 'customer1@traway.test' }),
    password: F.req({ type: 'string', example: 'Password12345' }),
    device_name: F.opt({ type: 'string', max: 255, example: 'Postman Desktop' }),
  },
  'Auth\\RegisterRequest': {
    name: F.req({ type: 'string', max: 255, example: 'Postman Customer' }),
    email: F.req({ type: 'string', format: 'email', max: 255, unique: 'users,email', example: 'postman.customer@traway.test' }),
    phone: F.nul({ type: 'string', max: 20, unique: 'users,phone', example: '+962790000999' }),
    password: F.req({ type: 'string', min: 8, example: 'Password12345' }),
    password_confirmation: F.req({ type: 'string', example: 'Password12345' }),
  },
  'Auth\\ForgotPasswordRequest': {
    email: F.req({ type: 'string', format: 'email', max: 255, example: 'customer1@traway.test' }),
  },
  'Auth\\ResetPasswordRequest': {
    token: F.req({ type: 'string', example: 'reset-token-123' }),
    email: F.req({ type: 'string', format: 'email', max: 255, example: 'customer1@traway.test' }),
    password: F.req({ type: 'string', min: 12, example: 'NewPassword12345' }),
    password_confirmation: F.req({ type: 'string', example: 'NewPassword12345' }),
  },
  'Auth\\VerifyEmailRequest': {
    code: F.req({ type: 'string', size: 6, example: '123456' }),
  },
  'Auth\\VerifyPhoneRequest': {
    code: F.req({ type: 'string', size: 6, example: '654321' }),
  },
  'Auth\\SwitchOrganizationRequest': {
    organization_id: F.req({ type: 'integer', example: '{{company_organization_id}}' }),
  },
  'OrganizationApplication\\StoreOrganizationApplicationRequest': {
    type: F.req({ type: 'string', enum: ['agency', 'hotel', 'airline', 'corporate', 'other'], example: 'agency' }),
    business_name: F.req({ type: 'string', max: 255, example: 'Postman Demo Agency' }),
    country_code: F.nul({ type: 'string', size: 2, example: 'JO' }),
    city: F.nul({ type: 'string', max: 100, example: 'Amman' }),
    responsible_name: F.req({ type: 'string', max: 255, example: 'Postman Responsible' }),
    phone: F.req({ type: 'string', max: 32, example: '+962790000888' }),
    email: F.req({ type: 'string', format: 'email', max: 255, example: 'postman.agency@traway.test' }),
    terms_accepted: F.req({ type: 'boolean', example: true }),
  },

  // ---------- Booking ----------
  'Booking\\CancelBookingRequest': {
    reason: F.req({ type: 'string', min: 3, max: 500, example: 'تغيير في خطط السفر' }),
    request_refund: F.opt({ type: 'boolean', example: true }),
  },
  'Booking\\RequestRefundRequest': {
    payment_id: F.req({ type: 'integer', exists: 'payments,id', example: '{{payment_id}}' }),
    amount_cents: F.req({ type: 'integer', min: 1, example: 5000 }),
    reason: F.req({ type: 'string', min: 3, max: 1000, example: 'طلب استرداد بسبب الإلغاء' }),
  },
  'Booking\\CreateCheckoutRequest': {
    service: F.req({ type: 'string', enum: ['flight', 'hotel', 'tour', 'visa', 'esim'], example: 'hotel' }),
    selection: F.req({ type: 'array', example: { hotel_id: '{{hotel_id}}', room_type_id: '{{room_type_id}}', check_in: '2027-01-10', check_out: '2027-01-12', rooms: 1, adults: 2 } }),
    coupon_code: F.nul({ type: 'string', max: 50, example: null }),
    idempotency_key: F.nul({ type: 'string', max: 100, example: 'idem-' + Date.now() }),
  },
  'Booking\\StoreReviewRequest': {
    reviewable_type: F.req({ type: 'string', enum: ['tour', 'hotel'], example: 'hotel' }),
    reviewable_id: F.req({ type: 'integer', min: 1, example: '{{hotel_id}}' }),
    booking_id: F.req({ type: 'integer', exists: 'bookings,id', example: '{{booking_id}}' }),
    rating: F.req({ type: 'integer', min: 1, max: 5, example: 5 }),
    title: F.nul({ type: 'string', max: 150, example: 'إقامة ممتازة' }),
    comment: F.nul({ type: 'string', max: 3000, example: 'الفندق نظيف والخدمة رائعة.' }),
  },

  // ---------- Hotel ----------
  'Hotel\\SaveHotelRequest': {
    name: F.req({ type: 'object', example: { en: 'Postman Demo Hotel', ar: 'فندق تجريبي Postman' } }),
    description: F.nul({ type: 'object', example: { en: 'A demo hotel.', ar: 'فندق تجريبي.' } }),
    amenities: F.nul({ type: 'array', max: 60, example: ['wifi', 'pool'] }),
    cancellation_policy: F.nul({ type: 'object', example: { ar: 'إلغاء مجاني قبل 24 ساعة', en: 'Free cancellation before 24h' } }),
    country_code: F.nul({ type: 'string', size: 2, example: 'JO' }),
    city: F.req({ type: 'string', max: 100, example: 'Amman' }),
    address: F.nul({ type: 'string', max: 255, example: 'Al Rabieh Street 12' }),
    reception_phone: F.nul({ type: 'string', max: 30, regex: /^\+?[0-9\s\-]{6,30}$/, example: '+962790000000' }),
    contact_email: F.nul({ type: 'string', format: 'email', max: 255, example: 'hotel@demo.test' }),
    latitude: F.nul({ type: 'number', between: [-90, 90], example: 31.95 }),
    longitude: F.nul({ type: 'number', between: [-180, 180], example: 35.9 }),
    star_rating: F.nul({ type: 'integer', between: [1, 5], example: 4 }),
    check_in_time: F.nul({ type: 'string', format: 'H:i', example: '14:00' }),
    check_out_time: F.nul({ type: 'string', format: 'H:i', example: '12:00' }),
    cover_image: F.nul({ type: 'string', max: 255, example: 'https://cdn.traway.test/hotel.jpg' }),
    gallery: F.nul({ type: 'array', max: 20, example: ['https://cdn.traway.test/g1.jpg'] }),
  },
  'Hotel\\SaveRoomTypeRequest': {
    name: F.req({ type: 'object', example: { en: 'Deluxe Double', ar: 'مزدوج ديلوكس' } }),
    description: F.nul({ type: 'object', example: { en: 'Spacious room.', ar: 'غرفة فسيحة.' } }),
    max_adults: F.req({ type: 'integer', between: [1, 10], example: 2 }),
    max_children: F.opt({ type: 'integer', between: [0, 10], example: 1 }),
    max_occupancy: F.req({ type: 'integer', between: [1, 20], example: 3 }),
    total_units: F.req({ type: 'integer', between: [1, 1000], example: 10 }),
    base_price_cents: F.req({ type: 'integer', between: [100, 100000000], example: 12000 }),
    amenities: F.nul({ type: 'array', max: 60, example: ['wifi'] }),
    cancellation_policy: F.opt({ type: 'string', enum: ['free_until_deadline', 'non_refundable'], example: 'free_until_deadline' }),
    free_cancellation_hours_before: F.nul({ type: 'integer', between: [1, 720], example: 24 }),
    allows_pay_at_hotel: F.opt({ type: 'boolean', example: true }),
    is_active: F.opt({ type: 'boolean', example: true }),
  },
  'Hotel\\BulkRateRequest': {
    from: F.req({ type: 'string', format: 'Y-m-d', after_or_equal: 'today', example: '2027-02-01' }),
    to: F.req({ type: 'string', format: 'Y-m-d', after_or_equal: 'from', example: '2027-02-05' }),
    weekdays: F.opt({ type: 'array', max: 7, example: [1, 2, 3, 4, 5] }),
    price_cents: F.opt({ type: 'integer', between: [100, 100000000], prohibits: 'price_adjust_cents', example: 11000 }),
    price_adjust_cents: F.opt({ type: 'integer', between: [-10000000, 10000000], prohibits: 'price_cents', example: -500 }),
    available_units: F.opt({ type: 'integer', between: [0, 1000], example: 5 }),
    is_stop_sell: F.opt({ type: 'boolean', example: false }),
  },

  // ---------- Organization ----------
  'Organization\\StoreOrganizationRequest': {
    name: F.req({ type: 'string', max: 255, example: 'Postman Partner Org' }),
    type: F.req({ type: 'string', enum: ['agency', 'hotel', 'airline', 'corporate', 'other'], example: 'agency' }),
    description: F.nul({ type: 'string', max: 2000, example: 'Organization created via Postman.' }),
    logo: F.nul({ type: 'file', max: 2048, example: null }),
    settings: F.nul({ type: 'object', example: {} }),
  },
  'Organization\\TransferOwnershipRequest': {
    new_owner_id: F.req({ type: 'integer', exists: 'users,id', example: '{{user_id}}' }),
  },
  'Organization\\UpdateOrganizationRequest': {
    name: F.opt({ type: 'string', max: 255, example: 'Updated Org' }),
    description: F.nul({ type: 'string', max: 2000, example: 'Updated description.' }),
    logo: F.nul({ type: 'file', max: 2048, example: null }),
    settings: F.nul({ type: 'object', example: {} }),
  },
  'Organization\\StoreRoleRequest': {
    name: F.req({ type: 'string', max: 100, example: 'desk_clerk' }),
    description: F.nul({ type: 'string', max: 500, example: 'Desk clerk role' }),
    permissions: F.req({ type: 'array', min: 1, example: ['bookings.view', 'bookings.cancel'] }),
  },
  'Organization\\UpdateRoleRequest': {
    name: F.opt({ type: 'string', max: 100, example: 'desk_clerk_v2' }),
    description: F.nul({ type: 'string', max: 500, example: 'Updated desk clerk' }),
    permissions: F.opt({ type: 'array', min: 1, example: ['bookings.view'] }),
  },

  // ---------- Membership ----------
  'Membership\\InviteMemberRequest': {
    email: F.req({ type: 'string', format: 'email', max: 255, example: 'new.employee@demo.test' }),
    role_id: F.nul({ type: 'integer', exists: 'roles,id', example: '{{role_id}}' }),
    job_title: F.nul({ type: 'string', max: 120, example: 'Receptionist' }),
    services: F.opt({ type: 'array', example: ['hotel'] }),
    hotel_ids: F.opt({ type: 'array', example: ['{{hotel_id}}'] }),
  },
  'Membership\\UpdateMemberRequest': {
    job_title: F.opt({ type: 'string', nullable: true, max: 100, example: 'Senior Receptionist' }),
    shift: F.opt({ type: 'string', nullable: true, max: 100, example: 'morning' }),
  },
  'Membership\\UpdateMemberRoleRequest': {
    role_id: F.req({ type: 'integer', exists: 'roles,id', example: '{{role_id}}' }),
  },
  'Membership\\UpdateMemberScopesRequest': {
    services: F.opt({ type: 'array', example: ['hotel'] }),
    hotel_ids: F.opt({ type: 'array', example: ['{{hotel_id}}'] }),
  },
  'Membership\\GrantPermissionRequest': {
    permission: F.req({ type: 'string', max: 150, exists: 'permissions,name', example: 'bookings.view' }),
  },

  // ---------- Organization Application ----------
  'OrganizationApplication\\ReviewApplicationRequest': {
    rejection_reason: F.nul({ type: 'string', max: 1000, example: 'المستندات غير مكتملة' }),
  },

  // ---------- Profile ----------
  'Profile\\UpdatePasswordRequest': {
    current_password: F.req({ type: 'string', example: 'Password12345' }),
    password: F.req({ type: 'string', min: 8, example: 'NewPassword12345' }),
    password_confirmation: F.req({ type: 'string', example: 'NewPassword12345' }),
  },
  'Profile\\UpdateProfileRequest': {
    name: F.opt({ type: 'string', max: 255, example: 'Updated Name' }),
    email: F.opt({ type: 'string', format: 'email', max: 255, unique: 'users,email', ignore: 'current', example: 'updated@demo.test' }),
    phone: F.opt({ type: 'string', nullable: true, max: 20, unique: 'users,phone', ignore: 'current', example: '+962790000777' }),
    avatar: F.nul({ type: 'file', max: 2048, example: null }),
    locale: F.opt({ type: 'string', max: 10, example: 'ar' }),
  },

  // ---------- Role Template ----------
  'RoleTemplate\\StoreRoleTemplateRequest': {
    name: F.req({ type: 'string', max: 100, example: 'viewer' }),
    description: F.nul({ type: 'string', max: 1000, example: 'Read-only template' }),
    permissions: F.req({ type: 'array', min: 1, example: ['platform.overview.view'] }),
  },
  'RoleTemplate\\UpdateRoleTemplateRequest': {
    name: F.opt({ type: 'string', max: 100, example: 'viewer_v2' }),
    description: F.nul({ type: 'string', max: 1000, example: 'Updated viewer' }),
    permissions: F.opt({ type: 'array', min: 1, example: ['platform.overview.view'] }),
  },

  // ---------- Admin ----------
  'Admin\\StorePartnerRequest': {
    type: F.req({ type: 'string', enum: ['agency', 'hotel', 'airline', 'corporate', 'other'], example: 'agency' }),
    business_name: F.req({ type: 'string', max: 255, example: 'Admin Demo Agency' }),
    legal_name: F.nul({ type: 'string', max: 255, example: 'Admin Demo Agency LLC' }),
    owner_name: F.req({ type: 'string', max: 255, example: 'Admin Owner' }),
    email: F.req({ type: 'string', format: 'email', max: 255, example: 'admin.agency@traway.test' }),
    phone: F.nul({ type: 'string', max: 30, example: '+962790000666' }),
    country_code: F.nul({ type: 'string', size: 2, example: 'JO' }),
    city: F.nul({ type: 'string', max: 100, example: 'Amman' }),
    commission_rate_bp: F.nul({ type: 'integer', min: 0, max: 10000, example: 1500 }),
    services: F.opt({ type: 'array', max: 3, example: ['tours', 'visa_processing'] }),
    visa_country_ids: F.opt({ type: 'array', max: 250, example: [] }),
  },
  'Admin\\StoreRoleRequest': {
    name: F.req({ type: 'string', max: 100, regex: /^[a-z0-9_]+$/, example: 'platform_auditor' }),
    description: F.nul({ type: 'string', max: 255, example: 'Platform auditor role' }),
    permissions: F.opt({ type: 'array', example: ['platform.overview.view'] }),
  },
  'Admin\\UpdateRoleRequest': {
    name: F.opt({ type: 'string', max: 100, regex: /^[a-z0-9_]+$/, example: 'platform_auditor_v2' }),
    description: F.opt({ type: 'nullable', type: 'string', max: 255, example: 'Updated auditor' }),
    permissions: F.opt({ type: 'array', example: ['platform.overview.view'] }),
  },
  'Admin\\StoreUserRequest': {
    name: F.req({ type: 'string', max: 150, example: 'Platform User' }),
    email: F.req({ type: 'string', format: 'email', max: 255, unique: 'users,email', example: 'platform.user@traway.test' }),
    phone: F.nul({ type: 'string', max: 20, unique: 'users,phone', example: '+962790000555' }),
    password: F.req({ type: 'string', min: 12, confirmed: true, example: 'LongPassword12345' }),
    password_confirmation: F.req({ type: 'string', example: 'LongPassword12345' }),
    role: F.req({ type: 'string', max: 100, exists: 'roles,name', example: 'platform_admin' }),
  },
  'Admin\\UpdateUserRequest': {
    name: F.opt({ type: 'string', max: 150, example: 'Updated User' }),
    phone: F.opt({ type: 'string', nullable: true, max: 20, example: '+962790000444' }),
    status: F.opt({ type: 'string', enum: ['active', 'suspended', 'banned'], example: 'active' }),
  },
  'Admin\\AssignRolePermissionsRequest': {
    permissions: F.req({ type: 'array', example: ['platform.bookings.view'] }),
  },
};

/* ------------------------------------------------------------------ */
/* 3. Helpers                                                         */
/* ------------------------------------------------------------------ */

function shortClass(fqcn) {
  return fqcn.split('\\').pop();
}

function actionKey(action) {
  const m = action.match(/([^\\]+Controller)@(\w+)$/);
  return m ? `${m[1]}@${m[2]}` : null;
}

function formRequestFor(route) {
  const key = actionKey(route.action);
  return key ? requestMap[key] : null;
}

function middlewareString(route) {
  return route.middleware.join(' ');
}

function slug(value) {
  return value
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/(^-|-$)/g, '');
}

/* ------------------------------------------------------------------ */
/* 4. Actor tokens                                                    */
/* ------------------------------------------------------------------ */

const ACTOR_TOKEN = {
  platform: '{{platform_token}}',
  company_owner: '{{company_token}}',
  company_employee: '{{employee_token}}',
  hotel_owner: '{{hotel_token}}',
  hotel_employee: '{{reception_token}}',
  outsider: '{{outsider_token}}',
  customer: '{{customer_token}}',
  customer2: '{{customer2_token}}',
  public: null,
};

const ACTOR_LABEL = {
  platform: 'مدير منصة (أدمن)',
  company_owner: 'مالك شركة سياحة',
  company_employee: 'موظف شركة (دور مخصص)',
  hotel_owner: 'مالك فندق',
  hotel_employee: 'موظف فندق',
  outsider: 'مستخدم خارجي (للرفض)',
  customer: 'عميل تطبيق محمول',
  customer2: 'عميل خارجي (للرفض)',
  public: 'عام (بدون تسجيل دخول)',
};

/* ------------------------------------------------------------------ */
/* 5. Route classification                                            */
/* ------------------------------------------------------------------ */

function classifyRoute(route) {
  const { uri, method, middleware } = route;
  const mw = middlewareString(route);
  const isPlatformStaff = mw.includes('EnsureAdminAccess');
  const isTenant = mw.includes('EnsureOrganizationContext');
  const isAuth = mw.includes('Authenticate:sanctum');
  const isPublic = !isAuth && !isPlatformStaff && !isTenant;
  const isBlocked = uri.includes('/flights');
  const isWebhook = uri.includes('payments/webhook');

  if (isWebhook) {
    return { collection: 'dashboard', rootFolder: 'Webhooks', subFolder: 'Webhooks', actor: 'public', moduleKey: 'webhooks', blocked: false, public: true };
  }
  if (isBlocked || uri.includes('/flights')) {
    return { collection: 'dashboard', rootFolder: 'مزوّد الطيران (محظور)', subFolder: 'مزوّد الطيران (محظور)', actor: 'customer', moduleKey: 'flights-blocked', blocked: true, public: false };
  }

  // Dashboard: login / landing
  if (uri.startsWith('api/v1/auth/') || uri === 'api/v1/auth/login' || uri === 'api/v1/auth/register') {
    return { collection: 'dashboard', rootFolder: '٠٠ تسجيل الدخول', subFolder: authDashboardSub(uri), actor: 'public', moduleKey: 'auth-login', blocked: false, public: uri.includes('login') || uri.includes('register') ? true : false };
  }
  if (uri.includes('organization-applications')) {
    return { collection: 'dashboard', rootFolder: 'الانضمام (الهبوط)', subFolder: 'الانضمام (الهبوط)', actor: 'public', moduleKey: 'org-application', blocked: false, public: true };
  }

  // Dashboard: admin
  if (uri.startsWith('api/v1/admin/')) {
    return { collection: 'dashboard', rootFolder: 'لوحة الإدارة', subFolder: adminModule(uri), actor: 'platform', moduleKey: adminKey(uri), blocked: false, public: false };
  }
  // Dashboard: company
  if (uri.startsWith('api/v1/company/')) {
    return { collection: 'dashboard', rootFolder: 'لوحة شركة السياحة', subFolder: companyModule(uri), actor: 'company_owner', moduleKey: companyKey(uri), blocked: false, public: false };
  }
  // Dashboard: hotel (organizations/{org}/hotels + related)
  if (uri.startsWith('api/v1/organizations/')) {
    if (/\/hotels\//.test(uri) || uri.endsWith('/hotels') || uri.includes('/room-types') || uri.includes('/hotel-bookings') || uri.includes('/hotel-reports') || uri.includes('/publish') || uri.includes('/unpublish') || uri.includes('/readiness')) {
      return { collection: 'dashboard', rootFolder: 'لوحة الفندق', subFolder: hotelModule(uri), actor: 'hotel_owner', moduleKey: hotelKey(uri), blocked: false, public: false };
    }
    // tenant shared: members, roles, invitations, notifications, documents, settlements, payouts
    return { collection: 'dashboard', rootFolder: 'لوحة شركة السياحة', subFolder: tenantModule(uri), actor: 'company_owner', moduleKey: tenantKey(uri), blocked: false, public: false };
  }
  // Dashboard employee: reuse company/team and hotel/members (same routes, documented under employee)
  // (employee routes are the same URIs; we document them under the relevant panels)

  // Mobile: everything else authenticated
  return { collection: 'mobile', rootFolder: mobileRoot(uri), subFolder: mobileSub(uri), actor: 'customer', moduleKey: mobileKey(uri), blocked: false, public: false };
}

function authDashboardSub(uri) {
  if (uri.includes('login')) return 'أدمن وموظفو المنصة';
  if (uri.includes('register')) return 'عملاء جدد';
  if (uri.includes('logout')) return 'إنهاء الجلسة';
  if (uri.includes('switch-organization')) return 'تبديل المؤسسة';
  if (uri.includes('me')) return 'الملف الشخصي';
  if (uri.includes('phone') || uri.includes('email')) return 'التحقق (بريد/جوال)';
  if (uri.includes('password')) return 'إعادة تعيين كلمة المرور';
  if (uri.includes('social')) return 'التواصل الاجتماعي';
  if (uri.includes('invitations')) return 'قبول/رفض الدعوات';
  return 'التسجيل والدخول';
}

function adminModule(uri) {
  if (uri.includes('/overview')) return 'نظرة عامة';
  if (uri.includes('/partners')) return 'الشركاء';
  if (uri.includes('/tours')) return 'الرحلات';
  if (uri.includes('/bookings')) return 'الحجوزات';
  if (uri.includes('/customers') || uri.includes('/users')) return 'العملاء';
  if (uri.includes('/visa-applications')) return 'التأشيرات';
  if (uri.includes('/visa-offerings')) return 'عروض التأشيرات';
  if (uri.includes('/esim-orders')) return 'eSIM - الطلبات';
  if (uri.includes('/esim-packages')) return 'eSIM - الباقات';
  if (uri.includes('/coupons')) return 'الكوبونات';
  if (uri.includes('/offers')) return 'العروض';
  if (uri.includes('/featured-destinations')) return 'الوجهات';
  if (uri.includes('/faqs')) return 'الأسئلة الشائعة';
  if (uri.includes('/legal')) return 'الوثائق القانونية';
  if (uri.includes('/reviews')) return 'التقييمات';
  if (uri.includes('/deletion-requests')) return 'حذف الحسابات';
  if (uri.includes('/support/tickets')) return 'الدعم';
  if (uri.includes('/notifications')) return 'الإشعارات';
  if (uri.includes('/payments') || uri.includes('/payouts') || uri.includes('/refunds') || uri.includes('/settlements') || uri.includes('/finance') || uri.includes('/tax-report')) return 'المالية';
  if (uri.includes('/roles') || uri.includes('/permissions')) return 'الأدوار والصلاحيات';
  if (uri.includes('/organizations') && uri.includes('/documents')) return 'مستندات الشركاء';
  return 'عام';
}
function adminKey(uri) {
  if (uri.includes('/overview')) return 'admin-overview';
  if (uri.includes('/partners')) return 'admin-partners';
  if (uri.includes('/tours')) return 'admin-tours';
  if (uri.includes('/bookings')) return 'admin-bookings';
  if (uri.includes('/customers') || uri.includes('/users')) return 'admin-users';
  if (uri.includes('/visa-applications')) return 'admin-visas';
  if (uri.includes('/visa-offerings')) return 'admin-visa-offerings';
  if (uri.includes('/esim-orders')) return 'admin-esim-orders';
  if (uri.includes('/esim-packages')) return 'admin-esim-packages';
  if (uri.includes('/coupons')) return 'admin-coupons';
  if (uri.includes('/offers')) return 'admin-offers';
  if (uri.includes('/featured-destinations')) return 'admin-destinations';
  if (uri.includes('/faqs')) return 'admin-faqs';
  if (uri.includes('/legal')) return 'admin-legal';
  if (uri.includes('/reviews')) return 'admin-reviews';
  if (uri.includes('/deletion-requests')) return 'admin-deletion';
  if (uri.includes('/support/tickets')) return 'admin-support';
  if (uri.includes('/notifications')) return 'admin-notifications';
  if (uri.includes('/payments') || uri.includes('/payouts') || uri.includes('/refunds') || uri.includes('/settlements') || uri.includes('/finance') || uri.includes('/tax-report')) return 'admin-finance';
  if (uri.includes('/roles') || uri.includes('/permissions')) return 'admin-roles';
  if (uri.includes('/organizations') && uri.includes('/documents')) return 'admin-org-documents';
  return 'admin-general';
}
function companyModule(uri) {
  if (uri.includes('/dashboard')) return 'لوحة الشركة';
  if (uri.includes('/bookings')) return 'الحجوزات';
  if (uri.includes('/visa-requests')) return 'التأشيرات';
  if (uri.includes('/tours')) return 'الرحلات';
  if (uri.includes('/team')) return 'الفريق';
  if (uri.includes('/settings')) return 'الإعدادات';
  return 'عام';
}
function companyKey(uri) {
  if (uri.includes('/dashboard')) return 'company-dashboard';
  if (uri.includes('/bookings')) return 'company-bookings';
  if (uri.includes('/visa-requests')) return 'company-visas';
  if (uri.includes('/tours')) return 'company-tours';
  if (uri.includes('/team')) return 'company-team';
  if (uri.includes('/settings')) return 'company-settings';
  return 'company-general';
}
function hotelModule(uri) {
  if (uri.includes('/room-types')) return 'الغرف';
  if (uri.includes('/calendar')) return 'الأسعار والإتاحة';
  if (uri.includes('/hotel-bookings')) return 'الحجوزات';
  if (uri.includes('/members')) return 'الموظفون ونوبات العمل';
  if (uri.includes('/hotel-reports')) return 'التقارير';
  if (uri.includes('/settlements') || uri.includes('/payouts')) return 'المستحقات';
  if (uri.includes('/notifications')) return 'الإشعارات';
  if (uri.includes('/publish') || uri.includes('/unpublish') || uri.includes('/readiness')) return 'الملف والنشر';
  return 'الملف والإعدادات';
}
function hotelKey(uri) {
  if (uri.includes('/room-types')) return 'hotel-room-types';
  if (uri.includes('/calendar')) return 'hotel-rates';
  if (uri.includes('/hotel-bookings')) return 'hotel-bookings';
  if (uri.includes('/members')) return 'hotel-members';
  if (uri.includes('/hotel-reports')) return 'hotel-reports';
  if (uri.includes('/settlements') || uri.includes('/payouts')) return 'hotel-settlements';
  if (uri.includes('/notifications')) return 'hotel-notifications';
  if (uri.includes('/publish') || uri.includes('/unpublish') || uri.includes('/readiness')) return 'hotel-status';
  return 'hotel-general';
}
function tenantModule(uri) {
  if (uri.includes('/members')) return 'الفريق والأعضاء';
  if (uri.includes('/roles')) return 'الأدوار المخصصة';
  if (uri.includes('/invitations')) return 'الدعوات';
  if (uri.includes('/notifications')) return 'الإشعارات';
  if (uri.includes('/documents')) return 'المستندات';
  if (uri.includes('/settlements')) return 'التقارير والمستحقات';
  if (uri.includes('/payouts')) return 'المدفوعات';
  return 'الإعدادات';
}
function tenantKey(uri) {
  if (uri.includes('/members')) return 'tenant-members';
  if (uri.includes('/roles')) return 'tenant-roles';
  if (uri.includes('/invitations')) return 'tenant-invitations';
  if (uri.includes('/notifications')) return 'tenant-notifications';
  if (uri.includes('/documents')) return 'tenant-documents';
  if (uri.includes('/settlements')) return 'tenant-settlements';
  if (uri.includes('/payouts')) return 'tenant-payouts';
  return 'tenant-general';
}

function mobileRoot(uri) {
  if (uri.startsWith('api/v1/auth/')) return '٠٠ تسجيل الدخول';
  if (uri.startsWith('api/v1/bookings') || uri.startsWith('api/v1/checkout-sessions') || uri.startsWith('api/v1/payments') || uri.startsWith('api/v1/payment-methods')) return 'الحجوزات والدفع';
  if (uri.startsWith('api/v1/travelers') || uri.startsWith('api/v1/documents') || uri.startsWith('api/v1/devices') || uri.startsWith('api/v1/profile') || uri.includes('my-reviews')) return 'الحساب والمسافرون';
  if (uri.startsWith('api/v1/favorites')) return 'المفضلة';
  if (uri.startsWith('api/v1/search') || uri.includes('navigation') || uri.includes('locations')) return 'الرئيسية والبحث';
  if (uri.startsWith('api/v1/tours')) return 'الرحلات';
  if (uri.startsWith('api/v1/hotels')) return 'الفنادق';
  if (uri.startsWith('api/v1/visa-applications')) return 'التأشيرات';
  if (uri.startsWith('api/v1/esim/') || uri.startsWith('api/v1/esim-packages')) return 'eSIM';
  if (uri.startsWith('api/v1/notifications') || uri.startsWith('api/v1/notification-preferences')) return 'الإشعارات';
  if (uri.startsWith('api/v1/support/tickets') || uri.startsWith('api/v1/reviews') || uri.includes('faq') || uri.includes('legal') || uri.includes('offers') || uri.includes('featured-destinations')) return 'الدعم والمحتوى';
  if (uri.includes('organization-applications')) return 'الانضمام (الهبوط)';
  if (uri.includes('invitations')) return 'المصادقة';
  return 'الحساب والمسافرون';
}
function mobileSub(uri) {
  return mobileRoot(uri);
}
function mobileKey(uri) {
  if (uri.startsWith('api/v1/auth/login') || uri.startsWith('api/v1/auth/register')) return 'auth-login';
  if (uri.startsWith('api/v1/auth/')) return 'auth-general';
  if (uri.startsWith('api/v1/bookings')) return 'customer-bookings';
  if (uri.startsWith('api/v1/checkout-sessions')) return 'customer-checkout';
  if (uri.startsWith('api/v1/payments')) return 'customer-payments';
  if (uri.startsWith('api/v1/payment-methods')) return 'customer-payment-methods';
  if (uri.startsWith('api/v1/travelers')) return 'customer-travelers';
  if (uri.startsWith('api/v1/documents')) return 'customer-documents';
  if (uri.startsWith('api/v1/devices')) return 'customer-devices';
  if (uri.startsWith('api/v1/favorites')) return 'customer-favorites';
  if (uri.startsWith('api/v1/search') || uri.includes('navigation') || uri.includes('locations')) return 'customer-search';
  if (uri.startsWith('api/v1/tours')) return 'customer-tours';
  if (uri.startsWith('api/v1/hotels')) return 'customer-hotels';
  if (uri.startsWith('api/v1/visa-applications')) return 'customer-visas';
  if (uri.startsWith('api/v1/esim/')) return 'customer-esim';
  if (uri.startsWith('api/v1/esim-packages')) return 'customer-esim-packages';
  if (uri.startsWith('api/v1/notifications') || uri.startsWith('api/v1/notification-preferences')) return 'customer-notifications';
  if (uri.startsWith('api/v1/support/tickets')) return 'customer-support';
  if (uri.startsWith('api/v1/reviews')) return 'customer-reviews';
  if (uri.includes('faq') || uri.includes('legal') || uri.includes('offers') || uri.includes('featured-destinations')) return 'customer-content';
  if (uri.startsWith('api/v1/profile') || uri.includes('my-reviews')) return 'customer-profile';
  if (uri.includes('organization-applications')) return 'customer-org-application';
  if (uri.includes('invitations')) return 'customer-invitations';
  return 'customer-general';
}

/* ------------------------------------------------------------------ */
/* 6. Body generation from FormRequest rules                          */
/* ------------------------------------------------------------------ */

function jsonExampleFor(field, desc) {
  const ex = desc.example;
  if (ex === undefined) {
    if (desc.type === 'integer') return 1;
    if (desc.type === 'boolean') return true;
    if (desc.type === 'number') return 0.0;
    if (desc.type === 'object') return {};
    if (desc.type === 'array') return [];
    return 'string-value';
  }
  return ex;
}

function bodyFor(formRequest, method) {
  if (!formRequest) return null;
  const short = shortClass(formRequest);
  const rules = RULES[short];
  if (!rules) return null;
  if (!['POST', 'PUT', 'PATCH'].includes(method)) return null;

  const body = {};
  for (const [field, desc] of Object.entries(rules)) {
    body[field] = jsonExampleFor(field, desc);
  }
  return Object.keys(body).length ? body : null;
}

/* ------------------------------------------------------------------ */
/* 7. Rejection scenarios (403/404/422/IDOR) per module               */
/* ------------------------------------------------------------------ */

// Reliable rejection requests per module key. Each: { uri, method, actor, body, expect, note }
const REJECTIONS = {
  'admin-overview': [{ uri: 'api/v1/admin/overview', method: 'GET', actor: 'outsider', expect: 403, note: 'مستخدم خارجي لا يملك صلاحية منصة → 403' }],
  'admin-partners': [{ uri: 'api/v1/admin/partners/999999', method: 'GET', actor: 'platform', expect: 404, note: 'منظمة غير موجودة → 404' }],
  'admin-tours': [{ uri: 'api/v1/admin/tours/999999', method: 'GET', actor: 'platform', expect: 404, note: 'جولة غير موجودة → 404' }],
  'admin-bookings': [{ uri: 'api/v1/admin/bookings/999999', method: 'GET', actor: 'platform', expect: 404, note: 'حجز غير موجود → 404' }],
  'admin-users': [{ uri: 'api/v1/admin/users/999999', method: 'GET', actor: 'platform', expect: 404, note: 'مستخدم غير موجود → 404' }],
  'admin-visas': [{ uri: 'api/v1/admin/visa-applications/999999', method: 'GET', actor: 'platform', expect: 404, note: 'طلب تأشيرة غير موجود → 404' }],
  'admin-visa-offerings': [{ uri: 'api/v1/admin/visa-offerings/999999', method: 'GET', actor: 'platform', expect: 404, note: 'عرض تأشيرة غير موجود → 404' }],
  'admin-esim-orders': [{ uri: 'api/v1/admin/esim-orders/999999', method: 'GET', actor: 'platform', expect: 404, note: 'طلب eSIM غير موجود → 404' }],
  'admin-esim-packages': [{ uri: 'api/v1/admin/esim-packages/999999', method: 'GET', actor: 'platform', expect: 404, note: 'باقة eSIM غير موجودة → 404' }],
  'admin-coupons': [{ uri: 'api/v1/admin/coupons/999999', method: 'GET', actor: 'platform', expect: 404, note: 'كوبون غير موجود → 404' }],
  'admin-offers': [{ uri: 'api/v1/admin/offers/999999', method: 'GET', actor: 'platform', expect: 404, note: 'عرض غير موجود → 404' }],
  'admin-destinations': [{ uri: 'api/v1/admin/featured-destinations/999999', method: 'GET', actor: 'platform', expect: 404, note: 'وجهة غير موجودة → 404' }],
  'admin-faqs': [{ uri: 'api/v1/admin/faqs/999999', method: 'GET', actor: 'platform', expect: 404, note: 'سؤال شائع غير موجود → 404' }],
  'admin-legal': [{ uri: 'api/v1/admin/legal', method: 'GET', actor: 'platform', expect: 200, note: '—' }],
  'admin-reviews': [{ uri: 'api/v1/admin/reviews/999999', method: 'GET', actor: 'platform', expect: 404, note: 'تقييم غير موجود → 404' }],
  'admin-deletion': [{ uri: 'api/v1/admin/deletion-requests/999999', method: 'GET', actor: 'platform', expect: 404, note: 'طلب حذف غير موجود → 404' }],
  'admin-support': [{ uri: 'api/v1/admin/support/tickets/999999', method: 'GET', actor: 'platform', expect: 404, note: 'تذكرة دعم غير موجودة → 404' }],
  'admin-notifications': [{ uri: 'api/v1/admin/notifications/999999', method: 'GET', actor: 'platform', expect: 404, note: 'إشعار غير موجود → 404' }],
  'admin-finance': [{ uri: 'api/v1/admin/payments/999999', method: 'GET', actor: 'platform', expect: 404, note: 'دفع غير موجود → 404' }],
  'admin-roles': [{ uri: 'api/v1/admin/roles/999999', method: 'GET', actor: 'platform', expect: 404, note: 'دور غير موجود → 404' }],
  'admin-org-documents': [{ uri: 'api/v1/admin/organizations/999999/documents', method: 'GET', actor: 'platform', expect: 404, note: 'منظمة غير موجودة → 404' }],
  'company-bookings': [{ uri: 'api/v1/company/bookings/999999', method: 'GET', actor: 'company_owner', expect: 404, note: 'حجز شركة غير موجود → 404' }],
  'company-visas': [{ uri: 'api/v1/company/visa-requests/999999', method: 'GET', actor: 'company_owner', expect: 404, note: 'طلب تأشيرة شركة غير موجود → 404' }],
  'company-tours': [{ uri: 'api/v1/company/tours/999999', method: 'GET', actor: 'company_owner', expect: 404, note: 'جولة شركة غير موجودة → 404' }],
  'company-team': [{ uri: 'api/v1/company/team/999999', method: 'GET', actor: 'company_owner', expect: 404, note: 'عضو فريق غير موجود → 404' }],
  'hotel-room-types': [{ uri: 'api/v1/organizations/202/hotels/401/room-types/999999', method: 'GET', actor: 'hotel_owner', expect: 404, note: 'نوع غرفة غير موجود → 404' }],
  'hotel-rates': [{ uri: 'api/v1/organizations/202/hotels/401/room-types/999999/calendar', method: 'GET', actor: 'hotel_owner', expect: 404, note: 'تقويم غير موجود → 404' }],
  'hotel-bookings': [{ uri: 'api/v1/organizations/202/hotel-bookings/999999', method: 'GET', actor: 'hotel_owner', expect: 404, note: 'حجز فندق غير موجود → 404' }],
  'hotel-members': [{ uri: 'api/v1/organizations/202/members/999999', method: 'GET', actor: 'hotel_owner', expect: 404, note: 'عضو فندق غير موجود → 404' }],
  'hotel-reports': [{ uri: 'api/v1/organizations/202/hotel-reports/summary', method: 'GET', actor: 'hotel_owner', expect: 200, note: '—' }],
  'hotel-settlements': [{ uri: 'api/v1/organizations/202/settlements/999999', method: 'GET', actor: 'hotel_owner', expect: 404, note: 'تسوية غير موجودة → 404' }],
  'hotel-notifications': [{ uri: 'api/v1/organizations/202/notifications/999999', method: 'GET', actor: 'hotel_owner', expect: 404, note: 'إشعار فندق غير موجود → 404' }],
  'tenant-members': [{ uri: 'api/v1/organizations/201/members/999999', method: 'GET', actor: 'company_owner', expect: 404, note: 'عضو غير موجود → 404' }],
  'tenant-roles': [{ uri: 'api/v1/organizations/201/roles/999999', method: 'GET', actor: 'company_owner', expect: 404, note: 'دور مؤسسة غير موجود → 404' }],
  'tenant-documents': [{ uri: 'api/v1/organizations/201/documents/999999', method: 'GET', actor: 'company_owner', expect: 404, note: 'مستند مؤسسة غير موجود → 404' }],
  'tenant-settlements': [{ uri: 'api/v1/organizations/201/settlements/999999', method: 'GET', actor: 'company_owner', expect: 404, note: 'تسوية غير موجودة → 404' }],
  'tenant-payouts': [{ uri: 'api/v1/organizations/201/payouts/999999', method: 'GET', actor: 'company_owner', expect: 404, note: 'منصرف غير موجود → 404' }],
  'customer-bookings': [{ uri: 'api/v1/bookings/999999', method: 'GET', actor: 'customer', expect: 404, note: 'حجز عميل غير موجود → 404' }],
  'customer-checkout': [{ uri: 'api/v1/checkout-sessions/999999', method: 'GET', actor: 'customer', expect: 404, note: 'جلسة دفع غير موجودة → 404' }],
  'customer-payments': [{ uri: 'api/v1/payments/999999', method: 'GET', actor: 'customer', expect: 404, note: 'دفعة غير موجودة → 404' }],
  'customer-travelers': [{ uri: 'api/v1/travelers/999999', method: 'GET', actor: 'customer', expect: 404, note: 'مسافر غير موجود → 404' }],
  'customer-documents': [{ uri: 'api/v1/documents/999999', method: 'GET', actor: 'customer', expect: 404, note: 'مستند غير موجود → 404' }],
  'customer-favorites': [{ uri: 'api/v1/favorites/999999', method: 'DELETE', actor: 'customer', expect: 404, note: 'مفضل غير موجود → 404' }],
  'customer-search': [{ uri: 'api/v1/search', method: 'GET', actor: 'customer', expect: 200, note: '—' }],
  'customer-tours': [{ uri: 'api/v1/tours/999999', method: 'GET', actor: 'customer', expect: 404, note: 'جولة غير موجودة → 404' }],
  'customer-hotels': [{ uri: 'api/v1/hotels/999999', method: 'GET', actor: 'customer', expect: 404, note: 'فندق غير موجود → 404' }],
  'customer-visas': [{ uri: 'api/v1/visa-applications/999999', method: 'GET', actor: 'customer', expect: 404, note: 'طلب تأشيرة غير موجود → 404' }],
  'customer-esim': [{ uri: 'api/v1/esim/orders/999999', method: 'GET', actor: 'customer', expect: 404, note: 'طلب eSIM غير موجود → 404' }],
  'customer-notifications': [{ uri: 'api/v1/notifications/999999', method: 'GET', actor: 'customer', expect: 404, note: 'إشعار غير موجود → 404' }],
  'customer-support': [{ uri: 'api/v1/support/tickets/999999', method: 'GET', actor: 'customer', expect: 404, note: 'تذكرة دعم غير موجودة → 404' }],
  'customer-profile': [{ uri: 'api/v1/profile/999999', method: 'GET', actor: 'customer', expect: 404, note: 'ملف غير موجود → 404' }],
  'webhooks': [{ uri: 'api/v1/payments/webhook/stripe', method: 'POST', actor: 'public', expect: 200, note: '—' }],
  'flights-blocked': [{ uri: 'api/v1/flights/search', method: 'GET', actor: 'customer', expect: 503, note: 'مزوّد الطيران غير متاح → 503' }],
  'auth-login': [{ uri: 'api/v1/auth/login', method: 'POST', actor: 'public', body: {}, expect: 422, note: 'جسم فارغ → 422 خطأ تحقق' }],
  'org-application': [{ uri: 'api/v1/organization-applications', method: 'POST', actor: 'public', body: {}, expect: 422, note: 'جسم فارغ → 422 خطأ تحقق' }],
};

/* ------------------------------------------------------------------ */
/* 8. Screens, permissions, descriptions                              */
/* ------------------------------------------------------------------ */

const SCREENS = {
  'admin-overview': 'D01 لوحة الإدارة — النظرة العامة',
  'admin-partners': 'D08/D10 إدارة الشركاء',
  'admin-tours': 'D21 مراجعة ونشر الجولات',
  'admin-bookings': 'D22 إدارة الحجوزات',
  'admin-users': 'D30 إدارة العملاء والمستخدمين',
  'admin-visas': 'D23 مكتب التأشيرات',
  'admin-visa-offerings': 'D23 كتالوج عروض التأشيرات',
  'admin-esim-orders': 'تنفيذ طلبات eSIM',
  'admin-esim-packages': 'كتالوج باقات eSIM',
  'admin-coupons': 'D18 الكوبونات',
  'admin-offers': 'D18 العروض',
  'admin-destinations': 'D18 الوجهات',
  'admin-faqs': 'D18 الأسئلة الشائعة',
  'admin-legal': 'D18 الوثائق القانونية',
  'admin-reviews': 'إدارة التقييمات',
  'admin-deletion': 'قائمة حذف الحسابات',
  'admin-support': 'D23 صندوق الدعم',
  'admin-notifications': 'D05 الإشعارات',
  'admin-finance': 'D16 المالية',
  'admin-roles': 'D25 / D32 محرر الأدوار',
  'admin-org-documents': 'مستندات الشركاء',
  'company-dashboard': 'لوحة الشركة',
  'company-bookings': 'حجوزات الشركة',
  'company-visas': 'مكتب تأشيرات الشركة',
  'company-tours': 'جولات الشركة',
  'company-team': 'فريق الشركة',
  'company-settings': 'إعدادات الشركة',
  'hotel-room-types': 'أنواع الغرف بالفندق',
  'hotel-rates': 'الأسعار والإتاحة',
  'hotel-bookings': 'حجوزات الفندق',
  'hotel-members': 'موظفو الفندق ونوبات العمل',
  'hotel-reports': 'D34 تقارير الفندق',
  'hotel-settlements': 'مستحقات الفندق',
  'hotel-notifications': 'إشعارات الفندق',
  'tenant-members': 'أعضاء المؤسسة',
  'tenant-roles': 'D25 / D32 الأدوار المخصصة',
  'tenant-documents': 'مستندات المؤسسة',
  'tenant-settlements': 'تسويات الشريك',
  'tenant-payouts': 'مدفوعات الشريك',
  'auth-login': 'شاشة تسجيل الدخول',
  'org-application': 'نموذج الانضمام (الهبوط)',
  'flights-blocked': 'بحث الطيران (محظور)',
  'webhooks': 'استدعاءات موفّري الدفع',
  'customer-bookings': 'حجوزاتي',
  'customer-checkout': 'إتمام الدفع',
  'customer-payments': 'المدفوعات',
  'customer-travelers': 'المسافرون',
  'customer-documents': 'المستندات',
  'customer-favorites': 'المفضلة',
  'customer-search': 'البحث',
  'customer-tours': 'الجولات',
  'customer-hotels': 'الفنادق',
  'customer-visas': 'طلبات التأشيرات',
  'customer-esim': 'طلبات eSIM',
  'customer-notifications': 'الإشعارات',
  'customer-support': 'تذاكر الدعم',
  'customer-profile': 'الملف الشخصي',
  'customer-content': 'المحتوى والدعم',
  'customer-general': 'شاشة API',
};

function permissionText(route) {
  const mw = middlewareString(route);
  const m = mw.match(/EnsureAdminAccess:([\w.]+)/);
  if (m) return m[1];
  if (mw.includes('platform.staff')) return 'platform.staff';
  if (mw.includes('tenant')) return 'tenant';
  if (mw.includes('Authenticate:sanctum')) return 'auth:sanctum';
  return 'public';
}

function scopeText(actor) {
  if (actor === 'platform') return 'منظمة المنصة';
  if (actor === 'company_owner' || actor === 'company_employee') return 'منظمة الشركة المرتبطة بالتوكن';
  if (actor === 'hotel_owner' || actor === 'hotel_employee') return 'الفندق المرتبط بالمؤسسة';
  if (actor === 'customer') return 'حساب العميل الحالي';
  return 'عام';
}

function descriptionFor(route, classification, formRequest, body, rejection) {
  const { rootFolder, subFolder, actor, moduleKey, blocked, public: isPublic } = classification;
  const screen = SCREENS[moduleKey] || 'شاشة API';
  const perm = permissionText(route);
  const scope = scopeText(actor);
  const method = route.method;
  const uri = route.uri;
  const isRej = !!rejection;

  const headersTable = '| الرأس | القيمة |\n|---|---|\n| Authorization | Bearer ' + tokenVar(actor) + ' |\n| Accept | application/json |\n| Accept-Language | ar |\n' + (isPublic ? '| Authorization | غير مطلوب (endpoint عام) |\n' : '');

  const pathParams = [...uri.matchAll(/\{([^}]+)\}/g)].map((m) => m[1]);
  // Replace {organization}/{hotel} etc with env vars where applicable
  const pathTable = pathParams.length
    ? pathParams.map((p) => {
      const env = pathParamEnv(p);
      return `| {${p}} | path | string/integer | نعم | معرف من استجابة سابقة، مثل \`{{${env || p}}}\` |`;
    }).join('\n')
    : '| — | — | — | — | لا توجد معاملات في المسار. |';

  const queryTable = queryRows(uri);
  const bodyTable = bodyTableFor(formRequest, body, method, isRej);
  const successResp = successResponseFor(moduleKey, blocked);
  const errorsTable = errorsTableFor(blocked, isRej, rejection ? rejection.expect : null);
  const bizRules = businessRulesFor(moduleKey, actor);
  const notes = frontendNotes(moduleKey, blocked);

  let blockedNote = '';
  if (blocked) {
    blockedNote = '⚠️ غير متاح حاليًا (Blocked): يرجع 503 — مزوّد الطيران غير متصل، ولا يوجد إنشاء حجز طيران فعلي.\n\n';
  }
  let rejNote = '';
  if (isRej) {
    rejNote = `🚫 حالة رفض: من المتوقع أن يرجع هذا الطلب رمز \`${rejection.expect}\`. ${rejection.note}.\n\n`;
  }

  return `${blockedNote}${rejNote}### الغرض\nينفذ هذا الطلب عملية \`${method}\` على \`/${uri}\` ضمن نطاق دور \`${ACTOR_LABEL[actor]}\`. ${purposeText(moduleKey)}.\n\n### الدور والصلاحية\n- الدور المسموح له: \`${ACTOR_LABEL[actor]}\`.\n- مفتاح الصلاحية: \`${perm}\`.\n- نطاق التنفيذ: \`${scope}\`.\n\n### الشاشة المقابلة\n\`${screen}\`.\n\n### Headers\n${headersTable}\n### المعاملات (Path / Query)\n${pathTable}\n\n${queryTable}\n### الـ Body\n${bodyTable}\n### الاستجابة الناجحة\n${successResp}\n### الأخطاء\n${errorsTable}\n### قواعد العمل\n${bizRules}\n### ملاحظات لفريق الفرونت/الموبايل\n${notes}\n`;
}

function tokenVar(actor) {
  return ACTOR_TOKEN[actor] || 'customer_token';
}

function pathParamEnv(p) {
  const map = {
    organization: 'company_organization_id',
    hotel: 'hotel_id',
    roomType: 'room_type_id',
    booking: 'booking_id',
    payment: 'payment_id',
    refund: 'refund_id',
    application: 'application_id',
    document: 'document_id',
    order: 'order_id',
    package: 'package_id',
    settlement: 'settlement_id',
    payout: 'payout_id',
    account: 'account_id',
    ticket: 'ticket_id',
    review: 'review_id',
    coupon: 'coupon_id',
    offer: 'offer_id',
    faq: 'faq_id',
    destination: 'destination_id',
    user: 'user_id',
    role: 'role_id',
    membership: 'membership_id',
    invitationId: 'invitationId',
    tour: 'tour_id',
    departure: 'departure_id',
    pickupPoint: 'pickupPoint_id',
    traveler: 'traveler_id',
    device: 'device_id',
    favorite: 'favorite_id',
    savedSearch: 'savedSearch_id',
    paymentMethod: 'paymentMethod_id',
  };
  return map[p] || null;
}

function queryRows(uri) {
  const common = {
    'api/v1/payments': [['status', 'string', 'لا', 'pending|processing|captured|failed|refunded', 'pending'], ['per_page', 'integer', 'لا', '1..100', '15']],
    'api/v1/notifications': [['category', 'string', 'لا', 'bookings|offers|payments', ''], ['unread', 'boolean', 'لا', 'true|false', ''], ['per_page', 'integer', 'لا', '1..100', '15']],
    'api/v1/search': [['q', 'string', 'نعم', '2..100 حرف', 'فنادق'], ['types', 'array', 'لا', 'tours,hotels,visa,esim,destinations', 'hotels'], ['limit', 'integer', 'لا', '1..20', '10']],
    'api/v1/offers': [['category', 'string', 'لا', 'flight|hotel|tour|esim', ''], ['per_page', 'integer', 'لا', '1..100', '15']],
    'api/v1/locations': [['q', 'string', 'لا', 'مدينة/مطار/رمز IATA', ''], ['per_page', 'integer', 'لا', '1..100', '15']],
    'api/v1/admin/support/tickets': [['status', 'string', 'لا', 'open|pending|resolved|closed', ''], ['per_page', 'integer', 'لا', '1..100', '15']],
    'api/v1/admin/finance/summary': [['from', 'date', 'لا', 'YYYY-MM-DD', ''], ['to', 'date', 'لا', 'YYYY-MM-DD', '']],
    'api/v1/hotel-reports/summary': [['period', 'string', 'لا', '7d|month|year', '7d']],
  };
  if (common[uri]) {
    const rows = common[uri].map(([n, t, req, rule, ex]) => `| ${n} | query | ${t} | ${req} | ${rule} | \`${ex}\` |`);
    return '| الاسم | النوع | مطلوب؟ | القواعد | مثال |\n|---|---|---|---|---|---|\n' + rows.join('\n');
  }
  return '| — | — | — | — | — | لا توجد معاملات Query لهذا المسار. |';
}

function bodyTableFor(formRequest, body, method, isRej) {
  if (isRej) return 'لا يوجد جسم (حالة رفض يتم إرسالها بدون جسم أو بجسم غير صحيح لإثارة خطأ التحقق).';
  if (!formRequest || !['POST', 'PUT', 'PATCH'].includes(method)) {
    return 'لا يوجد جسم طلب (طلب استعلام GET/DELETE).';
  }
  const short = shortClass(formRequest);
  const rules = RULES[short];
  if (!rules) return 'لا توجد قواعد تحقق معروفة لهذا الطلب؛ يُنصح بإرسال جسم JSON صالح.';
  const lines = ['| الحقل | النوع | مطلوب؟ | القواعد | مثال |', '|---|---|---|---|---|'];
  for (const [field, desc] of Object.entries(rules)) {
    const required = desc.required ? 'نعم' : 'لا';
    let ruleStr = [];
    if (desc.format) ruleStr.push(desc.format);
    if (desc.enum) ruleStr.push(`in(${desc.enum.join(',')})`);
    if (desc.min !== undefined) ruleStr.push(`min:${desc.min}`);
    if (desc.max !== undefined) ruleStr.push(`max:${desc.max}`);
    if (desc.between) ruleStr.push(`between:${desc.between.join(',')}`);
    if (desc.unique) ruleStr.push(`unique:${desc.unique}`);
    const ex = jsonExampleFor(field, desc);
    lines.push(`| \`${field}\` | ${desc.type} | ${required} | ${ruleStr.join('،') || '—'} | \`${JSON.stringify(ex)}\` |`);
  }
  return lines.join('\n');
}

function successResponseFor(moduleKey, blocked) {
  if (blocked) return '503 Service Unavailable — `{ "code": "provider_unavailable", "message": "Flight provider is unavailable.", "request_id": "..." }`.';
  const templates = {
    'admin-overview': '200 OK — ملخص المنصة: الإيرادات، الحجوزات حسب الحالة، طوابير التنفيذ.',
    'admin-bookings': '200 OK — قائمة حجوزات المنصة مصفاة ومقسمة إلى صفحات.',
    'admin-visas': '200 OK — طلبات تأشيرة مع مستندات مرفقة.',
    'admin-finance': '200 OK — كيان مالي مع مبالغ بالأرصدة (cents) وعملة `currency` = `"USD"`.',
    'admin-roles': '200 OK — كائن دور مع قائمة الصلاحيات `permissions`.',
    'admin-partners': '200 OK — منظمة/شريك مع `commission_rate_bp` و `services`.',
    'admin-tours': '200 OK — جولة مع `status`, `rejection_reason`, `inclusions`, `departures`.',
    'admin-support': '200 OK — تذكرة دعم مع الرسائل.',
    'admin-notifications': '200 OK — إشعارات المنصة.',
    'admin-esim-packages': '200 OK — باقة eSIM: `sale_price_cents`, `data_mb`, `validity_days`.',
    'admin-coupons': '200 OK — كوبون: `code`, `discount_value`, `is_active`, `remaining_usage`.',
    'admin-reviews': '200 OK — تقييم مع `rating`, `status`, `published_at`.',
    'admin-deletion': '200 OK — طلب حذف حساب مع التواريخ.',
    'company-bookings': '200 OK — حجوزات الشركة مع عزل المستأجر.',
    'company-tours': '200 OK — جولة مع `status`, `itinerary`, `inclusions`.',
    'company-visas': '200 OK — طلبات تأشيرات الشركة.',
    'hotel-room-types': '200 OK — نوع غرفة: `base_price_cents`, `total_units`, `cancellation_policy`.',
    'hotel-rates': '200 OK — جدول أسعار وتوافر الغرفة.',
    'hotel-bookings': '200 OK — حجز فندق: `total_cents`, `currency` = `"USD"`, سجل الحالات.',
    'hotel-reports': '200 OK — تقرير فندق مع مبالغ settled بـ `cents`.',
    'hotel-settlements': '200 OK — تسوية فندق: `net_cents`, `due_cents`, عملة `USD`.',
    'customer-bookings': '200 OK — حجز: `id`, `reference`, `status`, `total_cents` (int), `currency` = `"USD"`.',
    'customer-checkout': '201 Created — جلسة دفع: `id`, `status`, `quoted_total_cents`, `currency` = `"USD"`.',
    'customer-payments': '200 OK — دفعة: `reference`, `amount_cents`, `currency`, `status`.',
    'customer-visas': '200 OK — طلب تأشيرة: `id`, `status`, `price_cents`, مستندات.',
    'customer-esim': '200 OK — طلب eSIM: `id`, `status`, `esim_package_id`.',
    'customer-favorites': '200 OK — قائمة مفضلة مصفحة.',
    'customer-notifications': '200 OK — إشعارات مع `unread_count` و `meta`.',
    'customer-profile': '200 OK — مستخدم: `id`, `name`, `email`, `phone`, `status`.',
    'customer-travelers': '200 OK — مسافر: `id`, `first_name`, `last_name`, `passport_number`.',
    'webhooks': '200 OK — تأكيد استلام 웹هوك.',
    'auth-login': '200 OK — توكن Sanctum ومعلومات المستخدم والمؤسسة الحالية.',
    'org-application': '201 Created — طلب انضمام مع `activation_expires_at`.',
    'customer-general': '200 OK — كائن استجابة مع `data` و `meta` عند التصفح.',
    'admin-general': '200 OK — كائن استجابة مع `data`.',
  };
  return templates[moduleKey] || templates['admin-general'];
}

function errorsTableFor(blocked, isRej, expectedCode) {
  if (blocked) {
    return '| الكود | السبب | شكل الرسالة |\n|---|---|---|\n| 503 | مزوّد الطيران غير متصل | `{ "code": "provider_unavailable", "message": "...", "request_id": "..." }` |';
  }
  if (isRej) {
    const code = expectedCode || 404;
    let reason, shape;
    if (code === 403) { reason = 'التوكن غير مصرح له بالمؤسسة/الصلاحية'; shape = '{ "code": "forbidden", "message": "This action is unauthorized.", "request_id": "..." }'; }
    else if (code === 404) { reason = 'المورد غير موجود'; shape = '{ "code": "not_found", "message": "...", "request_id": "..." }'; }
    else if (code === 422) { reason = 'جسم غير صحيح / حقائق ناقصة'; shape = '{ "code": "validation_error", "message": "The given data was invalid.", "errors": {}, "request_id": "..." }'; }
    else { reason = 'خطأ متوقع'; shape = '{ "code": "...", "message": "...", "request_id": "..." }'; }
    return `| الكود | السبب | شكل الرسالة |\n|---|---|---|\n| ${code} | ${reason} | \`${shape}\` |\n| 401 | توكن غائب/منتهي | \`{ "code": "unauthenticated", ... }\` |\n| 500 | غير مقبول (يجب ألا يحدث) | لا يوجد — الاختبار يفشل عند 500 |`;
  }
  return '| الكود | السبب | شكل الرسالة |\n|---|---|---|\n| 401 | توكن غائب أو منتهي | `{ "code": "unauthenticated", "message": "Unauthenticated.", "request_id": "..." }` |\n| 403 | الدور لا يملك الصلاحية أو مؤسسة أخرى | `{ "code": "forbidden", "message": "This action is unauthorized.", "request_id": "..." }` |\n| 404 | المورد غير موجود | `{ "code": "not_found", "message": "...", "request_id": "..." }` |\n| 409 | تصادم قاعدة عمل (دور عليه أعضاء) | `{ "code": "business_rule", "message": "...", "request_id": "..." }` |\n| 422 | تحقق غير صالح | `{ "code": "validation_error", "message": "...", "errors": {}, "request_id": "..." }` |\n| 503 | مزوّد خارجي غير متاح | `{ "code": "provider_unavailable", "message": "...", "request_id": "..." }` |';
}

function businessRulesFor(moduleKey, actor) {
  const b = {
    'admin-roles': 'لا يُحذف دور مرتبط بأعضاء نشطين → 409. الأدوار النظامية محمية.',
    'admin-visas': 'لا يُتخذ قرار على طلب ملغى → 409.',
    'admin-finance': 'المبالغ أعداد صحيحة represent cents بالدولار الأمريكي (USD).',
    'company-tours': 'النشر يتطلب مراجعة سابقة. الحذف على جولة منشورة مرفوض.',
    'hotel-room-types': 'لا يُحذف نوع غرفة مرتبطة بحجوزات → 409.',
    'hotel-bookings': 'تسجيل الوصول/المغادرة يتطلب حجزًا مؤكدًا.',
    'customer-bookings': 'الإلغاء قبل الموعد المجاني؛ الاسترداد حسب سياسة الفندق.',
    'customer-checkout': 'مفتاح idempotency يمنع التكرار.',
    'customer-visas': 'الطلب مربوط بعرض تأشيرة Staat والدولة المسموحة.',
    'customer-esim': 'الإصدار يتطلب دفعًا مؤكدًا (confirmed/completed).',
    'tenant-members': 'نقل الملكية يتطلب عضوًا نشطًا في نفس المؤسسة.',
  };
  return b[moduleKey] || 'عزل المستأجر إجباري. المبالغ USD cents (أعداد صحيحة). العمليات المالية بعد التحقق من الحالة.';
}

function frontendNotes(moduleKey, blocked) {
  const n = {
    'customer-bookings': 'القوائم مصفحة (`meta`): التعامل مع الصفحات الفارغة. الحقول الاختيارية تُرسل null أو تُحذف.',
    'customer-visas': 'المستندات تُرفع كـ multipart؛ التعامل مع حالة empty documents.',
    'customer-esim': 'ميزة محجوبة (503) حتى توفير مزوّد.',
    'admin-finance': 'جميع المبالغ integer cents؛ لا floats.',
    'admin-roles': 'عند حذف دور عليه أعضاء → 409؛ نقل الأعضاء أولاً.',
    'admin-visas': 'معرف المستند من استجابة الرفع السابقة.',
  };
  let note = n[moduleKey] || 'استخدم `request_id` مع أي خطأ، وأعد جلب القائمة بعد التعديل. استخدم `meta` للتصفح.';
  if (blocked) note += ' في الواجهة، أشِر إلى الميزة كـ "غير متاح حاليًا".';
  return note;
}

function purposeText(moduleKey) {
  const p = {
    'auth-login': 'تسجيل الدخول وإصدار توكن Sanctum.',
    'admin-overview': 'لوحة قيادية للمنصة.',
    'admin-bookings': 'إدارة جميع الحجوزات.',
    'admin-visas': 'مراجعة طلبات التأشيرة.',
    'admin-finance': 'إدارة المدفوعات والاستردادات والتسويات.',
    'admin-roles': 'إنشاء وتعديل الأدوار والصلاحيات.',
    'company-bookings': 'عرض وإلغاء حجوزات الشركة.',
    'company-tours': 'إدارة جولات الشركة.',
    'hotel-room-types': 'إدارة أنواع الغرف.',
    'hotel-rates': 'تحديث الأسعار والإتاحة.',
    'hotel-bookings': 'إدارة حجوزات الفندق.',
    'customer-profile': 'عرض وتعديل الملف الشخصي.',
    'customer-travelers': 'إدارة بيانات المسافرين.',
  };
  return p[moduleKey] || 'تنفيذ العملية المطلوبة على المورد.';
}

/* ------------------------------------------------------------------ */
/* 9. Assertions (Postman test script)                                */
/* ------------------------------------------------------------------ */

function testScriptFor(route, classification, body, hasBody, rejection) {
  const { blocked } = classification;
  const method = route.method;
  const isWrite = ['POST', 'PUT', 'PATCH'].includes(method);
  const code = rejection ? rejection.expect : (blocked ? 503 : (isWrite ? 201 : 200));

  const lines = [];
  lines.push('pm.test("Status code is ' + code + '", function () {');
  lines.push('    pm.response.to.have.status(' + code + ');');
  lines.push('});');
  lines.push('');
  lines.push('pm.test("Response is valid JSON", function () {');
  lines.push('    pm.response.to.be.json;');
  lines.push('});');
  lines.push('');
  lines.push('pm.test("No server error (not 500)", function () {');
  lines.push('    pm.expect(pm.response.code()).to.not.equal(500);');
  lines.push('});');
  lines.push('');
  if (!blocked && !rejection) {
    lines.push('pm.test("Currency is USD when money present", function () {');
    lines.push('    const json = pm.response.json();');
    lines.push('    if (json.currency) pm.expect(json.currency).to.eql("USD");');
    lines.push('    if (json.data && json.data.currency) pm.expect(json.data.currency).to.eql("USD");');
    lines.push('});');
    lines.push('');
    lines.push('pm.test("Money fields are integers (cents)", function () {');
    lines.push('    const json = pm.response.json();');
    lines.push('    const keys = ["total_cents","amount_cents","subtotal_cents","taxes_cents","fees_cents","discount_cents","commission_cents","partner_net_cents","quoted_total_cents","revalidated_total_cents","base_price_cents","sale_price_cents","price_cents","child_price_cents","net_cents","due_cents","sales_cents","refunds_cents","gateway_fees_cents","chargebacks_cents","adjustments_cents","carried_in_cents","carried_out_cents"];');
    lines.push('    keys.forEach(k => { if (json[k] !== undefined) pm.expect(json[k]).to.be.a("number"); });');
    lines.push('});');
  } else if (rejection) {
    lines.push('pm.test("Expected rejection code ' + rejection.expect + '", function () {');
    lines.push('    pm.expect(pm.response.code()).to.eql(' + rejection.expect + ');');
    lines.push('    const json = pm.response.json();');
    lines.push('    pm.expect(json).to.have.property("code");');
    lines.push('    pm.expect(json).to.have.property("request_id");');
    lines.push('});');
  } else {
    lines.push('pm.test("Blocked returns 503 provider_unavailable", function () {');
    lines.push('    const json = pm.response.json();');
    lines.push('    pm.expect(pm.response.code()).to.eql(503);');
    lines.push('    pm.expect(json.code).to.eql("provider_unavailable");');
    lines.push('});');
  }
  lines.push('');
  lines.push('pm.test("Save IDs for chaining", function () {');
  lines.push('    const json = pm.response.json();');
  lines.push('    const idFields = ["id","booking_id","payment_id","refund_id","settlement_id","payout_id","tour_id","hotel_id","room_type_id","offering_id","package_id","order_id","application_id","document_id","ticket_id","review_id","coupon_id","offer_id","faq_id","destination_id","user_id","role_id","membership_id","traveler_id","device_id","favorite_id","savedSearch_id","paymentMethod_id","departure_id","pickupPoint_id","organization_id"];');
  lines.push('    idFields.forEach(k => { if (json[k] !== undefined) pm.environment.set(k, String(json[k])); });');
  lines.push('    if (json.data && json.data.id) pm.environment.set("last_created_id", String(json.data.id));');
  lines.push('    if (json.reference) pm.environment.set("last_reference", String(json.reference));');
  lines.push('});');

  return lines.join('\n');
}

/* ------------------------------------------------------------------ */
/* 10. Saved responses                                                */
/* ------------------------------------------------------------------ */

function exampleResponseFor(blocked, isRej, expectedCode) {
  const success = {
    name: 'Success example',
    status: blocked ? 503 : (isRej ? (expectedCode || 200) : 200),
    body: JSON.stringify({ code: 'success', data: {}, message: 'Processed.', request_id: 'req_00000000-0000-0000-0000-000000000001' }, null, 2),
  };
  const error = {
    name: 'Error example',
    status: blocked ? 503 : (isRej ? (expectedCode || 422) : 422),
    body: JSON.stringify({ code: isRej ? (expectedCode === 404 ? 'not_found' : expectedCode === 403 ? 'forbidden' : 'validation_error') : 'validation_error', message: isRej ? 'Rejected.' : 'The given data was invalid.', errors: {}, request_id: 'req_00000000-0000-0000-0000-000000000002' }, null, 2),
  };
  return [success, error];
}

/* ------------------------------------------------------------------ */
/* 11. Build request item                                             */
/* ------------------------------------------------------------------ */

function buildRequest(route, classification, formRequest, rejection) {
  const method = route.method;
  const uri = route.uri;
  const rawUrl = '{{base_url}}/' + uri.replace(/\{([^}]+)\}/g, '{{$1}}');
  const pathParts = uri.split('/').filter(Boolean);
  const body = bodyFor(formRequest, method);
  const hasBody = body !== null;
  const authActor = classification.actor;

  // For rejection requests, override actor token if specified
  const tokenValue = rejection && ACTOR_TOKEN[rejection.actor] ? ACTOR_TOKEN[rejection.actor] : ACTOR_TOKEN[authActor];
  const useAuth = !(authActor === 'public' || authActor === null) && !rejection;

  const item = {
    name: (rejection ? '🚫 رفض: ' : '') + `${method} /${uri}`,
    request: {
      method: method,
      header: [
        { key: 'Accept', value: 'application/json' },
        { key: 'Accept-Language', value: 'ar' },
      ],
      auth: useAuth ? { type: 'bearer', bearer: [{ key: 'token', value: tokenValue, type: 'string' }] } : {},
      ...(hasBody && !rejection ? { body: { mode: 'raw', raw: JSON.stringify(body, null, 2), options: { raw: { language: 'json' } } } } : (rejection && rejection.body !== undefined ? { body: { mode: 'raw', raw: JSON.stringify(rejection.body, null, 2), options: { raw: { language: 'json' } } } } : {})),
      url: { raw: rawUrl, host: ['{{base_url}}'], path: pathParts },
      description: descriptionFor(route, classification, formRequest, body, rejection),
    },
    response: exampleResponseFor(classification.blocked, !!rejection, rejection ? rejection.expect : null),
    event: [
      { listen: 'test', script: { type: 'text/javascript', exec: testScriptFor(route, classification, body, hasBody, rejection).split('\n') } },
    ],
  };
  return item;
}

/* ------------------------------------------------------------------ */
/* 12. Build collections + rejection subfolders                       */
/* ------------------------------------------------------------------ */

const REJ_FOLDER = 'حالات الرفض (403/404/422/IDOR)';

const collections = {
  dashboard: { name: 'Traway Dashboard', groups: new Map() },
  mobile: { name: 'Traway Mobile', groups: new Map() },
};

function ensureRoot(coll, rootName) {
  if (!coll.groups.has(rootName)) coll.groups.set(rootName, { description: folderDescription(rootName), subGroups: new Map() });
  return coll.groups.get(rootName);
}
function ensureSub(root, subName, desc) {
  if (!root.subGroups.has(subName)) root.subGroups.set(subName, { description: desc, items: [] });
  return root.subGroups.get(subName);
}

function addRequest(coll, classification, formRequest, rejection) {
  const root = ensureRoot(coll, classification.rootFolder);
  const subName = (classification.subFolder === classification.rootFolder) ? classification.rootFolder : classification.subFolder;
  const sub = ensureSub(root, subName, subFolderDescription(subName));
  sub.items.push(buildRequest(routeFromClass(classification), classification, formRequest, rejection));
}

// We need the route object; keep a map uri->route for rejection building
const routeByUri = new Map();
for (const r of routes) routeByUri.set(r.uri, r);
function routeFromClass(c) { return routeByUri.get(c.uri) || { uri: c.uri, method: 'GET', action: '', middleware: [] }; }

// Main pass: one request per route
for (const route of routes) {
  const classification = classifyRoute(route);
  const formRequest = formRequestFor(route);
  const coll = collections[classification.collection];
  const root = ensureRoot(coll, classification.rootFolder);
  const subName = classification.subFolder;
  const sub = ensureSub(root, subName, subFolderDescription(subName));
  sub.items.push(buildRequest(route, classification, formRequest, null));
}

// Rejection pass: add rejection scenarios into REJ_FOLDER of the corresponding root folder
// Map moduleKey -> rootFolder for placement
function rootFolderForModule(collection, moduleKey) {
  // find the root folder that normally contains this module
  const coll = collections[collection];
  for (const [rootName, root] of coll.groups) {
    for (const [subName] of root.subGroups) {
      // heuristic: match by substring
    }
  }
  return null;
}

// Simpler: place rejection under the same rootFolder as the normal request for that module
// Build a lookup moduleKey -> rootFolder + subFolder from main pass
const moduleLocation = new Map();
for (const route of routes) {
  const c = classifyRoute(route);
  moduleLocation.set(c.moduleKey, { collection: c.collection, rootFolder: c.rootFolder, subFolder: c.subFolder });
}

for (const [moduleKey, scenarios] of Object.entries(REJECTIONS)) {
  const loc = moduleLocation.get(moduleKey);
  if (!loc) continue;
  const coll = collections[loc.collection];
  const root = ensureRoot(coll, loc.rootFolder);
  const rejSub = ensureSub(root, REJ_FOLDER, 'حالات الرفض المتوقعة لهذا المورد: 401/403/404/409/422. يتم تنفيذ الطلب بتوكن غير مصرح أو معرف غير صالح أو جسم ناقص.');
  for (const scen of scenarios) {
    const route = routeByUri.get(scen.uri);
    if (!route) {
      // synthetic rejection route not in route list — create a lightweight classification
      const classification = { collection: loc.collection, rootFolder: loc.rootFolder, subFolder: REJ_FOLDER, actor: scen.actor, moduleKey, blocked: false, public: false, uri: scen.uri, method: scen.method };
      // build a fake route object
      const fakeRoute = { uri: scen.uri, method: scen.method, action: '', middleware: [] };
      rejSub.items.push(buildRequest(fakeRoute, classification, null, { ...scen, expect: scen.expect }));
      continue;
    }
    const classification = classifyRoute(route);
    // override for rejection placement
    classification.rootFolder = loc.rootFolder;
    classification.subFolder = REJ_FOLDER;
    classification.actor = scen.actor;
    rejSub.items.push(buildRequest(route, classification, formRequestFor(route), { ...scen, expect: scen.expect }));
  }
}

/* ------------------------------------------------------------------ */
/* 13. Serialize collections                                          */
/* ------------------------------------------------------------------ */

function serializeCollection(key) {
  const coll = collections[key];
  const rootItems = [];
  for (const [rootName, root] of coll.groups) {
    const rootItem = { name: rootName, description: root.description, item: [] };
    for (const [subName, sub] of root.subGroups) {
      const subItem = { name: subName, description: sub.description, item: sub.items };
      rootItem.item.push(subItem);
    }
    rootItems.push(rootItem);
  }
  return {
    info: {
      name: coll.name,
      description: 'مجموعة Postman لمستودع Traway — ' + coll.name + '. مصدر واحد: `php artisan route:list --json` + قواعد التحقق + الموارد. العملة: الدولار الأمريكي (cents). تم التوليد آليًا.',
      schema: 'https://schema.getpostman.com/json/collection/v2.1.0/collection.json',
    },
    variable: [{ key: 'base_url', value: 'http://127.0.0.1:8000' }],
    item: rootItems,
  };
}

fs.writeFileSync(path.join(postmanDir, 'Traway-Dashboard.postman_collection.json'), JSON.stringify(serializeCollection('dashboard'), null, 2) + '\n');
fs.writeFileSync(path.join(postmanDir, 'Traway-Mobile.postman_collection.json'), JSON.stringify(serializeCollection('mobile'), null, 2) + '\n');

/* ------------------------------------------------------------------ */
/* 14. Environment                                                    */
/* ------------------------------------------------------------------ */

const envValues = [
  { key: 'base_url', value: 'http://127.0.0.1:8000', enabled: true },
  { key: 'customer_token', value: '', enabled: true },
  { key: 'customer2_token', value: '', enabled: true },
  { key: 'company_token', value: '', enabled: true },
  { key: 'employee_token', value: '', enabled: true },
  { key: 'hotel_token', value: '', enabled: true },
  { key: 'reception_token', value: '', enabled: true },
  { key: 'outsider_token', value: '', enabled: true },
  { key: 'platform_token', value: '', enabled: true },
  { key: 'company_organization_id', value: '201', enabled: true },
  { key: 'hotel_organization_id', value: '202', enabled: true },
  { key: 'outsider_organization_id', value: '203', enabled: true },
  { key: 'hotel_id', value: '401', enabled: true },
  { key: 'room_type_id', value: '501', enabled: true },
  { key: 'booking_id', value: '1001', enabled: true },
  { key: 'payment_id', value: '1301', enabled: true },
  { key: 'refund_id', value: '1401', enabled: true },
  { key: 'application_id', value: '1601', enabled: true },
  { key: 'document_id', value: '1611', enabled: true },
  { key: 'order_id', value: '1711', enabled: true },
  { key: 'package_id', value: '1701', enabled: true },
  { key: 'settlement_id', value: '1801', enabled: true },
  { key: 'payout_id', value: '2001', enabled: true },
  { key: 'account_id', value: '1901', enabled: true },
  { key: 'ticket_id', value: '2201', enabled: true },
  { key: 'review_id', value: '2301', enabled: true },
  { key: 'coupon_id', value: '2401', enabled: true },
  { key: 'offer_id', value: '2501', enabled: true },
  { key: 'faq_id', value: '2503', enabled: true },
  { key: 'destination_id', value: '2502', enabled: true },
  { key: 'user_id', value: '101', enabled: true },
  { key: 'role_id', value: '900', enabled: true },
  { key: 'membership_id', value: '302', enabled: true },
  { key: 'tour_id', value: '701', enabled: true },
  { key: 'departure_id', value: '711', enabled: true },
  { key: 'pickupPoint_id', value: '741', enabled: true },
  { key: 'traveler_id', value: '3101', enabled: true },
  { key: 'device_id', value: '3001', enabled: true },
  { key: 'favorite_id', value: '2901', enabled: true },
  { key: 'savedSearch_id', value: '2801', enabled: true },
  { key: 'paymentMethod_id', value: '3301', enabled: true },
  { key: 'notification_id', value: 'notif-customer-1', enabled: true },
];
// fix typo
envValues.find(v => v.key === 'settlement_id').enabled = true;
fs.writeFileSync(path.join(postmanDir, 'Traway.postman_environment.json'), JSON.stringify({ name: 'Traway local', values: envValues, _postman_variable_scope: 'environment' }, null, 2) + '\n');

function countRequests(coll) {
  let n = 0;
  for (const root of coll.groups.values()) for (const sub of root.subGroups.values()) n += sub.items.length;
  return n;
}
console.log('Collections generated.');
console.log('Dashboard requests:', countRequests(collections.dashboard));
console.log('Mobile requests:', countRequests(collections.mobile));

/* ------------------------------------------------------------------ */
/* 15. Folder descriptions                                            */
/* ------------------------------------------------------------------ */

function folderDescription(name) {
  const d = {
    '٠٠ تسجيل الدخول': 'تسجيل الدخول بأدوار مختلفة: أدمن منصة، مالك شركة، موظف شركة بدور مخصص، مالك فندق، موظف فندق، ومستخدم خارجي لاختبار الرفض.',
    'الانضمام (الهبوط)': 'نموذج الانضمام العام للمنظمات (شركات/فنادق) من صفحة الهبوط، وتفعيل الحساب عبر رمز التفعيل.',
    'لوحة الإدارة': 'مسارات مدير المنصة (platform.staff): النظرة العامة، الشركاء، الرحلات، الحجوزات، العملاء، التأشيرات، eSIM، الكوبونات، المحتوى، الأدوار، التقييمات، حذف الحسابات، الدعم، الإشعارات، المالية.',
    'لوحة شركة السياحة': 'مساحات الشركة السياحية (tenant): الرحلات، الحجوزات، التأشيرات، الفريق، الأدوار المخصصة، التقارير والمستحقات، الإعدادات، الإشعارات.',
    'لوحة الفندق': 'مساحات الفندق (tenant): الغرف، الأسعار والإتاحة، الحجوزات، الموظفون ونوبات العمل، الملف، التقارير، المستحقات، الإشعارات.',
    'لوحة الموظف': 'مساحة الموظف التابعة لمؤسسة (نفس مسارات الفريق/الغرف/documented حسب الصلاحية).',
    'مزوّد الطيران (محظور)': 'مسارات الطيران محجوبة حاليًا (503) لعدم توفر مزوّد.',
    'Webhooks': 'استدعاءات موفّري الدفع (webhooks) يتم التحقق من توقيعها.',
    'الكتالوج والبحث العام': 'بيانات عامة للعملاء والزوار.',
    'المصادقة': 'تسجيل الخروج، تبديل المؤسسة، ملف تعريف، التحقق من البريد والجوال.',
    'الرئيسية والبحث': 'الشاشة الرئيسية، البحث الموحّد، التصفية، العروض، الوجهات المميزة.',
    'الفنادق': 'استكشاف الفنادق وعرض تفاصيل الفندق.',
    'الرحلات': 'استكشاف الجولات وعرض تفاصيل الجولة.',
    'التأشيرات': 'طلبات التأشيرة والوثائق الخاصة بالعميل.',
    'eSIM': 'طلبات وباقات eSIM الخاصة بالعميل.',
    'الحجوزات والدفع': 'الحجوزات، جلسات الدفع، وسائل الدفع، الفواتير.',
    'الحساب والمسافرون': 'الملف الشخصي، المسافرون، المستندات، الأجهزة.',
    'المفضلة': 'عناصر المستخدم المفضلة.',
    'الإشعارات': 'قائمة الإشعارات، العداد، تفضيلات الإشعارات.',
    'الدعم والمحتوى': 'تذاكر الدعم، الأسئلة الشائعة، الوثائق القانونية.',
    'حالات الرفض (403/404/422/IDOR)': 'حالات الرفض المتوقعة: 401 غير مصرح، 403 ممنوع، 404 غير موجود، 409 تصادم قاعدة عمل، 422 خطأ تحقق.',
  };
  return d[name] || 'مجموعة من نقاط نهاية API.';
}

function subFolderDescription(name) {
  if (name === REJ_FOLDER) return folderDescription(name);
  return 'العمليات الأساسية لهذا المورد: إنشاء → عرض → تعديل → إجراءات → حذف.';
}
