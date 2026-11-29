# Public — featured-destinations

> Generated from the live route table (1 endpoint). Money is USD cents.
> Screen reference: Destinations.

## Endpoints

### GET /api/v1/featured-destinations

- **الغرض:** تنفيذ العملية الموصوفة في الشاشة `Destinations` ضمن نطاق الدور الحالي.
- **الدور/الصلاحية:** Authenticated role per folder.
- **الشاشة:** Destinations.

| Parameter | In | Type | Required | Notes |
|---|---|---|---|---|
| — | — | — | — | لا توجد parameters في المسار. |
| region | query | string | no | gulf|europe|asia|islands |
| destination_of_month | query | boolean | no | featured destination |
| has_visa | query | boolean | no | visa available |
| has_esim | query | boolean | no | eSIM available |
| per_page | query | integer | no | 1..100 |
| body | body | object | حسب العملية | نفس حقول النموذج في Postman. |

**Request example**

```http
GET {{base_url}}/api/v1/featured-destinations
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
