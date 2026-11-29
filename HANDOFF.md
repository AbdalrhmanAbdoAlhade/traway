# HANDOFF — Traway API

> آخر تحديث: 2026-11-29 (Backend Lock: gaps + conflicts)
> التقرير التفصيلي: `FINAL_BACKEND_AUDIT.md` — **اقرأه قبل أي إعلان اكتمال أو migrate**.
>
> **أرقام هذه الجولة:** 356 route إجمالًا / **351 API**؛ **47 migration** (كلها نجحت على SQLite مؤقتة، ولم تُطبق على MySQL)؛ **138 اختبارًا ناجحًا / 407 assertions**؛ 6 Jobs مجدولة؛ 10 أحداث تطبيقية.
> **Postman:** `docs/postman/Traway.postman_collection.json` + Environment + `seed.sql`؛ `node docs/postman/verify.cjs` = 351/351 بلا ناقص أو زائد (لم تُنفذ requests فعليًا).
> **API docs:** `docs/api/<actor>/<module>.md` (85 ملفًا)؛ الموانع والقرارات في `docs/OPEN-ITEMS.md`.
> الأرقام الواردة في الأقسام التاريخية أدناه (299/126) كانت قبل جولة الإقفال؛ الأرقام أعلاه هي الحالية.
> الفرع: `master` — خط الأساس: `80575e4`
> معظم العمل غير متتبع في Git. **ممنوع** `git reset` / `git clean` / `git checkout`.

---

## 1. ملخص الحالة

Laravel 13.43 / PHP 8.5، API متعدد المستأجرين لمنصة سفر: فنادق، جولات، تأشيرات، eSIM، دفع، استرداد، تسويات، مدفوعات شركاء، إدارة منصة.

حالة الباك إند: **مكتمل داخليًا وظيفيًا، وغير مكتمل نهائيًا فقط بسبب MySQL والتكاملات الخارجية**. التفاصيل والدليل في `FINAL_BACKEND_AUDIT.md`. الموانع المتبقية:
- MySQL يرفض بيانات الاعتماد (`SQLSTATE[HY000] [1045] Access denied`)، ولم تُطبَّق migrations الجديدة أو يُتحقق مخطط MySQL 8.4 الفعلي.
- لا مزوّد دفع/eSIM/طيران/تحويل بنكي/SMTP/SMS/Push حقيقي؛ هذه الوظائف معلنة Blocked وليست مكتملة.
- لا حجز طيران فعلي (البحث 503 عمدًا)، رغم إضافة `flight_offers_cache` و`ExpireFlightOffersJob`.
- لم تُشغَّل الاختبارات الآلية أو Postman (بقرار المالك حتى إغلاق الباك إند). آخر تشغيل سابق: **126 اختبارًا ناجحًا / 347 assertion**.
- التصميمات خارج نطاق الباك إند بقرار المالك، ولم تعد مانعًا.
- 3 migrations جديدة **غير مطبقة**: جداول الجولات/الطيران، صلاحيات الجولات، ونطاقات الشريك.

### نتائج التحقق في هذه الجلسة

| الفحص | النتيجة |
|---|---|
| `php -l` على كل `app/ routes/ config/ database/ tests/` | 0 أخطاء |
| `php artisan route:list` | **299 مسارًا إجمالًا (294 API)** |
| فحص تعاقدات Controllers ↔ Services ↔ Route actions (Reflection) | سليم بعد الإصلاحات |
| `php artisan event:list` | **10 أحداث تطبيقية و10 Listeners** |
| تحميل الحاويات (Controllers/Services/Jobs) | **17/17 ناجح** |
| كل الـ migrations على SQLite مؤقتة (`migrate --force` + `migrate:status`) | نجحت كل الـ44، بما فيها الثلاث الجديدة |
| `schedule:list` على SQLite مؤقتة + cache array | **6 Jobs مجدولة** كما هو مطلوب |
| `schedule:list` على إعداد المشروع | يفشل لأن MySQL يرفض بيانات الاعتماد (1045) عند قراءة `cache_locks` |

---

## 2. ما أُنجز في هذه الجلسة

### سياسات مالية وتجارية
- **`Booking::STATUS_REFUNDED`**: الاسترداد الجزئي لا يغيّر الحالة. الاسترداد الكامل يضبط `refunded_at` ويحوّل `confirmed/completed → refunded`، ويُبقي `cancelled` ملغيًا مع `refunded_at`. يُسجَّل StatusHistory.
- **`gateway_fee`**: قرار: يتحمّلها الشريك عند وجود رسوم مؤكدة موجبة فقط. `PaymentService` يمرّر `provider_fee_cents` بعد capture/webhook، و`PartnerLedgerService::recordGatewayFee` يكتب قيدًا مرة واحدة (idempotent). القيمة null/صفر لا تُنشئ قيدًا.
- **هدف التعليق**: التعليق يجب أن يستهدف نفس الفندق/الجولة المحجوزة، ومرة واحدة لكل حجز.

### حساب العميل
- طلب حذف حساب بفترة سماح 7 أيام + قواعد منع + تعمية، وأمر `accounts:purge-deletions` مجدول 02:15.
- مسافرو الحجز، مستندات المستخدم، أجهزة الإشعارات، وعرض/إلغاء طلب الحذف.
- `GET /navigation` (Bootstrap): الأقسام المتاحة، صلاحيات المؤسسة النشطة، وأعلام توفّر المزوّدين بصدق.
- الإشعارات: عرض إشعار واحد وحذفه إضافة إلى القائمة/العدّاد/قراءة الكل.
- البحث الشامل: جولات، فنادق، عروض تأشيرات، باقات eSIM + فلتر `types`، مع `flight_search_available=false`.

### التأشيرات
- `VisaApplication::STATUS_CANCELLED` + إلغاء العميل لطلبه، وحذف مستند غير مقبول فقط، وربط كل مستند بالعرض، وسجل حالات.
- الإدارة: منع القرار/الانتقال على الطلب الملغى، وإضافة `cancelled` إلى حالات الفلترة.

### eSIM
- طابور fulfilment للإدارة: قائمة/عرض/إصدار.
- الإصدار يتطلب حجزًا مدفوعًا (`confirmed/completed`) ويسجّل فقط `provider_order_id` و`activation_payload` الفعليين القادمين من المزوّد؛ لا توليد وهمي.

### لوحة الإدارة
- توسيع `admin/overview`: إيرادات اليوم/7/30 يومًا، الحجوزات حسب الخدمة والحالة، طوابير قابلة للتنفيذ (استردادات، دفعات، تأشيرات، تعليقات، eSIM، حذف حسابات)، آخر الحجوزات، وأفضل الشركاء 30 يومًا.

### المؤسسات والشركاء (فجوات حرجة أُغلقت)
- **مستندات المؤسسة**: رفع/عرض/تنزيل/حذف للمستندات غير الموثقة، ومراجعة Platform (verify/reject) مع سبب رفض. هذا كان يمنع أهلية الدفع لأي شريك.
- **طلبات الانضمام**: إصلاح تعاقد الخدمة/الكونترولر، موارد API بأعمدة صحيحة، إرجاع توكن التفعيل مع رابط عند الموافقة، ومسار عام `POST /organization-applications/activate` لإنشاء المالك وتفعيل المؤسسة.
- **قوالب الأدوار**: CRUD حقيقي على `Role` العالمي (`is_template=true`, `organization_id=null`) لموظفي المنصة فقط؛ قوالب النظام/المالك محمية.
- **إصلاحات تعاقد**: `OrganizationController` كان يستدعي `listForUser`/`delete` غير الموجودتين ويمرّر وسائط `transferOwnership` بترتيب خاطئ. أُضيف `listForUser`، ورُبط الحذف بـ `close` (إغلاق آمن لا حذف بيانات)، وصُحّح ترتيب الوسائط.

### الشركة
- لوحة شركة، حجوزات الشركة (قائمة/عرض/إلغاء/تصدير CSV) مع عزل المستأجر.

### Events & Jobs
- `MemberInvited` كان يشير إلى موديل `Invitation` غير موجود ولم يُطلق أبدًا. أُعيد ربطه بـ `Membership`، ويُطلق بعد commit فقط (التوكن لا يُحفظ في قاعدة البيانات ولا في طابور)، ويرسل بريد دعوة برابط تفعيل عبر `OrganizationInvitation`.
- الجدولة: `settlements:close`, `bookings:expire`, `accounts:purge-deletions`.

---

## 3. migrations وقاعدة البيانات

أُضيفت 3 migrations جديدة، **additive فقط وغير مطبقة على MySQL**:

- `2026_11_28_100000_complete_tour_and_flight_tables`: `tour_inclusions` و`flight_offers_cache`.
- `2026_11_28_100100_add_tour_review_permissions`: صلاحيات `platform.tours.view/review/publish` وربطها بالأدوار الحالية.
- `2026_11_28_100200_add_organization_scope_tables`: `organization_services` و`organization_visa_countries`.

- `2026_11_28_000002_reconcile_settlement_schema`: forward-only، آمنة نسبيًا (إعادة تسمية فقط عند غياب الجدول القانوني، إضافة أعمدة وفهارس فقط، ولا حذف). نجحت على SQLite من الصفر. **لم تُقارن بمخطط MySQL الفعلي** لأن الخادم متوقف.
- `2026_11_28_000003_extend_transaction_workflows`: إضافية ومحمية بـ `hasTable/hasColumn`، نجحت على SQLite.
- تحذير تشغيلي: `renameColumn` وإعادة تسمية جداول مالية على MySQL تحتاج **نسخة احتياطية** وتجربة staging أولًا. الجداول القديمة قد تحمل بيانات لم تُفحص.

---

## 4. غير مكتمل / ينتظر بيانات خارجية

1. **تكامل الدفع الحقيقي**: `NullPaymentGateway` فقط. يلزم مزوّد، مفاتيح، تنفيذ `PaymentGateway`، وتسجيله في `PaymentGatewayManager`، واختبار webhooks. (تم إصلاح ثغرة webhook بلا معرّف، وتسجيل رسوم gateway المتأخرة.)
2. **تكامل eSIM الحقيقي**: الإصدار يدوي بتسجيل بيانات المزوّد. لا مزوّد موصول.
3. **تكامل الطيران**: البحث يرمي `ProviderUnavailableException` (503) بشكل صريح ومقصود؛ لا بيانات وهمية.
4. **التحويل البنكي للشركاء**: يدوي بمرجع/إيصال؛ لا تكامل بنكي.
5. **البريد/الرسائل**: إشعار الدعوة يعمل عبر Mail، لكن توصيل SMTP/SMS للإنتاج ينتظر إعدادات المزوّد.
6. **Mysql staging**: لم يُنفَّذ `migrate` فعلي؛ `migrate:status` يفشل حاليًا بـ1045 Access denied. مطلوب تصحيح بيانات الاعتماد/الصلاحيات، نسخة احتياطية، ثم `migrate:status`/`migrate --pretend`/`migrate`. راجع قسم DB في `FINAL_BACKEND_AUDIT.md`، خصوصًا خطر جدول `settlements` القديم.
7. **اختبارات HTTP الشاملة وPostman**: مؤجلة بقرار المالك حتى اكتمال الباك إند. الاختبارات الحالية service-level لغالبية المسارات.
8. **Events/Jobs**: **مكتمل**. 10 أحداث تطبيقية و10 Listeners و6 Jobs + scheduler. `MemberInvited` باقٍ، وأضيف `OrganizationApplicationApproved/PartnerInvited/BookingConfirmed/BookingCancelled/PaymentCaptured/RefundProcessed/VisaDocumentRejected/TourSubmittedForReview/SettlementTransferred`.
9. **نشر الجولات**: **مكتمل داخليًا**. `Admin\TourController` + `TourReviewService` + 5 routes + صلاحيات، وإشعارات القرار. يبقى اختبار HTTP فقط.
10. **حجز الطيران**: **محجوب خارجيًا**. البحث 503 ولا إنشاء حجز. البنية `flight_offers_cache` و`ExpireFlightOffersJob` جاهزة.
11. **سياسة الاسترداد**: **مكتملة داخليًا**. `non_refundable` مرفوض تلقائيًا، و`free_until_deadline` يستخدم ساعات الغرفة أو 72 ساعة افتراضيًا؛ الاستثناء اليدوي يبقى للمالية.
12. **شركاء D08**: **مكتمل داخليًا**. إنشاء شريك + رابط تفعيل، خدمات العقد، ودول التأشيرات.
13. **الإدارة**: **مكتمل داخليًا**. كوبونات المنصة، Customer 360، وتقرير ضريبي.

---

## 5. قرارات يجب الحفاظ عليها

1. المال كله cents صحيحة؛ لا floats.
2. الدفتر append-only؛ التصحيح بقيد جديد.
3. التسوية claim مغلق، والدفعات بموافقة مزدوجة.
4. لا تأكيد أموال دون دليل (مرجع/إيصال/مرجع مزوّد).
5. الصلاحيات والمستأجر fail-closed، ولا يُختار الـ tenant من هيدر العميل.
6. migrations إصلاحية forward-only: لا drop، وإضافات nullable/defaulted.
7. المزوّد غير الموصول يُعلن `available=false` أو 503، ولا يُختلق مرجع.
8. الاسترداد الجزئي لا يغيّر حالة الحجز؛ الكامل يحوّل إلى `refunded` إلا الملغى.
9. رسوم البوابة تُقيَّد فقط بقيمة موجبة مؤكدة.
10. مستند موثّق لا يُحذف من API؛ يُستبدل بإصدار جديد.

---

## 6. أوامر التحقق

```bash
php -l <file>                    # فحص syntax
php artisan route:list           # 299 routes (294 API)
php artisan event:list | grep MemberInvited
php artisan test                 # مؤجل بقرار المالك (آخر نتيجة سابقة: 126 passed)
```

فحص migrations دون لمس قاعدة المشروع:

```bash
tmp="$(mktemp /tmp/traway_XXXX.sqlite)"
DB_CONNECTION=sqlite DB_DATABASE="$tmp" php artisan migrate --force
DB_CONNECTION=sqlite DB_DATABASE="$tmp" php artisan migrate:status
rm -f "$tmp"
```

---

## 7. الخطوة التالية

1. نسخة احتياطية من MySQL staging، ثم `php artisan migrate:status` و`migrate --force`، ومقارنة مخطط `settlement_periods`/`settlement_items` بالكود.
2. تشغيل مجموعة الاختبارات كاملة، ثم كتابة Feature tests عبر HTTP للمسارات المالية/الإدارية/المستندات.
3. ربط مزوّد الدفع ثم eSIM ثم الطيران عند توفر العقود والمفاتيح.
4. إعداد SMTP/SMS وqueue worker في staging، والتأكد من جدولة `schedule:run`.
5. مراجعة قرار «فعاليات ووظائف» إن كان مطلوبًا كمجال أعمال.

---

## 8. تحذيرات

- لا `git reset --hard` / `git checkout -- .` / `git clean`؛ العمل غير متتبع.
- لا migration على الإنتاج قبل نسخة احتياطية؛ الملفات تلمس جداول مالية.
- لا تشغّل Pint على ملفات قديمة كاملة قبل مراجعة الفرق.
- لا تُرسل توكنات الدعوة/التفعيل إلى logs أو طوابير.

---

## 9. جلسة Final Backend Completion Audit (2026-11-28)

- التقرير الكامل: `FINAL_BACKEND_AUDIT.md` (يشمل جدول كل الـ299 مسارًا وأدلة النواقص).
- **299 مسارًا (294 API)**، 0 أخطاء `php -l`، **10 أحداث و10 Listeners و6 Jobs**، و17/17 حاوية محمّلة.
- `migrate:status` و`schedule:list` يفشلان بـ1045؛ لا مخطط MySQL متحقق، و3 migrations جديدة غير مطبقة.
- إصلاحات آمنة سابقة: webhook بلا معرّف، رسوم gateway المتأخرة، مرجع استرداد فارغ، طلب انضمام عام + throttle، تسجيل دخول throttle، إغلاق المؤسسة بصلاحية `close`، تنزيل مستندات التأشيرة، CRUD مستندات عروض التأشيرات، مكتب تأشيرات الشركة D23، دليل شركاء D10، وإعادة فحص أهلية الصرف عند الموافقة/البدء.
- مضاف في هذه الجولة: مراجعة/نشر الجولات، إنشاء شريك يدويًا، خدمات/دول الشريك، كوبونات المنصة، Customer 360، تقرير ضريبي، سياسة استرداد 72 ساعة، Tour inclusions، كاش عروض الطيران، والأحداث/Jobs.
- لم تُنفذ migrations أو اختبارات أو Postman. الموانع المتبقية في قسم 4 والتقرير.
