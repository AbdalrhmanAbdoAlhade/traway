# Tour Companies (Owner/Staff) — tours

> Generated from the live route table (15 endpoints). Money is USD cents.
> Screen reference: API surface.

## Endpoints

### GET /api/v1/company/tours

- **الغرض:** تنفيذ العملية الموصوفة في الشاشة `API surface` ضمن نطاق الدور الحالي.
- **الدور/الصلاحية:** Authenticated role per folder.
- **الشاشة:** API surface.

| Parameter | In | Type | Required | Notes |
|---|---|---|---|---|
| — | — | — | — | لا توجد parameters في المسار. |
| body | body | object | حسب العملية | نفس حقول النموذج في Postman. |

**Request example**

```http
GET {{base_url}}/api/v1/company/tours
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

### POST /api/v1/company/tours

- **الغرض:** تنفيذ العملية الموصوفة في الشاشة `API surface` ضمن نطاق الدور الحالي.
- **الدور/الصلاحية:** Authenticated role per folder.
- **الشاشة:** API surface.

| Parameter | In | Type | Required | Notes |
|---|---|---|---|---|
| — | — | — | — | لا توجد parameters في المسار. |
| body | body | object | حسب العملية | نفس حقول النموذج في Postman. |

**Request example**

```http
POST {{base_url}}/api/v1/company/tours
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

### DELETE /api/v1/company/tours/{tour}

- **الغرض:** تنفيذ العملية الموصوفة في الشاشة `API surface` ضمن نطاق الدور الحالي.
- **الدور/الصلاحية:** Authenticated role per folder.
- **الشاشة:** API surface.

| Parameter | In | Type | Required | Notes |
|---|---|---|---|---|
| tour | path | integer/string | yes | معرف من الاستجابة السابقة. |
| body | body | object | حسب العملية | نفس حقول النموذج في Postman. |

**Request example**

```http
DELETE {{base_url}}/api/v1/company/tours/{{tour}}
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

### GET /api/v1/company/tours/{tour}

- **الغرض:** تنفيذ العملية الموصوفة في الشاشة `API surface` ضمن نطاق الدور الحالي.
- **الدور/الصلاحية:** Authenticated role per folder.
- **الشاشة:** API surface.

| Parameter | In | Type | Required | Notes |
|---|---|---|---|---|
| tour | path | integer/string | yes | معرف من الاستجابة السابقة. |
| body | body | object | حسب العملية | نفس حقول النموذج في Postman. |

**Request example**

```http
GET {{base_url}}/api/v1/company/tours/{{tour}}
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

### PATCH /api/v1/company/tours/{tour}

- **الغرض:** تنفيذ العملية الموصوفة في الشاشة `API surface` ضمن نطاق الدور الحالي.
- **الدور/الصلاحية:** Authenticated role per folder.
- **الشاشة:** API surface.

| Parameter | In | Type | Required | Notes |
|---|---|---|---|---|
| tour | path | integer/string | yes | معرف من الاستجابة السابقة. |
| body | body | object | حسب العملية | نفس حقول النموذج في Postman. |

**Request example**

```http
PATCH {{base_url}}/api/v1/company/tours/{{tour}}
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

### POST /api/v1/company/tours/{tour}/departures

- **الغرض:** تنفيذ العملية الموصوفة في الشاشة `API surface` ضمن نطاق الدور الحالي.
- **الدور/الصلاحية:** Authenticated role per folder.
- **الشاشة:** API surface.

| Parameter | In | Type | Required | Notes |
|---|---|---|---|---|
| tour | path | integer/string | yes | معرف من الاستجابة السابقة. |
| body | body | object | حسب العملية | نفس حقول النموذج في Postman. |

**Request example**

```http
POST {{base_url}}/api/v1/company/tours/{{tour}}/departures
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

### DELETE /api/v1/company/tours/{tour}/departures/{departure}

- **الغرض:** تنفيذ العملية الموصوفة في الشاشة `API surface` ضمن نطاق الدور الحالي.
- **الدور/الصلاحية:** Authenticated role per folder.
- **الشاشة:** API surface.

| Parameter | In | Type | Required | Notes |
|---|---|---|---|---|
| tour | path | integer/string | yes | معرف من الاستجابة السابقة. |
| departure | path | integer/string | yes | معرف من الاستجابة السابقة. |
| body | body | object | حسب العملية | نفس حقول النموذج في Postman. |

**Request example**

```http
DELETE {{base_url}}/api/v1/company/tours/{{tour}}/departures/{{departure}}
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

### PATCH /api/v1/company/tours/{tour}/departures/{departure}

- **الغرض:** تنفيذ العملية الموصوفة في الشاشة `API surface` ضمن نطاق الدور الحالي.
- **الدور/الصلاحية:** Authenticated role per folder.
- **الشاشة:** API surface.

| Parameter | In | Type | Required | Notes |
|---|---|---|---|---|
| tour | path | integer/string | yes | معرف من الاستجابة السابقة. |
| departure | path | integer/string | yes | معرف من الاستجابة السابقة. |
| body | body | object | حسب العملية | نفس حقول النموذج في Postman. |

**Request example**

```http
PATCH {{base_url}}/api/v1/company/tours/{{tour}}/departures/{{departure}}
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

### PUT /api/v1/company/tours/{tour}/inclusions

- **الغرض:** تنفيذ العملية الموصوفة في الشاشة `API surface` ضمن نطاق الدور الحالي.
- **الدور/الصلاحية:** Authenticated role per folder.
- **الشاشة:** API surface.

| Parameter | In | Type | Required | Notes |
|---|---|---|---|---|
| tour | path | integer/string | yes | معرف من الاستجابة السابقة. |
| body | body | object | حسب العملية | نفس حقول النموذج في Postman. |

**Request example**

```http
PUT {{base_url}}/api/v1/company/tours/{{tour}}/inclusions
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

### PUT /api/v1/company/tours/{tour}/itinerary

- **الغرض:** تنفيذ العملية الموصوفة في الشاشة `API surface` ضمن نطاق الدور الحالي.
- **الدور/الصلاحية:** Authenticated role per folder.
- **الشاشة:** API surface.

| Parameter | In | Type | Required | Notes |
|---|---|---|---|---|
| tour | path | integer/string | yes | معرف من الاستجابة السابقة. |
| body | body | object | حسب العملية | نفس حقول النموذج في Postman. |

**Request example**

```http
PUT {{base_url}}/api/v1/company/tours/{{tour}}/itinerary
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

### POST /api/v1/company/tours/{tour}/media

- **الغرض:** تنفيذ العملية الموصوفة في الشاشة `API surface` ضمن نطاق الدور الحالي.
- **الدور/الصلاحية:** Authenticated role per folder.
- **الشاشة:** API surface.

| Parameter | In | Type | Required | Notes |
|---|---|---|---|---|
| tour | path | integer/string | yes | معرف من الاستجابة السابقة. |
| body | body | object | حسب العملية | نفس حقول النموذج في Postman. |

**Request example**

```http
POST {{base_url}}/api/v1/company/tours/{{tour}}/media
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

### POST /api/v1/company/tours/{tour}/pickup-points

- **الغرض:** تنفيذ العملية الموصوفة في الشاشة `API surface` ضمن نطاق الدور الحالي.
- **الدور/الصلاحية:** Authenticated role per folder.
- **الشاشة:** API surface.

| Parameter | In | Type | Required | Notes |
|---|---|---|---|---|
| tour | path | integer/string | yes | معرف من الاستجابة السابقة. |
| body | body | object | حسب العملية | نفس حقول النموذج في Postman. |

**Request example**

```http
POST {{base_url}}/api/v1/company/tours/{{tour}}/pickup-points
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

### DELETE /api/v1/company/tours/{tour}/pickup-points/{pickupPoint}

- **الغرض:** تنفيذ العملية الموصوفة في الشاشة `API surface` ضمن نطاق الدور الحالي.
- **الدور/الصلاحية:** Authenticated role per folder.
- **الشاشة:** API surface.

| Parameter | In | Type | Required | Notes |
|---|---|---|---|---|
| tour | path | integer/string | yes | معرف من الاستجابة السابقة. |
| pickupPoint | path | integer/string | yes | معرف من الاستجابة السابقة. |
| body | body | object | حسب العملية | نفس حقول النموذج في Postman. |

**Request example**

```http
DELETE {{base_url}}/api/v1/company/tours/{{tour}}/pickup-points/{{pickupPoint}}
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

### PATCH /api/v1/company/tours/{tour}/pickup-points/{pickupPoint}

- **الغرض:** تنفيذ العملية الموصوفة في الشاشة `API surface` ضمن نطاق الدور الحالي.
- **الدور/الصلاحية:** Authenticated role per folder.
- **الشاشة:** API surface.

| Parameter | In | Type | Required | Notes |
|---|---|---|---|---|
| tour | path | integer/string | yes | معرف من الاستجابة السابقة. |
| pickupPoint | path | integer/string | yes | معرف من الاستجابة السابقة. |
| body | body | object | حسب العملية | نفس حقول النموذج في Postman. |

**Request example**

```http
PATCH {{base_url}}/api/v1/company/tours/{{tour}}/pickup-points/{{pickupPoint}}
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

### POST /api/v1/company/tours/{tour}/submit

- **الغرض:** تنفيذ العملية الموصوفة في الشاشة `API surface` ضمن نطاق الدور الحالي.
- **الدور/الصلاحية:** Authenticated role per folder.
- **الشاشة:** API surface.

| Parameter | In | Type | Required | Notes |
|---|---|---|---|---|
| tour | path | integer/string | yes | معرف من الاستجابة السابقة. |
| body | body | object | حسب العملية | نفس حقول النموذج في Postman. |

**Request example**

```http
POST {{base_url}}/api/v1/company/tours/{{tour}}/submit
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
