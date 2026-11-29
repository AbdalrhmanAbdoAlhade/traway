# Public — invitations

> Generated from the live route table (6 endpoints). Money is USD cents.
> Screen reference: API surface.

## Endpoints

### POST /api/v1/invitations/{token}/accept

- **الغرض:** تنفيذ العملية الموصوفة في الشاشة `API surface` ضمن نطاق الدور الحالي.
- **الدور/الصلاحية:** Authenticated role per folder.
- **الشاشة:** API surface.

| Parameter | In | Type | Required | Notes |
|---|---|---|---|---|
| token | path | integer/string | yes | معرف من الاستجابة السابقة. |
| body | body | object | حسب العملية | نفس حقول النموذج في Postman. |

**Request example**

```http
POST {{base_url}}/api/v1/invitations/{{token}}/accept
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

### POST /api/v1/invitations/{token}/decline

- **الغرض:** تنفيذ العملية الموصوفة في الشاشة `API surface` ضمن نطاق الدور الحالي.
- **الدور/الصلاحية:** Authenticated role per folder.
- **الشاشة:** API surface.

| Parameter | In | Type | Required | Notes |
|---|---|---|---|---|
| token | path | integer/string | yes | معرف من الاستجابة السابقة. |
| body | body | object | حسب العملية | نفس حقول النموذج في Postman. |

**Request example**

```http
POST {{base_url}}/api/v1/invitations/{{token}}/decline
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

### GET /api/v1/organizations/{organization}/invitations

- **الغرض:** تنفيذ العملية الموصوفة في الشاشة `API surface` ضمن نطاق الدور الحالي.
- **الدور/الصلاحية:** Authenticated role per folder.
- **الشاشة:** API surface.

| Parameter | In | Type | Required | Notes |
|---|---|---|---|---|
| organization | path | integer/string | yes | معرف من الاستجابة السابقة. |
| body | body | object | حسب العملية | نفس حقول النموذج في Postman. |

**Request example**

```http
GET {{base_url}}/api/v1/organizations/{{organization}}/invitations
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

### POST /api/v1/organizations/{organization}/invitations

- **الغرض:** تنفيذ العملية الموصوفة في الشاشة `API surface` ضمن نطاق الدور الحالي.
- **الدور/الصلاحية:** Authenticated role per folder.
- **الشاشة:** API surface.

| Parameter | In | Type | Required | Notes |
|---|---|---|---|---|
| organization | path | integer/string | yes | معرف من الاستجابة السابقة. |
| body | body | object | حسب العملية | نفس حقول النموذج في Postman. |

**Request example**

```http
POST {{base_url}}/api/v1/organizations/{{organization}}/invitations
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

### DELETE /api/v1/organizations/{organization}/invitations/{invitationId}

- **الغرض:** تنفيذ العملية الموصوفة في الشاشة `API surface` ضمن نطاق الدور الحالي.
- **الدور/الصلاحية:** Authenticated role per folder.
- **الشاشة:** API surface.

| Parameter | In | Type | Required | Notes |
|---|---|---|---|---|
| organization | path | integer/string | yes | معرف من الاستجابة السابقة. |
| invitationId | path | integer/string | yes | معرف من الاستجابة السابقة. |
| body | body | object | حسب العملية | نفس حقول النموذج في Postman. |

**Request example**

```http
DELETE {{base_url}}/api/v1/organizations/{{organization}}/invitations/{{invitationId}}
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

### POST /api/v1/organizations/{organization}/invitations/{invitationId}/resend

- **الغرض:** تنفيذ العملية الموصوفة في الشاشة `API surface` ضمن نطاق الدور الحالي.
- **الدور/الصلاحية:** Authenticated role per folder.
- **الشاشة:** API surface.

| Parameter | In | Type | Required | Notes |
|---|---|---|---|---|
| organization | path | integer/string | yes | معرف من الاستجابة السابقة. |
| invitationId | path | integer/string | yes | معرف من الاستجابة السابقة. |
| body | body | object | حسب العملية | نفس حقول النموذج في Postman. |

**Request example**

```http
POST {{base_url}}/api/v1/organizations/{{organization}}/invitations/{{invitationId}}/resend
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
