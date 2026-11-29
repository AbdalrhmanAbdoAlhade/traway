# Admin — esim-packages

> Generated from the live route table (5 endpoints). Money is USD cents.
> Screen reference: API surface.

## Endpoints

### GET /api/v1/admin/esim-packages

- **الغرض:** تنفيذ العملية الموصوفة في الشاشة `API surface` ضمن نطاق الدور الحالي.
- **الدور/الصلاحية:** platform.esim_catalog.view.
- **الشاشة:** API surface.

| Parameter | In | Type | Required | Notes |
|---|---|---|---|---|
| — | — | — | — | لا توجد parameters في المسار. |
| body | body | object | حسب العملية | نفس حقول النموذج في Postman. |

**Request example**

```http
GET {{base_url}}/api/v1/admin/esim-packages
Authorization: Bearer {{token}}
Accept: application/json
```

**Success example**

```json
{ "data": {}, "meta": {} }
```

**Error example**

```json
{ "code": "validation_error", "message": "The given data was invalid.", "errors": {}, "request_id": "..." }
```

| HTTP | Code | Meaning |
|---|---|---|
| 401 | `unauthenticated` | التوكن غائب أو منتهي. |
| 403 | `forbidden` | الدور لا يملك الصلاحية أو المؤسسة غير نشطة. |
| 404 | `not_found` | المورد غير موجود أو يخص مستأجرًا آخر. |
| 422 | `validation_error` / `business_rule` | حقول غير صحيحة أو قاعدة عمل مرفوضة. |
| 503 | `provider_unavailable` | مزوّد خارجي غير متصل (طيران/دفع/eSIM/رسائل). |

**Business rules:** tenant isolation إجباري؛ المبالغ USD cents؛ لا يتم إنشاء مورد عبر ID من مستأجر آخر؛ العمليات المالية لا تُنفّذ إلا بعد تحقق الحالة.

**Frontend/Mobile notes:** اعرض `request_id` مع أي خطأ، وأعد جلب القائمة بعد أي mutation. استخدم `meta` للـ pagination.

### POST /api/v1/admin/esim-packages

- **الغرض:** تنفيذ العملية الموصوفة في الشاشة `API surface` ضمن نطاق الدور الحالي.
- **الدور/الصلاحية:** platform.esim_catalog.manage.
- **الشاشة:** API surface.

| Parameter | In | Type | Required | Notes |
|---|---|---|---|---|
| — | — | — | — | لا توجد parameters في المسار. |
| body | body | object | حسب العملية | نفس حقول النموذج في Postman. |

**Request example**

```http
POST {{base_url}}/api/v1/admin/esim-packages
Authorization: Bearer {{token}}
Accept: application/json
```

**Success example**

```json
{ "data": {}, "meta": {} }
```

**Error example**

```json
{ "code": "validation_error", "message": "The given data was invalid.", "errors": {}, "request_id": "..." }
```

| HTTP | Code | Meaning |
|---|---|---|
| 401 | `unauthenticated` | التوكن غائب أو منتهي. |
| 403 | `forbidden` | الدور لا يملك الصلاحية أو المؤسسة غير نشطة. |
| 404 | `not_found` | المورد غير موجود أو يخص مستأجرًا آخر. |
| 422 | `validation_error` / `business_rule` | حقول غير صحيحة أو قاعدة عمل مرفوضة. |
| 503 | `provider_unavailable` | مزوّد خارجي غير متصل (طيران/دفع/eSIM/رسائل). |

**Business rules:** tenant isolation إجباري؛ المبالغ USD cents؛ لا يتم إنشاء مورد عبر ID من مستأجر آخر؛ العمليات المالية لا تُنفّذ إلا بعد تحقق الحالة.

**Frontend/Mobile notes:** اعرض `request_id` مع أي خطأ، وأعد جلب القائمة بعد أي mutation. استخدم `meta` للـ pagination.

### PATCH /api/v1/admin/esim-packages/{package}

- **الغرض:** تنفيذ العملية الموصوفة في الشاشة `API surface` ضمن نطاق الدور الحالي.
- **الدور/الصلاحية:** platform.esim_catalog.manage.
- **الشاشة:** API surface.

| Parameter | In | Type | Required | Notes |
|---|---|---|---|---|
| package | path | integer/string | yes | معرف من الاستجابة السابقة. |
| body | body | object | حسب العملية | نفس حقول النموذج في Postman. |

**Request example**

```http
PATCH {{base_url}}/api/v1/admin/esim-packages/{{package}}
Authorization: Bearer {{token}}
Accept: application/json
```

**Success example**

```json
{ "data": {}, "meta": {} }
```

**Error example**

```json
{ "code": "validation_error", "message": "The given data was invalid.", "errors": {}, "request_id": "..." }
```

| HTTP | Code | Meaning |
|---|---|---|
| 401 | `unauthenticated` | التوكن غائب أو منتهي. |
| 403 | `forbidden` | الدور لا يملك الصلاحية أو المؤسسة غير نشطة. |
| 404 | `not_found` | المورد غير موجود أو يخص مستأجرًا آخر. |
| 422 | `validation_error` / `business_rule` | حقول غير صحيحة أو قاعدة عمل مرفوضة. |
| 503 | `provider_unavailable` | مزوّد خارجي غير متصل (طيران/دفع/eSIM/رسائل). |

**Business rules:** tenant isolation إجباري؛ المبالغ USD cents؛ لا يتم إنشاء مورد عبر ID من مستأجر آخر؛ العمليات المالية لا تُنفّذ إلا بعد تحقق الحالة.

**Frontend/Mobile notes:** اعرض `request_id` مع أي خطأ، وأعد جلب القائمة بعد أي mutation. استخدم `meta` للـ pagination.

### POST /api/v1/admin/esim-packages/{package}/deactivate

- **الغرض:** تنفيذ العملية الموصوفة في الشاشة `API surface` ضمن نطاق الدور الحالي.
- **الدور/الصلاحية:** platform.esim_catalog.manage.
- **الشاشة:** API surface.

| Parameter | In | Type | Required | Notes |
|---|---|---|---|---|
| package | path | integer/string | yes | معرف من الاستجابة السابقة. |
| body | body | object | حسب العملية | نفس حقول النموذج في Postman. |

**Request example**

```http
POST {{base_url}}/api/v1/admin/esim-packages/{{package}}/deactivate
Authorization: Bearer {{token}}
Accept: application/json
```

**Success example**

```json
{ "data": {}, "meta": {} }
```

**Error example**

```json
{ "code": "validation_error", "message": "The given data was invalid.", "errors": {}, "request_id": "..." }
```

| HTTP | Code | Meaning |
|---|---|---|
| 401 | `unauthenticated` | التوكن غائب أو منتهي. |
| 403 | `forbidden` | الدور لا يملك الصلاحية أو المؤسسة غير نشطة. |
| 404 | `not_found` | المورد غير موجود أو يخص مستأجرًا آخر. |
| 422 | `validation_error` / `business_rule` | حقول غير صحيحة أو قاعدة عمل مرفوضة. |
| 503 | `provider_unavailable` | مزوّد خارجي غير متصل (طيران/دفع/eSIM/رسائل). |

**Business rules:** tenant isolation إجباري؛ المبالغ USD cents؛ لا يتم إنشاء مورد عبر ID من مستأجر آخر؛ العمليات المالية لا تُنفّذ إلا بعد تحقق الحالة.

**Frontend/Mobile notes:** اعرض `request_id` مع أي خطأ، وأعد جلب القائمة بعد أي mutation. استخدم `meta` للـ pagination.

### POST /api/v1/admin/esim-packages/sync

- **الغرض:** تنفيذ العملية الموصوفة في الشاشة `API surface` ضمن نطاق الدور الحالي.
- **الدور/الصلاحية:** platform.esim_catalog.sync.
- **الشاشة:** API surface.

| Parameter | In | Type | Required | Notes |
|---|---|---|---|---|
| — | — | — | — | لا توجد parameters في المسار. |
| body | body | object | حسب العملية | نفس حقول النموذج في Postman. |

**Request example**

```http
POST {{base_url}}/api/v1/admin/esim-packages/sync
Authorization: Bearer {{token}}
Accept: application/json
```

**Success example**

```json
{ "data": {}, "meta": {} }
```

**Error example**

```json
{ "code": "validation_error", "message": "The given data was invalid.", "errors": {}, "request_id": "..." }
```

| HTTP | Code | Meaning |
|---|---|---|
| 401 | `unauthenticated` | التوكن غائب أو منتهي. |
| 403 | `forbidden` | الدور لا يملك الصلاحية أو المؤسسة غير نشطة. |
| 404 | `not_found` | المورد غير موجود أو يخص مستأجرًا آخر. |
| 422 | `validation_error` / `business_rule` | حقول غير صحيحة أو قاعدة عمل مرفوضة. |
| 503 | `provider_unavailable` | مزوّد خارجي غير متصل (طيران/دفع/eSIM/رسائل). |

**Business rules:** tenant isolation إجباري؛ المبالغ USD cents؛ لا يتم إنشاء مورد عبر ID من مستأجر آخر؛ العمليات المالية لا تُنفّذ إلا بعد تحقق الحالة.

**Frontend/Mobile notes:** اعرض `request_id` مع أي خطأ، وأعد جلب القائمة بعد أي mutation. استخدم `meta` للـ pagination.
