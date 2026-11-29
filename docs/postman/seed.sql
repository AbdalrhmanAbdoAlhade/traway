-- Traway Postman demo data. Run manually against a disposable MySQL database.
-- No users/passwords are inserted here: obtain tokens from /api/v1/auth/login.
-- Amounts are integer USD cents.

INSERT INTO locations (type, city, country, country_code, airport, iata, is_popular, search_count, created_at, updated_at)
VALUES
  ('city', 'Dubai', 'United Arab Emirates', 'AE', NULL, NULL, 1, 120, NOW(), NOW()),
  ('airport', 'Dubai', 'United Arab Emirates', 'AE', 'Dubai International', 'DXB', 1, 300, NOW(), NOW()),
  ('city', 'London', 'United Kingdom', 'GB', NULL, NULL, 1, 90, NOW(), NOW()),
  ('airport', 'London', 'United Kingdom', 'GB', 'Heathrow', 'LHR', 1, 250, NOW(), NOW())
ON DUPLICATE KEY UPDATE city = VALUES(city), airport = VALUES(airport), is_popular = VALUES(is_popular);

INSERT INTO offers (code, category, badge, kind, title, sub, body, target_screen, starts_at, ends_at, is_active, sort_order, created_at, updated_at)
VALUES
  ('SUMMER-TOUR', 'tour', 'HOT', 'discount',
   JSON_OBJECT('en', 'Summer tour offer', 'ar', 'عرض رحلة الصيف'),
   JSON_OBJECT('en', 'Save on selected tours', 'ar', 'وفّر على رحلات مختارة'),
   JSON_OBJECT('en', 'Book before the end of the month.', 'ar', 'احجز قبل نهاية الشهر.'),
   'TourDetails', NOW(), DATE_ADD(NOW(), INTERVAL 30 DAY), 1, 1, NOW(), NOW()),
  ('ESIM-5', 'esim', 'NEW', 'discount',
   JSON_OBJECT('en', '5% off eSIM', 'ar', 'خصم 5% على eSIM'),
   JSON_OBJECT('en', 'Stay connected', 'ar', 'ابقَ متصلاً'),
   NULL, 'EsimDetails', NOW(), DATE_ADD(NOW(), INTERVAL 30 DAY), 1, 2, NOW(), NOW())
ON DUPLICATE KEY UPDATE title = VALUES(title), is_active = VALUES(is_active), ends_at = VALUES(ends_at);

INSERT INTO featured_destinations (region, name, country, country_code, city, description, destination_of_month, has_visa, has_esim, from_price_cents, target_screen, is_active, sort_order, created_at, updated_at)
VALUES
  ('gulf', JSON_OBJECT('en', 'Dubai', 'ar', 'دبي'), 'United Arab Emirates', 'AE', 'Dubai',
   JSON_OBJECT('en', 'City and desert escapes.', 'ar', 'رحلات المدينة والصحراء.'), 1, 1, 1, 45000, 'DestinationDetails', 1, 1, NOW(), NOW()),
  ('europe', JSON_OBJECT('en', 'Paris', 'ar', 'باريس'), 'France', 'FR', 'Paris',
   JSON_OBJECT('en', 'Museums and river walks.', 'ar', 'متاحف ونزهات نهرية.'), 0, 1, 1, 62000, 'DestinationDetails', 1, 2, NOW(), NOW()),
  ('islands', JSON_OBJECT('en', 'Bali', 'ar', 'بالي'), 'Indonesia', 'ID', 'Bali',
   JSON_OBJECT('en', 'Island stays and beaches.', 'ar', 'إقامات جزيرة وشواطئ.'), 0, 0, 1, 53000, 'DestinationDetails', 1, 3, NOW(), NOW())
ON DUPLICATE KEY UPDATE description = VALUES(description), from_price_cents = VALUES(from_price_cents);

INSERT INTO faqs (category, question, answer, sort_order, is_active, created_at, updated_at)
VALUES
  ('booking', JSON_OBJECT('en', 'How do I cancel a booking?', 'ar', 'كيف ألغي الحجز؟'),
   JSON_OBJECT('en', 'Open the booking and choose Cancel. The preview shows the refund before you confirm.', 'ar', 'افتح الحجز واختر إلغاء. تعرض المعاينة الاسترداد قبل التأكيد.'), 1, 1, NOW(), NOW()),
  ('payment', JSON_OBJECT('en', 'Which currency is charged?', 'ar', 'أي عملة يتم الخصم بها؟'),
   JSON_OBJECT('en', 'All charges are in USD.', 'ar', 'كل المدفوعات بالدولار الأمريكي.'), 2, 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE answer = VALUES(answer), is_active = VALUES(is_active);

INSERT INTO legal_pages (slug, title, sections, version, effective_at, created_at, updated_at)
VALUES
  ('terms',
   JSON_OBJECT('en', 'Terms and Conditions', 'ar', 'الشروط والأحكام'),
   JSON_ARRAY(
     JSON_OBJECT('n', 1, 'heading', JSON_OBJECT('en', 'Bookings', 'ar', 'الحجوزات'),
                 'paragraph', JSON_OBJECT('en', 'Bookings are subject to partner availability.', 'ar', 'الحجوزات تخضع لتوافر الشريك.')),
     JSON_OBJECT('n', 2, 'heading', JSON_OBJECT('en', 'Payments', 'ar', 'المدفوعات'),
                 'paragraph', JSON_OBJECT('en', 'All amounts are charged in USD.', 'ar', 'كل المبالغ تُحصّل بالدولار الأمريكي.'))
   ), '1.0', NOW(), NOW(), NOW()),
  ('privacy',
   JSON_OBJECT('en', 'Privacy Policy', 'ar', 'سياسة الخصوصية'),
   JSON_ARRAY(
     JSON_OBJECT('n', 1, 'heading', JSON_OBJECT('en', 'Data we store', 'ar', 'البيانات التي نحفظها'),
                 'paragraph', JSON_OBJECT('en', 'We keep booking and payment records as required by law.', 'ar', 'نحفظ سجلات الحجز والدفع حسب القانون.'))
   ), '1.0', NOW(), NOW(), NOW())
ON DUPLICATE KEY UPDATE title = VALUES(title), sections = VALUES(sections), version = VALUES(version);
