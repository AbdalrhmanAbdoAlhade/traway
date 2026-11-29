# Open Items — Traway Backend

> آخر تحديث: 2026-11-29. لا يوجد بند مفتوح داخل الكود يمكن حله بدون قرار أو بيانات خارجية.

## 1. Blocked خارجي

| # | البند | ما هو المطلوب من الخارج | الحالة في الكود |
|---|---|---|---|
| 1 | MySQL 8.4 | بيانات اعتماد صحيحة؛ الحالي `SQLSTATE[HY000] [1045] Access denied for user 'traway'@'localhost'` | كل الـmigrations تحققت على SQLite مؤقتة فقط؛ لم تُطبق على MySQL الفعلية. |
| 2 | الدفع وWebhook | مزوّد يوقّع الأحداث ويعطي `provider_payment_id` و`provider_fee_cents` | `PaymentGateway` + `NullPaymentGateway`؛ الطلب يعيد 503 موحدًا. |
| 3 | الطيران | عقد بحث/حجز/تذاكر ومفاتيح | `FlightProvider` + `NullFlightProvider`؛ `GET /flights/search` 503. |
| 4 | eSIM | عقد إصدار وتفعيل واستهلاك | `EsimProvider` + `NullEsimProvider`؛ لا إصدار وهمي. |
| 5 | OCR الجواز | عقد استخراج رقم/انتهاء/جنسية | `PassportOcrProvider` + `NullPassportOcrProvider`. |
| 6 | SMTP/SMS/WhatsApp/Push | مزوّد وبيانات اعتماد | `MessageProvider` + `NullMessageProvider`؛ الإشعارات الداخلية تعمل، الخارجية Blocked. |
| 7 | التحويل البنكي | واجهة بنك/مزوّد تحويل | `BankTransferProvider` + `NullBankTransferProvider`؛ التسوية اليدوية تبقى كما هي. |
| 8 | 4 migrations جديدة | تطبيقها على MySQL بعد إصلاح 1045 | `2026_11_29_000001_drop_audit_logs_table`, `..._add_profile_and_reporting_columns`, `..._create_content_support_and_search_tables`, `..._add_backend_lock_permissions`. |

## 2. قرارات محتاجاني

| # | السؤال | الخيار الأول | الخيار الثاني | توصيتي |
|---|---|---|---|---|
| 1 | مزوّد الطيران الأول | مزوّد API عالمي متعدد الشركات (بحث/حجز/تذاكر) | مزوّد محلي لشركة واحدة | ابدأ بمزوّد عالمي يغطي USD ويعطي webhook للتذاكر؛ يقلل تكاملات لاحقة. |
| 2 | مزوّد الدفع الأول | مزوّد عالمي يدعم USD و3DS وWebhook | مزوّد محلي يدعم السوق المصري | ابدأ بعالمي؛ العملة USD ثابتة، وأضف المحلي لاحقًا كـdriver ثانٍ. |
| 3 | قناة إشعارات العميل الأولى | Email عبر SMTP موثوق | SMS/WhatsApp | ابدأ بـEmail لأنه أرخص وأسهل اختبارًا، واترك SMS كقناة ثانية بعد اعتماد المزوّد. |
| 4 | قاعدة MySQL | إعطاء بيانات اعتماد `traway` الحالية | إنشاء مستخدم تطبيق جديد بصلاحيات محدودة | مستخدم تطبيق جديد بصلاحيات migrations محدودة؛ أكثر أمانًا. |
| 5 | تخزين إثباتات التحويل البنكي | رفع إيصال داخل لوحة الإدارة | الاعتماد على مرجع بنكي فقط | رفع إيصال + مرجع؛ يطابق `RefundService` الحالي ويمنع النزاعات. |

## 3. ما ليس Blocked

- Audit Logs: محذوفة نهائيًا مع migration drop؛ `status_histories` باقية.
- العملة: USD فقط وinteger cents؛ لا endpoint لتغيير العملة.
- الأدوار المخصصة، تقارير الفندق، دعم العملاء، المفضلة/البحث/الإشعارات، والبريد الداخلي: منفذة ومغطاة باختبارات.
