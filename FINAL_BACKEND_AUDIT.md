# FINAL BACKEND COMPLETION AUDIT — Traway

> تاريخ المراجعة: 2026-11-29 (Backend Lock — النواقص والتعارضات)
>
> **ملخص الإقفال:** 356 route إجمالًا / **351 API** (+52 عن خط الأساس)؛ **47 migration** ناجحة على SQLite مؤقتة فقط؛ **138 اختبارًا ناجحًا / 407 assertions** (منها اختبارات جديدة للإدارة/الأدوار/الدعم/المحتوى/تقارير الفندق/إشعارات المؤسسة)؛ **6 Jobs**؛ **10 أحداث**؛ Postman **351/351** عبر `docs/postman/verify.cjs`؛ API docs في `docs/api/`.
> **لم يُنفذ:** أي migrate على MySQL (1045)، وأي request فعلي في Postman، وأي اختبار لمزوّد خارجي. التفاصيل في `docs/OPEN-ITEMS.md`.
> الأقسام التالية محفوظة كتاريخ سابق للجولة؛ الأرقام أعلاه هي الحالية.
> النطاق: **الباك إند فقط** — Laravel 13.43 / PHP 8.5 / API v1 في `D:\traway-main`.
> التصميمات والواجهات خارج نطاق هذه المهمة بقرار المالك، ولم تُعد مانعًا للباك إند.
> القيود الملتزم بها: لا PHPUnit/Pest، لا Postman، لا migrations على قاعدة المشروع، لا أوامر مدمرة، ولا تكاملات وهمية.

## 0. الحكم النهائي

**الباك إند الداخلي مكتمل وظيفيًا، لكن «Backend Complete» النهائي لا يُعلن بعد** لسببين لا يمكن حلهما من داخل الكود:

1. **MySQL 8.4 غير متحقق**: `php artisan migrate:status` ما زال يفشل بـ`SQLSTATE[HY000] [1045] Access denied for user 'traway'@'localhost'`. لذلك لم تُطبَّق migrations الجديدة ولم تُقارن الجداول والفهارس فعليًا.
2. **التكاملات الخارجية بلا مزوّدين ومفاتيح**: الدفع، eSIM، الطيران، التحويل البنكي، SMTP/SMS، وPush. لا يجوز اعتبار أي منها مكتملًا دون عقد وبيانات اتصال.

ما تم إنجازه في هذه الجولة: مراجعة/نشر الجولات، إنشاء الشريك يدويًا، خدمات/دول الشريك، كوبونات المنصة، Customer 360، التقرير الضريبي، سياسة الاسترداد، Tour inclusions، كاش عروض الطيران، و10 Events و10 Listeners و6 Jobs. التفاصيل في القسم 3.

---

## 1. الأدلة التي شُغّلت

| الفحص | النتيجة |
|---|---|
| `php -l` على كل ملفات `app/` و`routes/` وmigrations | **0 أخطاء** |
| `php artisan route:list` | **299 مسارًا إجمالًا، 294 تحت `/api/`** |
| `php artisan event:list` | **10 أحداث تطبيقية، 10 Listeners** |
| تحميل الحاويات (Controllers/Services/Jobs) | **17/17 ناجح** |
| `php artisan migrate:status` | **فشل 1045 Access denied** |
| `php artisan schedule:list` | **فشل 1045** عند `cache_locks` |
| Migrations على SQLite مؤقتة | **نجحت كل الـ44 migration**، بما فيها الثلاث الجديدة |
| `schedule:list` على SQLite + cache array | **6 Jobs** بالتكرارات المطلوبة |
| PHPUnit / Pest / Postman | لم تُشغَّل بقرار المالك |
| التصميمات | خارج النطاق بقرار المالك |

> `route:list` و`event:list` و`php -l` لا تثبت سلوك HTTP أو صحة البيانات على MySQL. لا يوجد ادعاء بذلك.

---

## 2. حالة الموديولات الثمانية

| # | الموديول | الحالة | الدليل |
|---|---|---|---|
| 1 | Admin Dashboard | **مكتمل داخليًا** | Overview، حجوزات، مالية، تسويات، دفعات، استردادات، أدوار، عملاء، تأشيرات، eSIM، مستندات شركاء، حذف حسابات، مراجعات، شركاء مع إنشاء/عمولة/تعليق/خدمات/دول، مراجعة ونشر الجولات، كوبونات، Customer 360، تقرير ضريبي. |
| 2 | Customer Application | **مكتمل داخليًا** | Auth/OTP/Social، كتالوج وبحث، Checkout، حجوزات/إلغاء/استرداد، دفع، مسافرون/مستندات/أجهزة، وسائل دفع، مفضلة، مراجعات، إشعارات، تأشيرات، eSIM، قائمة رحلات. ينتظر مزوّد الدفع والطيران. |
| 3 | Visa | **مكتمل داخليًا** | عروض ومستنداتها، طلبات، رفع/حذف/إلغاء، مراجعة مستندات وتنزيل، قرار إدارة، مكتب شركة. كل شركة تعالج عبر عروضها وبلدها. لا مزوّد خارجي مطلوب. |
| 4 | eSIM | **داخليًا جاهز، خارجيًا محجوب** | كتالوج، إصدار يدوي بعد دفع مؤكد، عرض العميل. `SyncEsimPackagesJob` موجود لكنه يسجل تخطيًا صريحًا دون مزوّد. |
| 5 | Flights | **محجوب خارجيًا** | البحث 503 صادق، لا إنشاء حجز. أُضيف `flight_offers_cache` و`ExpireFlightOffersJob`، لكن لا مزوّد بحث/حجز. |
| 6 | Events & Jobs | **مكتمل** | 10 أحداث و10 Listeners و6 Jobs + scheduler. |
| 7 | Navigation / Notifications / Global Search | **مكتمل داخليًا** | Bootstrap، إشعارات CRUD/عدّاد/قراءة الكل، بحث موحّد، `flight_search_available=false`. Push/Realtime خارجي. |
| 8 | Auth / Organizations / Company / Finance | **مكتمل داخليًا** | Sanctum/OTP/Social، مؤسسات، عضويات، أدوار، مستندات، بوابة شركة، مالية وتسويات. ينتظر مزوّد الدفع/البنك وMySQL. |

---

## 3. ما أُنجز في هذه الجولة

### 3.1 الجولات (D21)

- `Admin\TourController` + `TourReviewService`:
  - `GET /admin/tours`، `GET /admin/tours/{tour}`.
  - `POST /admin/tours/{tour}/approve` و`reject`.
  - `POST /admin/tours/{tour}/publish` و`unpublish`.
- صلاحيات جديدة: `platform.tours.view/review/publish` مع migration idempotent وseeders.
- `TourService::submitForReview` يطلق `TourSubmittedForReview` ويُشعر موظفي المنصة.
- الموافقة تنشر وتضبط `published_at/reviewed_*`، والرفض يسجل السبب ويُشعر الشركة.
- إضافة `tour_inclusions` (نموذج/جدول/علاقة) و`PUT /company/tours/{tour}/inclusions`.
- `TourResource` يعرض `rejection_reason/submitted_at/reviewed_at/organization/inclusions`.

### 3.2 الشركاء (D08/D10)

- `POST /admin/partners` لإنشاء شريك يدويًا عبر نفس مسار تفعيل طلبات الانضمام (المالك يختار كلمة المرور).
- `PUT /admin/partners/{organization}/services` لخدمات العقد (`tours`, `visa_processing`, `hotel_packages`).
- `PUT /admin/partners/{organization}/visa-countries` لدول التأشيرات المسموحة.
- جداول `organization_services` و`organization_visa_countries`، وعلاقات `Organization`.
- إشعار تفعيل للشريك عند الإنشاء اليدوي (`PartnerInvited`).

### 3.3 الكوبونات والإدارة

- `Admin\CouponController`: عرض/إنشاء/تعديل/تعطيل كوبونات المنصة.
- تحقق من النسبة (≤10000bp)، النطاق الزمني، حدود الاستخدام، ونطاق الخدمة.
- `GET /admin/customers/{user}`: Customer 360 (حجوزات، مدفوعات، استردادات، تأشيرات، عضويات).
- `GET /admin/finance/tax-report`: إجمالي محصل، ضرائب، رسوم، عمولات، استردادات، وصافي.

### 3.4 سياسة الاسترداد

- `RefundService::isPolicyRefundEligible()`:
  - `non_refundable` → لا استرداد تلقائي.
  - `free_until_deadline` → يستخدم `free_cancellation_hours_before` للغرفة، وإلا `REFUND_HOTEL_CUTOFF_HOURS` (افتراضي 72).
- `BookingService::cancel` لا يلغي الحجز بسبب رفض الاسترداد؛ يلغي ويترك الاسترداد اليدوي/الاستثناء للمالية.
- الاستثناء اليدوي (`manual_exception`) يبقى متاحًا بقرار المالية.

### 3.5 Events / Listeners / Jobs

**الأحداث (10):**
`MemberInvited`, `OrganizationApplicationApproved`, `PartnerInvited`, `BookingConfirmed`, `BookingCancelled`, `PaymentCaptured`, `RefundProcessed`, `VisaDocumentRejected`, `TourSubmittedForReview`, `SettlementTransferred`.

**Listeners (10):**
إشعار تفعيل الطلب/الشريك، تأكيد الحجز، تحرير المخزون، تسجيل البيع في الدفتر، إشعار الاسترداد، رفض مستند التأشيرة، إشعار مراجعة الجولة، وإشعار تحويل المستحقات.

**Jobs (6):**
`GenerateSettlementsJob`, `NotifyExpiringDocumentsJob`, `SyncEsimPackagesJob`, `ProcessAccountDeletionsJob`, `ExpireFlightOffersJob`, `ReleaseUnpaidBookingsJob`.

**Scheduler:**
`twiceMonthly(1,16,02:00)` للتسويات، كل 5 دقائق للحجوزات غير المدفوعة، كل 15 دقيقة لكاش الطيران، كل ساعة لمزامنة eSIM، يوميًا 03:00 للمستندات، ويوميًا 02:15 لحذف الحسابات. الأوامر القديمة تبقى للاستخدام اليدوي.

### 3.6 إصلاحات سابقة محفوظة

- Webhook بلا معرّف لا يطابق أول سجل.
- رسوم gateway المتأخرة تُسجل مرة واحدة.
- استرداد المزوّد بمرجع فارغ مرفوض.
- طلب الانضمام العام + throttle، وتسجيل الدخول/التفعيل.
- إغلاق المؤسسة بصلاحية `close`.
- تنزيل مستندات التأشيرة، CRUD مستندات العروض، مكتب تأشيرات الشركة.
- إعادة فحص أهلية الصرف عند الموافقة/بدء المعالجة.

---

## 4. النواقص المتبقية

### 4.1 حرجة / لا يمكن إغلاقها من الكود

| # | النقص | السبب |
|---|---|---|
| B1 | **MySQL 8.4 schema غير متحقق** | 1045 Access denied؛ لا `migrate:status` ولا مقارنة فعلية. |
| B2 | **مزوّد الدفع** | `NullPaymentGateway` فقط؛ لا مفاتيح/عقد/webhooks حقيقية. |
| B3 | **مزوّد eSIM** | الإصدار يدوي؛ `SyncEsimPackagesJob` يسجل تخطيًا صريحًا. |
| B4 | **مزوّد الطيران** | البحث 503؛ لا حجز/عروض حقيقية. |
| B5 | **التحويل البنكي** | يدوي بمرجع/إيصال؛ لا تكامل بنكي. |
| B6 | **SMTP/SMS/Push** | إعدادات الإنتاج ومزوّدو الخدمة غير متاحين. |

### 4.2 وظائف مؤجلة بقرار خارجي

- **حجز الطيران**: البنية (كاش/تنظيف) موجودة، لكن لا flow بحث→اختيار→حجز→دفع دون مزوّد.
- **eSIM margin endpoint مستقل**: `markup_bp` على الباقة يكفي حاليًا؛ قرار تجاري.
- **فرض `organization_services` على الكتالوج**: البيانات تُدار وتُتحقق، لكن تقييد كل كتالوج حسب الخدمة يحتاج قرارًا لأن الأنواع الحالية (`company/hotel/service_provider`) تغطي أغلب الحالات.
- ~~مستخدم System actor~~: أُصلح؛ عمليات webhook الفاشلة تُسجل بـ`actor=null` بدل نسبة الخطأ لأول مستخدم.

### 4.3 اختبارات وتوثيق

- لا PHPUnit/Pest ولا Postman ولا Feature tests — بقرار المالك حتى إكمال الباك إند.
- لا migrations على قاعدة المشروع، ولا seeders جديدة مطبقة.
- `schedule:list` غير قابل للتحقق بسبب MySQL 1045.

---

## 5. قاعدة البيانات

### الحالة
- **41 migration سابقة + 3 migrations جديدة**:
  - `2026_11_28_100000_complete_tour_and_flight_tables`
  - `2026_11_28_100100_add_tour_review_permissions`
  - `2026_11_28_100200_add_organization_scope_tables`
- الجديدة **additive فقط**، لكنها **غير مطبقة** على MySQL.
- لا يمكن الجزم بتوافق MySQL 8.4 أو نجاح الفهارس/المفاتيح الأجنبية.

### جداول جديدة
- `tour_inclusions`: `tour_id`, `label` JSON, `is_included`, `sort_order`.
- `flight_offers_cache`: `search_hash` unique, `payload` JSON, `expires_at`.
- `organization_services`: `organization_id`, `service` unique معًا.
- `organization_visa_countries`: `organization_id`, `country_id` unique معًا.

### مخاطر MySQL المحددة
1. **`settlements` القديم**: migration التسويات ينشئ `settlement_periods` دائمًا؛ افحص الجدولين وعدد الصفوف قبل migrate.
2. **unique indexes** في `000002/000003` قد تفشل مع بيانات قديمة مكررة؛ الكود يبتلع الاستثناء.
3. **`renameColumn`** يحتاج تحققًا على 8.4.
4. **JSON/charset/collation** غير محققين.
5. الجداول الجديدة قد تفشل إذا كانت أسماء موجودة بصيغة مختلفة؛ الـmigration يستخدم `hasTable` لكنه لا يدمج بيانات.

### أوامر آمنة بعد تصحيح الاعتماد وBackup

```bash
mysqldump --single-transaction --routines --triggers --events \
  -h 127.0.0.1 -u <user> -p traway > traway_backup_$(date +%F_%H%M).sql

php artisan migrate:status
php artisan migrate --pretend

mysql -h 127.0.0.1 -u <user> -p traway -e "
SELECT table_name, table_rows FROM information_schema.tables
WHERE table_schema = DATABASE()
AND table_name IN ('settlements','settlement_periods','settlement_items',
'partner_ledger_entries','payments','refunds','tour_inclusions',
'flight_offers_cache','organization_services','organization_visa_countries');
"

# بعد مراجعة النتائج فقط
php artisan migrate --force
```

> لا `migrate:fresh` ولا `db:wipe` على staging.

---

## 6. التكاملات الخارجية

| الوظيفة | الحالة | المطلوب |
|---|---|---|
| الدفع | Null gateway + تسجيل يدوي | مزوّد، مفاتيح، تنفيذ `PaymentGateway`، webhooks |
| الاسترداد | يدوي/مرجعي | Gateway refund + webhook |
| eSIM | إصدار يدوي | مزوّد، مزامنة، إصدار/تفعيل |
| الطيران | 503 | مزوّد بحث/حجز + تفعيل الكاش |
| البنك | يدوي | مزوّد تحويل/تكامل بنكي |
| البريد | Mail configured | SMTP إنتاج وقوالب |
| SMS | OTP service | مزوّد SMS |
| Push | غير موجود | FCM/APNs |

---

## 7. قرارات تجارية مطلوبة

1. مزوّد الدفع والاسترداد، والعملة/الرسوم.
2. مزوّد eSIM ونطاق المزامنة والهامش.
3. مزوّد الطيران ونطاق الحجز.
4. مزوّد التحويل البنكي.
5. هل `organization_services` يجب أن يقيّد الكتالوج أم يبقى بيانات عقد؟
7. سياسة الاسترداد: هل 72 ساعة كافية، ومن يتحمل رسوم البوابة؟
8. إبقاء `/api/hotel/*` خارج العقد أم إضافة Alias للواجهة.

---

## 8. ما يمنع إعلان Backend Complete

- [ ] تصحيح بيانات MySQL، Backup، ثم `migrate:status` و`migrate --pretend` و`migrate`.
- [ ] التحقق من الجداول والفهارس والبيانات القديمة على MySQL 8.4.
- [ ] مزوّد دفع حقيقي + webhook مُختبر.
- [ ] مزوّد eSIM ومزامنة/إصدار حقيقي.
- [ ] مزوّد طيران/حجز أو قرار نهائي بإبقائه خارج النطاق.
- [ ] مزوّد تحويل بنكي أو اعتماد يدوي رسمي.
- [ ] SMTP/SMS/Push في staging.
- [ ] Queue worker + scheduler + cron.
- [ ] اختبارات Feature/HTTP للعزل والصلاحيات والمالية (بعد اكتمال الباك إند).
- [ ] Postman Collection والتوثيق (بعد Backend Complete).

---

## 9. الملفات الرئيسية المضافة/المعدلة

- `app/Http/Controllers/Api/V1/Admin/TourController.php`
- `app/Services/Admin/TourReviewService.php`
- `app/Http/Controllers/Api/V1/Admin/PartnerController.php`
- `app/Http/Controllers/Api/V1/Admin/CouponController.php`
- `app/Http/Controllers/Api/V1/Admin/CustomerController.php`
- `app/Http/Controllers/Api/V1/Admin/FinanceReportController.php`
- `app/Http/Controllers/Api/V1/Company/TourController.php`
- `app/Models/TourInclusion.php`, `app/Models/FlightOfferCache.php`
- `app/Models/OrganizationService.php`, `app/Models/Country.php`
- `app/Events/**`, `app/Listeners/**`, `app/Jobs/**`
- `app/Services/Finance/RefundService.php`
- `app/Services/Organization/OrganizationService.php`
- `app/Services/Organization/OrganizationApplicationService.php`
- `database/migrations/2026_11_28_1000*.php`
- `routes/api.php`, `routes/console.php`

---

## 10. الملحق — جرد كل الـ Endpoints

> مُولّد آليًا من `php artisan route:list --json`: **299 مسارًا** (294 API). Access يعرض صلاحية المنصة أو `tenant` أو `auth` أو `public`.

| Method | Endpoint | Access |
|---|---|---|
| GET | `/` | public |

### api/v1/admin

| Method | Endpoint | Access |
|---|---|---|
| GET | `/api/v1/admin/bookings` | platform:platform.bookings.view |
| GET | `/api/v1/admin/bookings-export` | platform:platform.bookings.export |
| GET | `/api/v1/admin/bookings/{booking}` | platform:platform.bookings.view |
| GET | `/api/v1/admin/coupons` | platform:platform.coupons.view |
| POST | `/api/v1/admin/coupons` | platform:platform.coupons.manage |
| GET | `/api/v1/admin/coupons/{coupon}` | platform:platform.coupons.view |
| PATCH | `/api/v1/admin/coupons/{coupon}` | platform:platform.coupons.manage |
| POST | `/api/v1/admin/coupons/{coupon}/deactivate` | platform:platform.coupons.manage |
| GET | `/api/v1/admin/customers/{user}` | platform:platform.customers.view |
| GET | `/api/v1/admin/deletion-requests` | platform:platform.deletion_requests.view |
| GET | `/api/v1/admin/deletion-requests/{deletionRequest}` | platform:platform.deletion_requests.view |
| POST | `/api/v1/admin/deletion-requests/{deletionRequest}/cancel` | platform:platform.deletion_requests.process |
| POST | `/api/v1/admin/deletion-requests/{deletionRequest}/process` | platform:platform.deletion_requests.process |
| GET | `/api/v1/admin/esim-orders` | platform:platform.esim_catalog.view |
| GET | `/api/v1/admin/esim-orders/{order}` | platform:platform.esim_catalog.view |
| POST | `/api/v1/admin/esim-orders/{order}/issue` | platform:platform.esim_catalog.manage |
| GET | `/api/v1/admin/esim-packages` | platform:platform.esim_catalog.view |
| POST | `/api/v1/admin/esim-packages` | platform:platform.esim_catalog.manage |
| POST | `/api/v1/admin/esim-packages/sync` | platform:platform.esim_catalog.sync |
| PATCH | `/api/v1/admin/esim-packages/{package}` | platform:platform.esim_catalog.manage |
| POST | `/api/v1/admin/esim-packages/{package}/deactivate` | platform:platform.esim_catalog.manage |
| GET | `/api/v1/admin/finance/tax-report` | platform:platform.finance.view |
| GET | `/api/v1/admin/organizations/{organization}/documents` | platform:platform.partner_requests.view |
| GET | `/api/v1/admin/organizations/{organization}/documents/{document}/download` | platform:platform.partner_requests.view |
| POST | `/api/v1/admin/organizations/{organization}/documents/{document}/verify` | platform:platform.partner_requests.review |
| GET | `/api/v1/admin/overview` | platform:platform.overview.view |
| GET | `/api/v1/admin/partners` | platform:platform.partners.view |
| POST | `/api/v1/admin/partners` | platform:platform.partners.create |
| GET | `/api/v1/admin/partners/{organization}` | platform:platform.partners.view |
| PATCH | `/api/v1/admin/partners/{organization}/commission` | platform:platform.partners.update |
| POST | `/api/v1/admin/partners/{organization}/reinstate` | platform:platform.partners.suspend |
| PUT | `/api/v1/admin/partners/{organization}/services` | platform:platform.partners.update |
| POST | `/api/v1/admin/partners/{organization}/suspend` | platform:platform.partners.suspend |
| PUT | `/api/v1/admin/partners/{organization}/visa-countries` | platform:platform.partners.update |
| GET | `/api/v1/admin/payments` | platform:platform.finance.view |
| GET | `/api/v1/admin/payments/{payment}` | platform:platform.finance.view |
| POST | `/api/v1/admin/payments/{payment}/capture` | platform:platform.finance.settlements.execute |
| POST | `/api/v1/admin/payments/{payment}/fail` | platform:platform.finance.settlements.execute |
| GET | `/api/v1/admin/payouts` | platform:platform.finance.view |
| GET | `/api/v1/admin/payouts/kpis` | platform:platform.finance.view |
| GET | `/api/v1/admin/payouts/{payout}` | platform:platform.finance.view |
| POST | `/api/v1/admin/payouts/{payout}/approve` | platform:platform.finance.settlements.execute |
| POST | `/api/v1/admin/payouts/{payout}/cancel` | platform:platform.finance.settlements.execute |
| POST | `/api/v1/admin/payouts/{payout}/failed` | platform:platform.finance.settlements.execute |
| POST | `/api/v1/admin/payouts/{payout}/processing` | platform:platform.finance.settlements.execute |
| POST | `/api/v1/admin/payouts/{payout}/reject` | platform:platform.finance.settlements.execute |
| POST | `/api/v1/admin/payouts/{payout}/transferred` | platform:platform.finance.settlements.execute |
| GET | `/api/v1/admin/permissions` | platform:platform.roles.view |
| GET | `/api/v1/admin/refunds` | platform:platform.finance.view |
| GET | `/api/v1/admin/refunds/{refund}` | platform:platform.finance.view |
| POST | `/api/v1/admin/refunds/{refund}/approve` | platform:platform.finance.settlements.execute |
| POST | `/api/v1/admin/refunds/{refund}/cancel` | platform:platform.finance.settlements.execute |
| POST | `/api/v1/admin/refunds/{refund}/complete` | platform:platform.finance.settlements.execute |
| POST | `/api/v1/admin/refunds/{refund}/fail` | platform:platform.finance.settlements.execute |
| POST | `/api/v1/admin/refunds/{refund}/processing` | platform:platform.finance.settlements.execute |
| POST | `/api/v1/admin/refunds/{refund}/reject` | platform:platform.finance.settlements.execute |
| GET | `/api/v1/admin/reviews` | platform:platform.reviews.view |
| DELETE | `/api/v1/admin/reviews/{review}` | platform:platform.reviews.manage |
| POST | `/api/v1/admin/reviews/{review}/publish` | platform:platform.reviews.manage |
| POST | `/api/v1/admin/reviews/{review}/reject` | platform:platform.reviews.manage |
| GET | `/api/v1/admin/roles` | platform:platform.roles.view |
| POST | `/api/v1/admin/roles` | platform:platform.roles.manage |
| GET | `/api/v1/admin/roles/{role}` | platform:platform.roles.view |
| PATCH | `/api/v1/admin/roles/{role}` | platform:platform.roles.manage |
| DELETE | `/api/v1/admin/roles/{role}` | platform:platform.roles.manage |
| PUT | `/api/v1/admin/roles/{role}/permissions` | platform:platform.roles.manage |
| GET | `/api/v1/admin/settlements` | platform:platform.finance.view |
| POST | `/api/v1/admin/settlements/compute` | platform:platform.finance.settlements.execute |
| GET | `/api/v1/admin/settlements/export` | platform:platform.finance.view |
| GET | `/api/v1/admin/settlements/kpis` | platform:platform.finance.view |
| GET | `/api/v1/admin/settlements/{settlement}` | platform:platform.finance.view |
| POST | `/api/v1/admin/settlements/{settlement}/failed` | platform:platform.finance.settlements.execute |
| POST | `/api/v1/admin/settlements/{settlement}/recompute` | platform:platform.finance.settlements.execute |
| POST | `/api/v1/admin/settlements/{settlement}/submit` | platform:platform.finance.settlements.execute |
| POST | `/api/v1/admin/settlements/{settlement}/transferred` | platform:platform.finance.settlements.execute |
| GET | `/api/v1/admin/tours` | platform:platform.tours.view |
| GET | `/api/v1/admin/tours/{tour}` | platform:platform.tours.view |
| POST | `/api/v1/admin/tours/{tour}/approve` | platform:platform.tours.review |
| POST | `/api/v1/admin/tours/{tour}/publish` | platform:platform.tours.publish |
| POST | `/api/v1/admin/tours/{tour}/reject` | platform:platform.tours.review |
| POST | `/api/v1/admin/tours/{tour}/unpublish` | platform:platform.tours.publish |
| GET | `/api/v1/admin/users` | platform:platform.customers.view |
| POST | `/api/v1/admin/users` | platform:platform.customers.update |
| GET | `/api/v1/admin/users/{user}` | platform:platform.customers.view |
| PATCH | `/api/v1/admin/users/{user}` | platform:platform.customers.update |
| POST | `/api/v1/admin/users/{user}/activate` | platform:platform.customers.update |
| POST | `/api/v1/admin/users/{user}/block` | platform:platform.customers.block |
| POST | `/api/v1/admin/users/{user}/role` | platform:platform.roles.assign |
| POST | `/api/v1/admin/users/{user}/suspend` | platform:platform.customers.block |
| GET | `/api/v1/admin/visa-applications` | platform:platform.visa_requests.view |
| GET | `/api/v1/admin/visa-applications/{application}` | platform:platform.visa_requests.view |
| POST | `/api/v1/admin/visa-applications/{application}/approve` | platform:platform.visa_requests.decide |
| POST | `/api/v1/admin/visa-applications/{application}/assign` | platform:platform.visa_requests.assign |
| GET | `/api/v1/admin/visa-applications/{application}/documents/{document}/download` | platform:platform.visa_requests.review |
| POST | `/api/v1/admin/visa-applications/{application}/documents/{document}/review` | platform:platform.visa_requests.review |
| POST | `/api/v1/admin/visa-applications/{application}/processing` | platform:platform.visa_requests.review |
| POST | `/api/v1/admin/visa-applications/{application}/reject` | platform:platform.visa_requests.decide |
| POST | `/api/v1/admin/visa-applications/{application}/request-documents` | platform:platform.visa_requests.review |
| POST | `/api/v1/admin/visa-applications/{application}/review` | platform:platform.visa_requests.review |
| GET | `/api/v1/admin/visa-offerings` | platform:platform.visa_catalog.view |
| POST | `/api/v1/admin/visa-offerings` | platform:platform.visa_catalog.manage |
| GET | `/api/v1/admin/visa-offerings/{offering}` | platform:platform.visa_catalog.view |
| PATCH | `/api/v1/admin/visa-offerings/{offering}` | platform:platform.visa_catalog.manage |
| POST | `/api/v1/admin/visa-offerings/{offering}/deactivate` | platform:platform.visa_catalog.manage |
| POST | `/api/v1/admin/visa-offerings/{offering}/documents` | platform:platform.visa_catalog.manage |
| PATCH | `/api/v1/admin/visa-offerings/{offering}/documents/{document}` | platform:platform.visa_catalog.manage |
| DELETE | `/api/v1/admin/visa-offerings/{offering}/documents/{document}` | platform:platform.visa_catalog.manage |

### api/v1/auth

| Method | Endpoint | Access |
|---|---|---|
| POST | `/api/v1/auth/email/send` | auth |
| POST | `/api/v1/auth/email/verify` | auth |
| POST | `/api/v1/auth/login` | public |
| POST | `/api/v1/auth/logout` | auth |
| GET | `/api/v1/auth/me` | auth |
| POST | `/api/v1/auth/password/forgot` | public |
| POST | `/api/v1/auth/password/reset` | public |
| POST | `/api/v1/auth/phone/send` | auth |
| POST | `/api/v1/auth/phone/verify` | auth |
| POST | `/api/v1/auth/register` | public |
| GET | `/api/v1/auth/social/{provider}/callback` | public |
| GET | `/api/v1/auth/social/{provider}/redirect` | public |
| POST | `/api/v1/auth/switch-organization` | auth |

### api/v1/bookings

| Method | Endpoint | Access |
|---|---|---|
| GET | `/api/v1/bookings` | auth |
| GET | `/api/v1/bookings/{booking}` | auth |
| POST | `/api/v1/bookings/{booking}/cancel` | auth |
| POST | `/api/v1/bookings/{booking}/payments` | auth |
| GET | `/api/v1/bookings/{booking}/refunds` | auth |
| POST | `/api/v1/bookings/{booking}/refunds` | auth |

### api/v1/checkout-sessions

| Method | Endpoint | Access |
|---|---|---|
| GET | `/api/v1/checkout-sessions` | auth |
| POST | `/api/v1/checkout-sessions` | auth |
| GET | `/api/v1/checkout-sessions/{checkout}` | auth |
| POST | `/api/v1/checkout-sessions/{checkout}/abandon` | auth |
| POST | `/api/v1/checkout-sessions/{checkout}/accept-price` | auth |
| POST | `/api/v1/checkout-sessions/{checkout}/revalidate` | auth |
| POST | `/api/v1/checkout-sessions/{checkout}/start` | auth |

### api/v1/company

| Method | Endpoint | Access |
|---|---|---|
| GET | `/api/v1/company/bookings` | auth |
| GET | `/api/v1/company/bookings/export` | auth |
| GET | `/api/v1/company/bookings/{booking}` | auth |
| POST | `/api/v1/company/bookings/{booking}/cancel` | auth |
| GET | `/api/v1/company/dashboard` | auth |
| GET | `/api/v1/company/settings` | auth |
| PATCH | `/api/v1/company/settings` | auth |
| GET | `/api/v1/company/team` | auth |
| GET | `/api/v1/company/team/{membership}` | auth |
| DELETE | `/api/v1/company/team/{membership}` | auth |
| POST | `/api/v1/company/team/{membership}/reinstate` | auth |
| POST | `/api/v1/company/team/{membership}/suspend` | auth |
| GET | `/api/v1/company/tours` | auth |
| POST | `/api/v1/company/tours` | auth |
| GET | `/api/v1/company/tours/{tour}` | auth |
| PATCH | `/api/v1/company/tours/{tour}` | auth |
| DELETE | `/api/v1/company/tours/{tour}` | auth |
| POST | `/api/v1/company/tours/{tour}/departures` | auth |
| PATCH | `/api/v1/company/tours/{tour}/departures/{departure}` | auth |
| DELETE | `/api/v1/company/tours/{tour}/departures/{departure}` | auth |
| PUT | `/api/v1/company/tours/{tour}/inclusions` | auth |
| PUT | `/api/v1/company/tours/{tour}/itinerary` | auth |
| POST | `/api/v1/company/tours/{tour}/media` | auth |
| POST | `/api/v1/company/tours/{tour}/pickup-points` | auth |
| PATCH | `/api/v1/company/tours/{tour}/pickup-points/{pickupPoint}` | auth |
| DELETE | `/api/v1/company/tours/{tour}/pickup-points/{pickupPoint}` | auth |
| POST | `/api/v1/company/tours/{tour}/submit` | auth |
| GET | `/api/v1/company/visa-requests` | auth |
| GET | `/api/v1/company/visa-requests/{application}` | auth |
| GET | `/api/v1/company/visa-requests/{application}/documents/{document}/download` | auth |
| POST | `/api/v1/company/visa-requests/{application}/documents/{document}/review` | auth |

### api/v1/devices

| Method | Endpoint | Access |
|---|---|---|
| GET | `/api/v1/devices` | auth |
| POST | `/api/v1/devices` | auth |
| DELETE | `/api/v1/devices/{device}` | auth |

### api/v1/documents

| Method | Endpoint | Access |
|---|---|---|
| GET | `/api/v1/documents` | auth |
| POST | `/api/v1/documents` | auth |
| DELETE | `/api/v1/documents/{document}` | auth |

### api/v1/esim-packages

| Method | Endpoint | Access |
|---|---|---|
| GET | `/api/v1/esim-packages` | public |
| GET | `/api/v1/esim-packages/{package}` | public |

### api/v1/esim

| Method | Endpoint | Access |
|---|---|---|
| GET | `/api/v1/esim/orders` | auth |
| GET | `/api/v1/esim/orders/{order}` | auth |

### api/v1/favorites

| Method | Endpoint | Access |
|---|---|---|
| GET | `/api/v1/favorites` | auth |
| POST | `/api/v1/favorites` | auth |
| DELETE | `/api/v1/favorites/{favorite}` | auth |

### api/v1/flights

| Method | Endpoint | Access |
|---|---|---|
| GET | `/api/v1/flights/bookings` | auth |
| GET | `/api/v1/flights/bookings/{booking}` | auth |
| GET | `/api/v1/flights/search` | auth |

### api/v1/hotels

| Method | Endpoint | Access |
|---|---|---|
| GET | `/api/v1/hotels` | public |
| GET | `/api/v1/hotels/{hotel}` | public |

### api/v1/invitations

| Method | Endpoint | Access |
|---|---|---|
| POST | `/api/v1/invitations/{token}/accept` | auth |
| POST | `/api/v1/invitations/{token}/decline` | auth |

### api/v1/my-reviews

| Method | Endpoint | Access |
|---|---|---|
| GET | `/api/v1/my-reviews` | auth |

### api/v1/navigation

| Method | Endpoint | Access |
|---|---|---|
| GET | `/api/v1/navigation` | auth |

### api/v1/notifications

| Method | Endpoint | Access |
|---|---|---|
| GET | `/api/v1/notifications` | auth |
| POST | `/api/v1/notifications/read-all` | auth |
| GET | `/api/v1/notifications/unread-count` | auth |
| GET | `/api/v1/notifications/{notification}` | auth |
| DELETE | `/api/v1/notifications/{notification}` | auth |
| POST | `/api/v1/notifications/{notification}/read` | auth |

### api/v1/organization-applications

| Method | Endpoint | Access |
|---|---|---|
| POST | `/api/v1/organization-applications` | public |
| GET | `/api/v1/organization-applications` | auth |
| POST | `/api/v1/organization-applications/activate` | public |
| GET | `/api/v1/organization-applications/{application}` | auth |
| POST | `/api/v1/organization-applications/{application}/approve` | auth |
| POST | `/api/v1/organization-applications/{application}/reject` | auth |

### api/v1/organizations

| Method | Endpoint | Access |
|---|---|---|
| GET | `/api/v1/organizations` | auth |
| POST | `/api/v1/organizations` | auth |
| GET | `/api/v1/organizations/{organization}` | auth |
| PUT|PATCH | `/api/v1/organizations/{organization}` | auth |
| DELETE | `/api/v1/organizations/{organization}` | auth |
| GET | `/api/v1/organizations/{organization}/documents` | tenant |
| POST | `/api/v1/organizations/{organization}/documents` | tenant |
| GET | `/api/v1/organizations/{organization}/documents/{document}` | tenant |
| DELETE | `/api/v1/organizations/{organization}/documents/{document}` | tenant |
| GET | `/api/v1/organizations/{organization}/documents/{document}/download` | tenant |
| GET | `/api/v1/organizations/{organization}/hotel-bookings` | tenant |
| GET | `/api/v1/organizations/{organization}/hotel-bookings/export` | tenant |
| GET | `/api/v1/organizations/{organization}/hotel-bookings/{booking}` | tenant |
| POST | `/api/v1/organizations/{organization}/hotel-bookings/{booking}/check-in` | tenant |
| POST | `/api/v1/organizations/{organization}/hotel-bookings/{booking}/check-out` | tenant |
| GET | `/api/v1/organizations/{organization}/hotel-reports/overview` | tenant |
| GET | `/api/v1/organizations/{organization}/hotels` | tenant |
| POST | `/api/v1/organizations/{organization}/hotels` | tenant |
| GET | `/api/v1/organizations/{organization}/hotels/{hotel}` | tenant |
| PATCH | `/api/v1/organizations/{organization}/hotels/{hotel}` | tenant |
| POST | `/api/v1/organizations/{organization}/hotels/{hotel}/publish` | tenant |
| GET | `/api/v1/organizations/{organization}/hotels/{hotel}/readiness` | tenant |
| GET | `/api/v1/organizations/{organization}/hotels/{hotel}/room-types` | tenant |
| POST | `/api/v1/organizations/{organization}/hotels/{hotel}/room-types` | tenant |
| GET | `/api/v1/organizations/{organization}/hotels/{hotel}/room-types/{roomType}` | tenant |
| PATCH | `/api/v1/organizations/{organization}/hotels/{hotel}/room-types/{roomType}` | tenant |
| DELETE | `/api/v1/organizations/{organization}/hotels/{hotel}/room-types/{roomType}` | tenant |
| GET | `/api/v1/organizations/{organization}/hotels/{hotel}/room-types/{roomType}/calendar` | tenant |
| PUT | `/api/v1/organizations/{organization}/hotels/{hotel}/room-types/{roomType}/calendar` | tenant |
| POST | `/api/v1/organizations/{organization}/hotels/{hotel}/unpublish` | tenant |
| GET | `/api/v1/organizations/{organization}/invitations` | tenant |
| POST | `/api/v1/organizations/{organization}/invitations` | tenant |
| DELETE | `/api/v1/organizations/{organization}/invitations/{invitationId}` | tenant |
| POST | `/api/v1/organizations/{organization}/invitations/{invitationId}/resend` | tenant |
| GET | `/api/v1/organizations/{organization}/members` | tenant |
| GET | `/api/v1/organizations/{organization}/members/{membership}` | tenant |
| DELETE | `/api/v1/organizations/{organization}/members/{membership}` | tenant |
| POST | `/api/v1/organizations/{organization}/members/{membership}/permissions` | tenant |
| DELETE | `/api/v1/organizations/{organization}/members/{membership}/permissions/{permission}` | tenant |
| POST | `/api/v1/organizations/{organization}/members/{membership}/reinstate` | tenant |
| PATCH | `/api/v1/organizations/{organization}/members/{membership}/role` | tenant |
| PATCH | `/api/v1/organizations/{organization}/members/{membership}/scopes` | tenant |
| POST | `/api/v1/organizations/{organization}/members/{membership}/suspend` | tenant |
| GET | `/api/v1/organizations/{organization}/payout-accounts` | tenant |
| POST | `/api/v1/organizations/{organization}/payout-accounts` | tenant |
| PATCH | `/api/v1/organizations/{organization}/payout-accounts/{account}` | tenant |
| DELETE | `/api/v1/organizations/{organization}/payout-accounts/{account}` | tenant |
| POST | `/api/v1/organizations/{organization}/payout-accounts/{account}/default` | tenant |
| POST | `/api/v1/organizations/{organization}/payout-accounts/{account}/verify` | tenant |
| GET | `/api/v1/organizations/{organization}/payouts` | tenant |
| POST | `/api/v1/organizations/{organization}/payouts` | tenant |
| GET | `/api/v1/organizations/{organization}/payouts/available` | tenant |
| GET | `/api/v1/organizations/{organization}/payouts/{payout}` | tenant |
| POST | `/api/v1/organizations/{organization}/payouts/{payout}/cancel` | tenant |
| GET | `/api/v1/organizations/{organization}/roles` | tenant |
| GET | `/api/v1/organizations/{organization}/settlements` | tenant |
| GET | `/api/v1/organizations/{organization}/settlements/export` | tenant |
| GET | `/api/v1/organizations/{organization}/settlements/summary` | tenant |
| GET | `/api/v1/organizations/{organization}/settlements/{settlement}` | tenant |
| GET | `/api/v1/organizations/{organization}/settlements/{settlement}/entries` | tenant |
| POST | `/api/v1/organizations/{organization}/transfer-ownership` | tenant |

### api/v1/payment-methods

| Method | Endpoint | Access |
|---|---|---|
| GET | `/api/v1/payment-methods` | auth |
| POST | `/api/v1/payment-methods` | auth |
| DELETE | `/api/v1/payment-methods/{paymentMethod}` | auth |
| POST | `/api/v1/payment-methods/{paymentMethod}/default` | auth |

### api/v1/payments

| Method | Endpoint | Access |
|---|---|---|
| POST | `/api/v1/payments/webhook/{provider}` | public |
| GET | `/api/v1/payments/{payment}` | auth |

### api/v1/profile

| Method | Endpoint | Access |
|---|---|---|
| GET | `/api/v1/profile` | auth |
| PATCH | `/api/v1/profile` | auth |
| DELETE | `/api/v1/profile` | auth |
| GET | `/api/v1/profile/deletion-request` | auth |
| POST | `/api/v1/profile/deletion-request` | auth |
| DELETE | `/api/v1/profile/deletion-request` | auth |
| PUT | `/api/v1/profile/password` | auth |

### api/v1/reviews

| Method | Endpoint | Access |
|---|---|---|
| GET | `/api/v1/reviews` | public |
| POST | `/api/v1/reviews` | auth |

### api/v1/role-templates

| Method | Endpoint | Access |
|---|---|---|
| GET | `/api/v1/role-templates` | platform:platform.roles.view |
| POST | `/api/v1/role-templates` | platform:platform.roles.manage |
| GET | `/api/v1/role-templates/{roleTemplate}` | platform:platform.roles.view |
| PATCH | `/api/v1/role-templates/{roleTemplate}` | platform:platform.roles.manage |
| DELETE | `/api/v1/role-templates/{roleTemplate}` | platform:platform.roles.manage |

### api/v1/search

| Method | Endpoint | Access |
|---|---|---|
| GET | `/api/v1/search` | public |

### api/v1/tours

| Method | Endpoint | Access |
|---|---|---|
| GET | `/api/v1/tours` | public |
| GET | `/api/v1/tours/{tour}` | public |

### api/v1/travelers

| Method | Endpoint | Access |
|---|---|---|
| GET | `/api/v1/travelers` | auth |
| POST | `/api/v1/travelers` | auth |
| GET | `/api/v1/travelers/{traveler}` | auth |
| PUT|PATCH | `/api/v1/travelers/{traveler}` | auth |
| DELETE | `/api/v1/travelers/{traveler}` | auth |

### api/v1/visa-applications

| Method | Endpoint | Access |
|---|---|---|
| GET | `/api/v1/visa-applications` | auth |
| GET | `/api/v1/visa-applications/{application}` | auth |
| POST | `/api/v1/visa-applications/{application}/cancel` | auth |
| POST | `/api/v1/visa-applications/{application}/documents` | auth |
| DELETE | `/api/v1/visa-applications/{application}/documents/{document}` | auth |

### api/v1/visa-offerings

| Method | Endpoint | Access |
|---|---|---|
| GET | `/api/v1/visa-offerings` | public |
| GET | `/api/v1/visa-offerings/{offering}` | public |

### sanctum

| Method | Endpoint | Access |
|---|---|---|
| GET | `/sanctum/csrf-cookie` | public |

### storage

| Method | Endpoint | Access |
|---|---|---|
| GET | `/storage/{path}` | public |
| PUT | `/storage/{path}` | public |

### up

| Method | Endpoint | Access |
|---|---|---|
| GET | `/up` | public |
