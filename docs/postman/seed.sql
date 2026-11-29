-- Traway Postman demo fixtures (run after migrate + db:seed).
-- All money is integer USD cents. Run this file against SQLite or MySQL.

INSERT INTO `users` (`id`,`name`,`email`,`email_verified_at`,`password`,`remember_token`,`created_at`,`updated_at`,`first_name`,`last_name`,`phone`,`phone_verified_at`,`passport_name`,`date_of_birth`,`nationality`,`status`,`profile_completed_at`,`marketing_consent`,`marketing_consent_at`,`locale`,`last_login_at`,`anonymized_at`,`avatar`,`gender`,`passport_number`,`passport_expiry`) VALUES
(101,'Customer One','customer1@traway.test','2026-11-29 06:18:48','$2y$12$3fO2DqMoV89KKEc4oxgJhe26gbghFz2ZaWFMbdAnr6mIqe2eln/X6',NULL,'2026-11-29 06:18:48','2026-11-29 06:18:48',NULL,NULL,'+962790000101','2026-11-29 06:18:48',NULL,NULL,NULL,'active',NULL,0,NULL,'ar',NULL,NULL,NULL,NULL,NULL,NULL),
(102,'Customer Two','customer2@traway.test','2026-11-29 06:18:48','$2y$12$3fO2DqMoV89KKEc4oxgJhe26gbghFz2ZaWFMbdAnr6mIqe2eln/X6',NULL,'2026-11-29 06:18:48','2026-11-29 06:18:48',NULL,NULL,'+962790000102','2026-11-29 06:18:48',NULL,NULL,NULL,'active',NULL,0,NULL,'ar',NULL,NULL,NULL,NULL,NULL,NULL),
(103,'Company Owner','company@traway.test','2026-11-29 06:18:48','$2y$12$3fO2DqMoV89KKEc4oxgJhe26gbghFz2ZaWFMbdAnr6mIqe2eln/X6',NULL,'2026-11-29 06:18:48','2026-11-29 06:18:48',NULL,NULL,'+962790000103','2026-11-29 06:18:48',NULL,NULL,NULL,'active',NULL,0,NULL,'ar',NULL,NULL,NULL,NULL,NULL,NULL),
(104,'Company Employee','employee@traway.test','2026-11-29 06:18:48','$2y$12$3fO2DqMoV89KKEc4oxgJhe26gbghFz2ZaWFMbdAnr6mIqe2eln/X6',NULL,'2026-11-29 06:18:48','2026-11-29 06:18:48',NULL,NULL,'+962790000104','2026-11-29 06:18:48',NULL,NULL,NULL,'active',NULL,0,NULL,'ar',NULL,NULL,NULL,NULL,NULL,NULL),
(105,'Hotel Owner','hotel@traway.test','2026-11-29 06:18:48','$2y$12$3fO2DqMoV89KKEc4oxgJhe26gbghFz2ZaWFMbdAnr6mIqe2eln/X6',NULL,'2026-11-29 06:18:48','2026-11-29 06:18:48',NULL,NULL,'+962790000105','2026-11-29 06:18:48',NULL,NULL,NULL,'active',NULL,0,NULL,'ar',NULL,NULL,NULL,NULL,NULL,NULL),
(106,'Hotel Reception','reception@traway.test','2026-11-29 06:18:48','$2y$12$3fO2DqMoV89KKEc4oxgJhe26gbghFz2ZaWFMbdAnr6mIqe2eln/X6',NULL,'2026-11-29 06:18:48','2026-11-29 06:18:48',NULL,NULL,'+962790000106','2026-11-29 06:18:48',NULL,NULL,NULL,'active',NULL,0,NULL,'ar',NULL,NULL,NULL,NULL,NULL,NULL),
(107,'Outsider Owner','outsider@traway.test','2026-11-29 06:18:48','$2y$12$3fO2DqMoV89KKEc4oxgJhe26gbghFz2ZaWFMbdAnr6mIqe2eln/X6',NULL,'2026-11-29 06:18:48','2026-11-29 06:18:48',NULL,NULL,'+962790000107','2026-11-29 06:18:48',NULL,NULL,NULL,'active',NULL,0,NULL,'ar',NULL,NULL,NULL,NULL,NULL,NULL);

INSERT INTO `organizations` (`id`,`type`,`name`,`legal_name`,`slug`,`status`,`country_code`,`city`,`phone`,`email`,`commission_rate_bp`,`approved_at`,`approved_by`,`suspended_at`,`suspension_reason`,`created_at`,`updated_at`,`deleted_at`) VALUES
(201,'company','Traway Demo Company','Traway Demo Company','traway-demo-company','active','JO','Amman','+962790000000','traway-demo-company@traway.test',1000,'2026-11-29 06:18:48',1,NULL,NULL,'2026-11-29 06:18:48','2026-11-29 06:18:48',NULL),
(202,'hotel','Traway Demo Hotel','Traway Demo Hotel','traway-demo-hotel','active','JO','Amman','+962790000000','traway-demo-hotel@traway.test',1500,'2026-11-29 06:18:48',1,NULL,NULL,'2026-11-29 06:18:48','2026-11-29 06:18:48',NULL),
(203,'company','Traway Outsider','Traway Outsider','traway-outsider','active','JO','Amman','+962790000000','traway-outsider@traway.test',1000,'2026-11-29 06:18:48',1,NULL,NULL,'2026-11-29 06:18:48','2026-11-29 06:18:48',NULL);

INSERT INTO `memberships` (`id`,`user_id`,`organization_id`,`status`,`is_owner`,`job_title`,`active_owner_org_id`,`permissions_version`,`invited_by`,`invitation_token_hash`,`invitation_expires_at`,`invited_at`,`accepted_at`,`suspended_at`,`removed_at`,`created_at`,`updated_at`,`shift`) VALUES
(301,103,201,'active',1,'Owner',201,1,NULL,NULL,NULL,NULL,'2026-11-29 06:18:48',NULL,NULL,'2026-11-29 06:18:48','2026-11-29 06:18:48',NULL),
(302,104,201,'active',0,'Staff',NULL,1,NULL,NULL,NULL,NULL,'2026-11-29 06:18:48',NULL,NULL,'2026-11-29 06:18:48','2026-11-29 06:18:48',NULL),
(303,105,202,'active',1,'Owner',202,1,NULL,NULL,NULL,NULL,'2026-11-29 06:18:48',NULL,NULL,'2026-11-29 06:18:48','2026-11-29 06:18:48',NULL),
(304,106,202,'active',0,'Staff',NULL,1,NULL,NULL,NULL,NULL,'2026-11-29 06:18:48',NULL,NULL,'2026-11-29 06:18:48','2026-11-29 06:18:48','morning'),
(305,107,203,'active',1,'Owner',203,1,NULL,NULL,NULL,NULL,'2026-11-29 06:18:48',NULL,NULL,'2026-11-29 06:18:48','2026-11-29 06:18:48',NULL);

INSERT INTO `roles` (`id`,`organization_id`,`name`,`guard_name`,`created_at`,`updated_at`,`family`,`is_system`,`is_template`,`description`,`created_by`) VALUES
(17,201,'company_owner','web','2026-11-29 06:18:51','2026-11-29 06:18:51','organization',1,0,'Company owner: every company permission. Protected template.',NULL),
(18,201,'bookings_employee','web','2026-11-29 06:18:51','2026-11-29 06:18:51','organization',0,0,'Company bookings and customer contact.',NULL),
(19,201,'visa_employee','web','2026-11-29 06:18:51','2026-11-29 06:18:51','organization',0,0,'Company visa queue: document review only, no final decisions.',NULL),
(20,201,'accountant','web','2026-11-29 06:18:51','2026-11-29 06:18:51','organization',0,0,'Company reports and settlements (read).',NULL),
(21,201,'content_manager','web','2026-11-29 06:18:51','2026-11-29 06:18:51','organization',0,0,'Company tours.',NULL),
(22,201,'restricted_employee','web','2026-11-29 06:18:51','2026-11-29 06:18:51','organization',0,0,'Assigned visa requests and read-only bookings.',NULL),
(23,201,'hotel_accountant','web','2026-11-29 06:18:51','2026-11-29 06:18:51','organization',0,0,'Hotel reports and settlements (read).',NULL),
(37,201,'Custom Visa Desk','web','2026-11-29 06:18:52','2026-11-29 06:18:52','organization',0,0,'Postman custom role',103),
(24,202,'hotel_owner','web','2026-11-29 06:18:51','2026-11-29 06:18:51','organization',1,0,'Hotel owner: every hotel permission. Protected template.',NULL),
(25,202,'bookings_employee','web','2026-11-29 06:18:51','2026-11-29 06:18:51','organization',0,0,'Company bookings and customer contact.',NULL),
(26,202,'accountant','web','2026-11-29 06:18:51','2026-11-29 06:18:51','organization',0,0,'Company reports and settlements (read).',NULL),
(27,202,'reception','web','2026-11-29 06:18:51','2026-11-29 06:18:51','organization',0,0,'Hotel arrivals, check-in and check-out.',NULL),
(28,202,'hotel_bookings_manager','web','2026-11-29 06:18:51','2026-11-29 06:18:51','organization',0,0,'Hotel bookings, rooms and rates.',NULL),
(29,202,'hotel_accountant','web','2026-11-29 06:18:51','2026-11-29 06:18:51','organization',0,0,'Hotel reports and settlements (read).',NULL),
(30,203,'company_owner','web','2026-11-29 06:18:52','2026-11-29 06:18:52','organization',1,0,'Company owner: every company permission. Protected template.',NULL),
(31,203,'bookings_employee','web','2026-11-29 06:18:52','2026-11-29 06:18:52','organization',0,0,'Company bookings and customer contact.',NULL),
(32,203,'visa_employee','web','2026-11-29 06:18:52','2026-11-29 06:18:52','organization',0,0,'Company visa queue: document review only, no final decisions.',NULL),
(33,203,'accountant','web','2026-11-29 06:18:52','2026-11-29 06:18:52','organization',0,0,'Company reports and settlements (read).',NULL),
(34,203,'content_manager','web','2026-11-29 06:18:52','2026-11-29 06:18:52','organization',0,0,'Company tours.',NULL),
(35,203,'restricted_employee','web','2026-11-29 06:18:52','2026-11-29 06:18:52','organization',0,0,'Assigned visa requests and read-only bookings.',NULL),
(36,203,'hotel_accountant','web','2026-11-29 06:18:52','2026-11-29 06:18:52','organization',0,0,'Hotel reports and settlements (read).',NULL);

INSERT INTO `model_has_roles` (`role_id`,`model_type`,`model_id`,`organization_id`) VALUES
(17,'App\Models\User',103,201),
(18,'App\Models\User',104,201),
(37,'App\Models\User',104,201),
(24,'App\Models\User',105,202),
(27,'App\Models\User',106,202);

INSERT INTO `role_has_permissions` (`permission_id`,`role_id`) VALUES
(46,17),
(47,17),
(48,17),
(49,17),
(51,17),
(52,17),
(53,17),
(54,17),
(55,17),
(56,17),
(57,17),
(58,17),
(59,17),
(60,17),
(61,17),
(62,17),
(63,17),
(64,17),
(65,17),
(66,17),
(67,17),
(68,17),
(69,17),
(70,17),
(73,17),
(74,17),
(75,17),
(76,17),
(77,17),
(78,17),
(79,17),
(80,17),
(81,17),
(82,17),
(83,17),
(84,17),
(85,17),
(91,17),
(92,17),
(93,17),
(94,17),
(95,17),
(48,18),
(46,18),
(52,18),
(65,18),
(66,18),
(67,18),
(68,18),
(69,18),
(73,18),
(95,18),
(48,19),
(52,19),
(80,19),
(81,19),
(82,19),
(83,19),
(84,19),
(95,19),
(48,20),
(52,20),
(65,20),
(61,20),
(62,20),
(63,20),
(48,21),
(52,21),
(74,21),
(75,21),
(76,21),
(77,21),
(78,21),
(79,21),
(84,21),
(48,22),
(52,22),
(65,22),
(95,22),
(80,22),
(81,22),
(48,23),
(52,23),
(65,23),
(61,23),
(62,23),
(63,23),
(46,24),
(47,24),
(48,24),
(49,24),
(50,24),
(51,24),
(52,24),
(53,24),
(54,24),
(55,24),
(56,24),
(57,24),
(58,24),
(59,24),
(60,24),
(61,24),
(62,24),
(63,24),
(64,24),
(65,24),
(66,24),
(67,24),
(68,24),
(69,24),
(70,24),
(71,24),
(72,24),
(73,24),
(86,24),
(87,24),
(88,24),
(89,24),
(90,24),
(95,24),
(48,25),
(46,25),
(52,25),
(65,25),
(66,25),
(67,25),
(68,25),
(69,25),
(73,25),
(95,25),
(48,26),
(52,26),
(65,26),
(61,26),
(62,26),
(63,26),
(48,27),
(52,27),
(65,27),
(67,27),
(71,27),
(72,27),
(86,27),
(88,27),
(95,27),
(48,28),
(52,28),
(65,28),
(66,28),
(67,28),
(68,28),
(69,28),
(70,28),
(71,28),
(72,28),
(73,28),
(86,28),
(87,28),
(88,28),
(89,28),
(90,28),
(61,28),
(62,28),
(95,28),
(48,29),
(52,29),
(65,29),
(61,29),
(62,29),
(63,29),
(46,30),
(47,30),
(48,30),
(49,30),
(51,30),
(52,30),
(53,30),
(54,30),
(55,30),
(56,30),
(57,30),
(58,30),
(59,30),
(60,30),
(61,30),
(62,30),
(63,30),
(64,30),
(65,30),
(66,30),
(67,30),
(68,30),
(69,30),
(70,30),
(73,30),
(74,30),
(75,30),
(76,30),
(77,30),
(78,30),
(79,30),
(80,30),
(81,30),
(82,30),
(83,30),
(84,30),
(85,30),
(91,30),
(92,30),
(93,30),
(94,30),
(95,30),
(48,31),
(46,31),
(52,31),
(65,31),
(66,31),
(67,31),
(68,31),
(69,31),
(73,31),
(95,31),
(48,32),
(52,32),
(80,32),
(81,32),
(82,32),
(83,32),
(84,32),
(95,32),
(48,33),
(52,33),
(65,33),
(61,33),
(62,33),
(63,33),
(48,34),
(52,34),
(74,34),
(75,34),
(76,34),
(77,34),
(78,34),
(79,34),
(84,34),
(48,35),
(52,35),
(65,35),
(95,35),
(80,35),
(81,35),
(48,36),
(52,36),
(65,36),
(61,36),
(62,36),
(63,36),
(65,37),
(80,37),
(83,37),
(52,37);

INSERT INTO `countries` (`id`,`code`,`name_ar`,`name_en`,`is_active`,`created_at`,`updated_at`) VALUES
(1,'JO','الأردن','Jordan',1,'2026-11-29 06:18:48','2026-11-29 06:18:48'),
(2,'TR','تركيا','Turkey',1,'2026-11-29 06:18:48','2026-11-29 06:18:48'),
(3,'AE','الإمارات','UAE',1,'2026-11-29 06:18:48','2026-11-29 06:18:48');

INSERT INTO `locations` (`id`,`type`,`city`,`country`,`country_code`,`airport`,`iata`,`is_popular`,`search_count`,`created_at`,`updated_at`) VALUES
(1,'city','Amman','Jordan','JO',NULL,NULL,1,10,'2026-11-29 06:18:48','2026-11-29 06:18:48'),
(2,'airport','Amman','Jordan','JO','Queen Alia International','AMM',1,20,'2026-11-29 06:18:48','2026-11-29 06:18:48');

INSERT INTO `hotels` (`id`,`organization_id`,`name`,`description`,`country_code`,`city`,`address`,`latitude`,`longitude`,`star_rating`,`check_in_time`,`check_out_time`,`cover_image`,`gallery`,`status`,`published_at`,`rating_avg`,`rating_count`,`created_at`,`updated_at`,`deleted_at`,`reception_phone`,`contact_email`,`amenities`,`cancellation_policy`) VALUES
(401,202,'{"ar":"فندق تراواي","en":"Traway Hotel"}','{"ar":"فندق تجريبي","en":"Demo hotel"}','JO','Amman','1 Demo Street',31.95,35.91,4,'14:00:00','12:00:00',NULL,NULL,'published','2026-11-29 06:18:48',4.5,10,'2026-11-29 06:18:48','2026-11-29 06:18:48',NULL,'+962790000001','hotel@traway.test','["wifi","parking"]','{"free_cancellation_hours_before":24}');

INSERT INTO `room_types` (`id`,`hotel_id`,`name`,`description`,`max_adults`,`max_children`,`max_occupancy`,`total_units`,`base_price_cents`,`amenities`,`cancellation_policy`,`free_cancellation_hours_before`,`allows_pay_at_hotel`,`pay_now_discount_bp`,`is_active`,`created_at`,`updated_at`,`deleted_at`) VALUES
(501,401,'{"ar":"Double Room","en":"Double Room"}','{"ar":"Double Room","en":"Double Room"}',2,0,2,10,10000,'["wifi"]','free',24,1,NULL,1,'2026-11-29 06:18:48','2026-11-29 06:18:48',NULL),
(502,401,'{"ar":"Suite","en":"Suite"}','{"ar":"Suite","en":"Suite"}',4,0,4,10,20000,'["wifi"]','non_refundable',NULL,0,NULL,1,'2026-11-29 06:18:48','2026-11-29 06:18:48',NULL);

INSERT INTO `room_rates` (`id`,`room_type_id`,`date`,`price_cents`,`available_units`,`is_stop_sell`,`updated_by`,`created_at`,`updated_at`) VALUES
(1,501,'2026-11-29',10000,10,0,NULL,'2026-11-29 06:18:48','2026-11-29 06:18:48'),
(2,501,'2026-11-30',10000,10,0,NULL,'2026-11-29 06:18:48','2026-11-29 06:18:48'),
(3,501,'2026-12-01',10000,10,0,NULL,'2026-11-29 06:18:48','2026-11-29 06:18:48'),
(4,501,'2026-12-02',10000,10,0,NULL,'2026-11-29 06:18:48','2026-11-29 06:18:48'),
(5,501,'2026-12-03',10000,10,0,NULL,'2026-11-29 06:18:48','2026-11-29 06:18:48'),
(6,501,'2026-12-04',10000,10,0,NULL,'2026-11-29 06:18:48','2026-11-29 06:18:48'),
(7,501,'2026-12-05',10000,10,0,NULL,'2026-11-29 06:18:48','2026-11-29 06:18:48');

INSERT INTO `tours` (`id`,`organization_id`,`title`,`description`,`country_code`,`destination_city`,`duration_minutes`,`group_size_max`,`price_cents`,`child_price_cents`,`cover_image`,`gallery`,`status`,`rejection_reason`,`submitted_at`,`reviewed_by`,`reviewed_at`,`published_at`,`rating_avg`,`rating_count`,`created_at`,`updated_at`,`deleted_at`) VALUES
(701,201,'{"ar":"جولة عمان","en":"Amman Tour"}','{"ar":"جولة يومية","en":"Day tour"}','JO','Amman',480,20,5000,2500,NULL,'[]','published',NULL,'2026-11-29 06:18:48',NULL,NULL,'2026-11-29 06:18:48',4.6,8,'2026-11-29 06:18:48','2026-11-29 06:18:48',NULL),
(702,201,'{"ar":"جولة البتراء","en":"Petra Tour"}','{"ar":"جولة البتراء","en":"Petra tour"}','JO','Petra',600,15,9000,NULL,NULL,'[]','pending_review',NULL,'2026-11-29 06:18:48',NULL,NULL,NULL,0,0,'2026-11-29 06:18:48','2026-11-29 06:18:48',NULL);

INSERT INTO `tour_slots` (`id`,`tour_id`,`starts_at`,`capacity`,`booked_count`,`status`,`created_at`,`updated_at`) VALUES
(711,701,'2026-12-02 09:00:00',20,1,'open','2026-11-29 06:18:48','2026-11-29 06:18:48');

INSERT INTO `tour_inclusions` (`id`,`tour_id`,`label`,`is_included`,`sort_order`,`created_at`,`updated_at`) VALUES
(721,701,'{"ar":"النقل","en":"Transport"}',1,1,'2026-11-29 06:18:48','2026-11-29 06:18:48');

INSERT INTO `tour_itinerary_days` (`id`,`tour_id`,`day_number`,`title`,`description`) VALUES
(731,701,1,'{"ar":"اليوم الأول","en":"Day one"}','{"ar":"زيارة المدينة","en":"City visit"}');

INSERT INTO `tour_pickup_points` (`id`,`tour_id`,`name`,`latitude`,`longitude`,`sort_order`) VALUES
(741,701,'{"ar":"وسط البلد","en":"Downtown"}',31.95,35.93,1);

INSERT INTO `bookings` (`id`,`reference`,`service`,`user_id`,`organization_id`,`hotel_id`,`assigned_membership_id`,`checkout_session_id`,`status`,`provider`,`provider_reference`,`subtotal_cents`,`taxes_cents`,`fees_cents`,`discount_cents`,`total_cents`,`currency`,`coupon_id`,`coupon_code`,`commission_rate_bp`,`commission_cents`,`partner_net_cents`,`contact_name`,`contact_email`,`contact_phone`,`expires_at`,`confirmed_at`,`completed_at`,`cancelled_at`,`anonymized_at`,`created_at`,`updated_at`,`cancellation_reason`,`cancelled_by`,`refunded_at`,`confirmed_by`,`metadata`) VALUES
(1001,'TRW-HOTEL-1001','hotel',101,202,401,NULL,NULL,'confirmed',NULL,NULL,20000,0,0,0,20000,'USD',NULL,NULL,1500,0,20000,'Customer One','customer1@traway.test','+962790000000',NULL,'2026-11-29 06:18:48',NULL,NULL,NULL,'2026-11-29 06:18:48','2026-11-29 06:18:48',NULL,NULL,NULL,NULL,NULL),
(1002,'TRW-TOUR-1002','tour',101,201,NULL,NULL,NULL,'confirmed',NULL,NULL,5000,0,0,0,5000,'USD',NULL,NULL,1000,0,5000,'Customer One','customer1@traway.test','+962790000000',NULL,'2026-11-29 06:18:48',NULL,NULL,NULL,'2026-11-29 06:18:48','2026-11-29 06:18:48',NULL,NULL,NULL,NULL,NULL),
(1003,'TRW-VISA-1003','visa',102,201,NULL,302,NULL,'confirmed',NULL,NULL,15000,0,0,0,15000,'USD',NULL,NULL,1000,0,15000,'Customer One','customer1@traway.test','+962790000000',NULL,'2026-11-29 06:18:48',NULL,NULL,NULL,'2026-11-29 06:18:48','2026-11-29 06:18:48',NULL,NULL,NULL,NULL,NULL),
(1004,'TRW-ESIM-1004','esim',101,201,NULL,NULL,NULL,'confirmed',NULL,NULL,2500,0,0,0,2500,'USD',NULL,NULL,1000,0,2500,'Customer One','customer1@traway.test','+962790000000',NULL,'2026-11-29 06:18:48',NULL,NULL,NULL,'2026-11-29 06:18:48','2026-11-29 06:18:48',NULL,NULL,NULL,NULL,NULL),
(1005,'TRW-HOTEL-1005','hotel',102,202,401,NULL,NULL,'cancelled',NULL,NULL,10000,0,0,0,10000,'USD',NULL,NULL,1500,0,10000,'Customer One','customer1@traway.test','+962790000000',NULL,'2026-11-29 06:18:48',NULL,NULL,NULL,'2026-11-29 06:18:48','2026-11-29 06:18:48',NULL,NULL,NULL,NULL,NULL),
(1006,'TRW-TOUR-1006','tour',102,201,NULL,NULL,NULL,'completed',NULL,NULL,5000,0,0,0,5000,'USD',NULL,NULL,1000,0,5000,'Customer One','customer1@traway.test','+962790000000',NULL,'2026-11-29 06:18:48',NULL,NULL,NULL,'2026-11-29 06:18:48','2026-11-29 06:18:48',NULL,NULL,NULL,NULL,NULL);

INSERT INTO `hotel_bookings` (`id`,`booking_id`,`hotel_id`,`room_type_id`,`check_in`,`check_out`,`nights`,`adults`,`children`,`rooms`,`payment_timing`,`guest_name`,`created_at`,`updated_at`,`room_number`,`checked_in_at`,`checked_out_at`,`checked_in_by_membership_id`,`checked_out_by_membership_id`,`guest_country`,`source`,`expected_arrival_time`,`arrival_status`,`special_requests`) VALUES
(1101,1001,401,501,'2026-12-02','2026-12-04',2,2,0,1,'pay_now','Customer One','2026-11-29 06:18:48','2026-11-29 06:18:48',NULL,NULL,NULL,NULL,NULL,'JO','mobile','15:00:00','expected','[]'),
(1102,1005,401,501,'2026-11-24','2026-11-26',2,1,0,1,'pay_now','Customer Two','2026-11-29 06:18:48','2026-11-29 06:18:48',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'expected',NULL);

INSERT INTO `tour_bookings` (`id`,`booking_id`,`tour_id`,`tour_slot_id`,`pickup_point_id`,`participants`,`child_participants`,`created_at`,`updated_at`) VALUES
(1201,1002,701,711,741,2,0,'2026-11-29 06:18:48','2026-11-29 06:18:48');

INSERT INTO `payments` (`id`,`reference`,`booking_id`,`user_id`,`payment_method_id`,`provider`,`provider_payment_id`,`idempotency_key`,`amount_cents`,`currency`,`status`,`failure_code`,`card_brand`,`card_last4`,`captured_at`,`failed_at`,`created_at`,`updated_at`,`authorized_at`,`voided_at`,`provider_fee_cents`,`metadata`) VALUES
(1301,'PAY-1301',1001,101,NULL,'test',NULL,'pay-1301',20000,'USD','captured',NULL,NULL,NULL,'2026-11-29 06:18:48',NULL,'2026-11-29 06:18:48','2026-11-29 06:18:48',NULL,NULL,NULL,NULL),
(1302,'PAY-1302',1002,101,NULL,'test',NULL,'pay-1302',5000,'USD','captured',NULL,NULL,NULL,'2026-11-29 06:18:48',NULL,'2026-11-29 06:18:48','2026-11-29 06:18:48',NULL,NULL,NULL,NULL),
(1303,'PAY-1303',1005,102,NULL,'test',NULL,'pay-1303',10000,'USD','captured',NULL,NULL,NULL,'2026-11-29 06:18:48',NULL,'2026-11-29 06:18:48','2026-11-29 06:18:48',NULL,NULL,NULL,NULL);

INSERT INTO `refunds` (`id`,`reference`,`booking_id`,`payment_id`,`type`,`status`,`amount_cents`,`gateway_fee_cents`,`reason`,`requested_by`,`approved_by`,`approved_at`,`rejection_reason`,`provider_refund_id`,`processed_at`,`created_at`,`updated_at`,`provider`,`requested_at`,`rejected_by`,`rejected_at`,`processed_by`,`confirmed_by`,`confirmed_at`,`succeeded_at`,`failed_at`,`failure_reason`,`manual_reference`,`receipt_path`,`idempotency_key`,`cancelled_at`,`cancellation_reason`) VALUES
(1401,'REF-1401',1001,1301,'policy_automatic','pending_approval',5000,0,'Customer requested refund',101,NULL,NULL,NULL,NULL,NULL,'2026-11-29 06:18:48','2026-11-29 06:18:48','test','2026-11-29 06:18:48',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'ref-1401',NULL,NULL);

INSERT INTO `visa_offerings` (`id`,`organization_id`,`country_code`,`visa_type`,`name`,`description`,`price_cents`,`expected_days_min`,`expected_days_max`,`offered_from`,`offered_until`,`issued_validity_days`,`is_active`,`created_by`,`created_at`,`updated_at`,`deleted_at`) VALUES
(1501,201,'TR','tourist','{"ar":"تأشيرة تركيا","en":"Turkey Visa"}','{"ar":"تأشيرة سياحية","en":"Tourist visa"}',15000,3,10,'2026-11-28 06:18:57','2027-11-29 06:18:57',180,1,103,'2026-11-29 06:18:48','2026-11-29 06:18:48',NULL);

INSERT INTO `visa_offering_documents` (`id`,`visa_offering_id`,`document_type`,`name`,`is_mandatory`,`sort_order`,`created_at`,`updated_at`) VALUES
(1511,1501,'passport','{"ar":"جواز السفر","en":"Passport"}',1,1,'2026-11-29 06:18:48','2026-11-29 06:18:48');

INSERT INTO `visa_applications` (`id`,`booking_id`,`user_id`,`visa_offering_id`,`organization_id`,`assigned_membership_id`,`status`,`applicant_name`,`passport_number`,`passport_expires_at`,`nationality`,`price_cents`,`expected_days_min`,`expected_days_max`,`visa_valid_from`,`visa_valid_until`,`rejection_reason`,`decided_by`,`decided_at`,`submitted_at`,`anonymized_at`,`created_at`,`updated_at`) VALUES
(1601,1003,102,1501,201,302,'under_review','Customer Two',NULL,NULL,'JO',15000,3,10,NULL,NULL,NULL,NULL,NULL,'2026-11-29 06:18:48',NULL,'2026-11-29 06:18:48','2026-11-29 06:18:48');

INSERT INTO `visa_application_documents` (`id`,`visa_application_id`,`visa_offering_document_id`,`user_document_id`,`file_path`,`original_name`,`mime_type`,`size_bytes`,`status`,`rejection_reason`,`reviewed_by`,`reviewed_at`,`created_at`,`updated_at`) VALUES
(1611,1601,1511,NULL,'visa/passport.pdf','passport.pdf','application/pdf',1024,'pending',NULL,NULL,NULL,'2026-11-29 06:18:48','2026-11-29 06:18:48');

INSERT INTO `visa_application_messages` (`id`,`visa_application_id`,`sender_id`,`sender_type`,`body`,`read_at`,`created_at`,`updated_at`) VALUES
(1621,1601,104,'company','Please upload a clearer passport copy.',NULL,'2026-11-29 06:18:48','2026-11-29 06:18:48');

INSERT INTO `esim_packages` (`id`,`provider`,`provider_package_id`,`country_code`,`name`,`data_mb`,`validity_days`,`cost_cents`,`markup_bp`,`sale_price_cents`,`is_active`,`is_stale`,`synced_at`,`created_at`,`updated_at`) VALUES
(1701,'null','pk-jo-1','JO','Jordan 5GB',5120,30,2000,1000,2500,1,0,'2026-11-29 06:18:48','2026-11-29 06:18:48','2026-11-29 06:18:48');

INSERT INTO `esim_orders` (`id`,`booking_id`,`esim_package_id`,`provider_order_id`,`activation_payload`,`status`,`activated_at`,`created_at`,`updated_at`) VALUES
(1711,1004,1701,NULL,NULL,'pending',NULL,'2026-11-29 06:18:48','2026-11-29 06:18:48');

INSERT INTO `settlement_periods` (`id`,`organization_id`,`period_start`,`period_end`,`status`,`sales_cents`,`commission_cents`,`refunds_cents`,`gateway_fees_cents`,`chargebacks_cents`,`adjustments_cents`,`net_cents`,`carried_in_cents`,`carried_out_cents`,`due_cents`,`items_count`,`payout_request_id`,`computed_at`,`submitted_at`,`transferred_at`,`failure_reason`,`created_at`,`updated_at`,`closed_at`,`cancelled_at`,`hold_reason`) VALUES
(1801,201,'2026-10-01','2026-10-31','pending',100000,-10000,0,0,0,0,90000,0,0,90000,1,NULL,'2026-11-29 06:18:48',NULL,NULL,NULL,'2026-11-29 06:18:48','2026-11-29 06:18:48',NULL,NULL,NULL);

INSERT INTO `partner_ledger_entries` (`id`,`organization_id`,`entry_key`,`type`,`amount_cents`,`booking_id`,`refund_id`,`payout_request_id`,`description`,`created_by`,`created_at`) VALUES
(1811,201,'booking-1002','earning',5000,1002,NULL,NULL,'Tour earning',NULL,'2026-11-29 06:18:48');

INSERT INTO `settlement_items` (`id`,`settlement_period_id`,`partner_ledger_entry_id`,`amount_cents`,`created_at`,`updated_at`) VALUES
(1821,1801,1811,5000,'2026-11-29 06:18:48','2026-11-29 06:18:48');

INSERT INTO `payout_accounts` (`id`,`organization_id`,`type`,`label`,`account_name`,`account_number`,`iban`,`bank_name`,`swift_code`,`country_code`,`currency`,`is_default`,`default_owner_key`,`status`,`verified_by`,`verified_at`,`created_by`,`created_at`,`updated_at`,`deleted_at`,`rejection_reason`,`last_used_at`) VALUES
(1901,201,'bank','Main bank','Traway Demo Company','eyJpdiI6ImhwMStmQjF0eUZaMUJOZE1EK3VFNFE9PSIsInZhbHVlIjoiMG1ncDBUQzBPcjJUWWhacmNjS0poNys4cXgyUmFUSEc3NGNXdTQvR2dtVT0iLCJtYWMiOiIwYTI5OTE3MzAxMWE4N2Q5MWIxMDIyMTk5MGRmZDRmYjM4ZTczZTJjOGQyNGI0YmE4NzcwNzJmOGNmYTFiZTI2IiwidGFnIjoiIn0=','eyJpdiI6IlpaMjBTSkpEVzJEczVoaWIwT3l6d2c9PSIsInZhbHVlIjoiMFJ4WTJIN1U3RmgySE0rNlk5d2Z4RE45TG53L2pVSXk3OGR5WkVKSTFwVXh6ZGtHWXFGSUF2OEttWE9JVExyWiIsIm1hYyI6IjRjYzg2NjMwNmVmMDdlYjM0MGQyMjU0ZmNiZTE0NDQ5NjhiMGQ5YmExMjc4YmU3MmRhNzQ1OGRhZDBmNjdkZTUiLCJ0YWciOiIifQ==','Demo Bank','CBJOJOAX','JO','USD',1,201,'verified',1,'2026-11-29 06:18:48',103,'2026-11-29 06:18:48','2026-11-29 06:18:48',NULL,NULL,NULL);

INSERT INTO `payout_requests` (`id`,`reference`,`organization_id`,`payout_account_id`,`amount_cents`,`status`,`method`,`provider_payout_id`,`requested_by`,`processed_by`,`transferred_at`,`failure_reason`,`created_at`,`updated_at`,`currency`,`requested_at`,`approved_by`,`approved_at`,`rejected_by`,`rejected_at`,`rejection_reason`,`processing_at`,`confirmed_by`,`confirmed_at`,`bank_reference`,`receipt_path`,`cancelled_at`,`cancellation_reason`,`notes`) VALUES
(2001,'PO-2001',201,1901,40000,'requested','manual',NULL,103,NULL,NULL,NULL,'2026-11-29 06:18:48','2026-11-29 06:18:48','USD','2026-11-29 06:18:48',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL);

INSERT INTO `payout_items` (`id`,`payout_request_id`,`settlement_period_id`,`amount_cents`,`active_settlement_period_id`,`released_at`,`created_at`,`updated_at`) VALUES
(2011,2001,1801,40000,1801,NULL,'2026-11-29 06:18:48','2026-11-29 06:18:48');

INSERT INTO `organization_documents` (`id`,`organization_id`,`application_id`,`type`,`file_path`,`original_name`,`mime_type`,`size_bytes`,`status`,`rejection_reason`,`expires_at`,`verified_by`,`verified_at`,`created_at`,`updated_at`) VALUES
(2101,201,NULL,'commercial_registration','org/201/cr.pdf','cr.pdf','application/pdf',1024,'verified',NULL,'2027-11-29',1,'2026-11-29 06:18:48','2026-11-29 06:18:48','2026-11-29 06:18:48'),
(2102,202,NULL,'tourism_license','org/202/license.pdf','license.pdf','application/pdf',1024,'verified',NULL,'2026-11-28',1,'2025-11-29 06:18:59','2026-11-29 06:18:48','2026-11-29 06:18:48');

INSERT INTO `support_tickets` (`id`,`reference`,`user_id`,`booking_id`,`subject`,`category`,`status`,`priority`,`last_reply_at`,`closed_at`,`created_at`,`updated_at`) VALUES
(2201,'SUP-2201',101,1001,'Hotel check-in time','booking','open','normal','2026-11-29 06:18:48',NULL,'2026-11-29 06:18:48','2026-11-29 06:18:48');

INSERT INTO `support_ticket_messages` (`id`,`support_ticket_id`,`sender_id`,`sender_type`,`body`,`is_internal`,`read_at`,`created_at`,`updated_at`) VALUES
(2211,2201,101,'customer','What time is check-in?',0,NULL,'2026-11-29 06:18:48','2026-11-29 06:18:48');

INSERT INTO `reviews` (`id`,`user_id`,`reviewable_type`,`reviewable_id`,`booking_id`,`rating`,`title`,`comment`,`status`,`moderation_note`,`published_at`,`created_at`,`updated_at`) VALUES
(2301,101,'App\Models\Hotel',401,1001,5,'Great stay','Clean and central.','published',NULL,'2026-11-29 06:18:48','2026-11-29 06:18:48','2026-11-29 06:18:48');

INSERT INTO `coupons` (`id`,`organization_id`,`scope_key`,`code`,`campaign_name`,`service_scope`,`discount_type`,`discount_value`,`starts_at`,`ends_at`,`max_usage`,`usage_count`,`max_uses_per_customer`,`is_active`,`created_by`,`created_at`,`updated_at`,`deleted_at`) VALUES
(2401,NULL,0,'WELCOME10','Welcome','hotel','percentage',10,'2026-11-28 06:18:59','2026-12-29 06:18:59',100,0,1,1,1,'2026-11-29 06:18:48','2026-11-29 06:18:48',NULL);

INSERT INTO `checkout_sessions` (`id`,`user_id`,`service`,`status`,`idempotency_key`,`quote`,`quoted_total_cents`,`revalidated_total_cents`,`price_changed_at`,`price_change_accepted_at`,`expires_at`,`created_at`,`updated_at`,`revalidated_at`,`completed_at`,`abandoned_at`,`accepted_price_by`,`booking_id`,`service_payload`) VALUES
(2501,101,'hotel','draft','checkout-2501','{"hotel_id":401,"room_type_id":501,"check_in":"2026-12-02","check_out":"2026-12-04","rooms":1,"adults":2}',20000,20000,NULL,NULL,'2026-11-29 07:18:59','2026-11-29 06:18:48','2026-11-29 06:18:48',NULL,NULL,NULL,NULL,NULL,'{"hotel_id":401}');

INSERT INTO `organization_applications` (`id`,`type`,`business_name`,`country_code`,`city`,`responsible_name`,`phone`,`email`,`status`,`rejection_reason`,`reapply_after`,`terms_accepted_at`,`reviewed_by`,`reviewed_at`,`organization_id`,`activation_token_hash`,`activation_expires_at`,`activation_used_at`,`created_at`,`updated_at`) VALUES
(2601,'company','New Partner Co','JO','Amman','New Partner','+962791111111','new-partner@traway.test','submitted',NULL,NULL,'2026-11-29 06:18:48',NULL,NULL,NULL,NULL,NULL,NULL,'2026-11-29 06:18:48','2026-11-29 06:18:48');

INSERT INTO `saved_searches` (`id`,`user_id`,`type`,`query`,`filters`,`last_used_at`,`created_at`,`updated_at`) VALUES
(2801,101,'hotels','Amman','{"city":"Amman"}','2026-11-29 06:18:48','2026-11-29 06:18:48','2026-11-29 06:18:48');

INSERT INTO `favorites` (`id`,`user_id`,`favoritable_type`,`favoritable_id`,`created_at`,`updated_at`) VALUES
(2901,101,'App\Models\Hotel',401,'2026-11-29 06:18:48','2026-11-29 06:18:48');

INSERT INTO `user_devices` (`id`,`user_id`,`device_name`,`device_type`,`device_token`,`last_used_at`,`revoked_at`,`created_at`,`updated_at`) VALUES
(3001,101,'iPhone','ios','device-token-101','2026-11-29 06:18:48',NULL,'2026-11-29 06:18:48','2026-11-29 06:18:48');

INSERT INTO `travelers` (`id`,`user_id`,`type`,`first_name`,`last_name`,`gender`,`date_of_birth`,`nationality`,`passport_number`,`passport_issuing_country`,`passport_expires_at`,`created_at`,`updated_at`,`deleted_at`) VALUES
(3101,101,'adult','Customer','One','male','1990-01-01','JO',NULL,'JO','2027-11-29','2026-11-29 06:18:48','2026-11-29 06:18:48',NULL);

INSERT INTO `user_documents` (`id`,`user_id`,`traveler_id`,`type`,`file_path`,`original_name`,`mime_type`,`size_bytes`,`expires_at`,`created_at`,`updated_at`) VALUES
(3201,101,3101,'passport','users/101/passport.pdf','passport.pdf','application/pdf',1024,'2027-11-29','2026-11-29 06:18:48','2026-11-29 06:18:48');

INSERT INTO `payment_methods` (`id`,`user_id`,`provider`,`provider_token`,`brand`,`last4`,`exp_month`,`exp_year`,`is_default`,`default_owner_key`,`created_at`,`updated_at`,`deleted_at`) VALUES
(3301,101,'test','pm-test-101','visa','4242',12,2030,1,101,'2026-11-29 06:18:48','2026-11-29 06:18:48',NULL);

INSERT INTO `notification_preferences` (`id`,`user_id`,`preferences`,`created_at`,`updated_at`) VALUES
(3401,101,'{"bookings":{"in_app":true,"email":true,"push":false},"offers":{"in_app":true,"email":false,"push":false}}','2026-11-29 06:18:48','2026-11-29 06:18:48');

INSERT INTO `offers` (`id`,`code`,`category`,`badge`,`kind`,`title`,`sub`,`body`,`image_path`,`target_screen`,`starts_at`,`ends_at`,`is_active`,`sort_order`,`organization_id`,`created_by`,`created_at`,`updated_at`) VALUES
(2501,'SUMMER-TOUR','tour','HOT','discount','{"ar":"عرض الصيف","en":"Summer offer"}','{"ar":"وفّر","en":"Save"}','{"ar":"احجز","en":"Book"}',NULL,'TourDetails','2026-11-29 06:19:51','2026-12-29 06:19:51',1,1,NULL,NULL,'2026-11-29 06:19:51','2026-11-29 06:19:51');

INSERT INTO `featured_destinations` (`id`,`region`,`name`,`country`,`country_code`,`city`,`description`,`image_path`,`destination_of_month`,`has_visa`,`has_esim`,`from_price_cents`,`target_screen`,`is_active`,`sort_order`,`created_at`,`updated_at`) VALUES
(2502,'gulf','{"ar":"دبي","en":"Dubai"}','UAE','AE','Dubai','{"ar":"مدينة","en":"City"}',NULL,1,1,1,45000,'DestinationDetails',1,1,'2026-11-29 06:19:51','2026-11-29 06:19:51');

INSERT INTO `faqs` (`id`,`category`,`question`,`answer`,`sort_order`,`is_active`,`created_at`,`updated_at`) VALUES
(2503,'booking','{"ar":"كيف ألغي؟","en":"How to cancel?"}','{"ar":"من الحجز","en":"From booking"}',1,1,'2026-11-29 06:19:51','2026-11-29 06:19:51');

INSERT INTO `legal_pages` (`id`,`slug`,`title`,`sections`,`version`,`effective_at`,`updated_by`,`created_at`,`updated_at`) VALUES
(2504,'terms','{"ar":"الشروط","en":"Terms"}','[{"n":1,"heading":{"ar":"الحجز","en":"Booking"},"paragraph":{"ar":"شروط","en":"Rules"}}]','1.0','2026-11-29 06:19:51',NULL,'2026-11-29 06:19:51','2026-11-29 06:19:51');

INSERT INTO `notifications` (`id`,`type`,`notifiable_type`,`notifiable_id`,`data`,`read_at`,`created_at`,`updated_at`) VALUES
('notif-customer-1','booking.confirmed','App\Models\User',101,'{"type":"booking.confirmed","title":"Booking confirmed","body":"Your booking is confirmed.","data":{"booking_id":1001,"target":{"screen":"BookingDetails","id":1001}},"action_url":null}',NULL,'2026-11-29 06:18:48','2026-11-29 06:18:48'),
('notif-company-1','payout.ready','App\Models\User',103,'{"type":"payout.ready","title":"Payout ready","body":"Your payout is ready.","data":{"organization_id":201,"target":{"screen":"CompanyFinance","id":1}},"action_url":null}',NULL,'2026-11-29 06:18:48','2026-11-29 06:18:48'),
('notif-admin-1','partner_application','App\Models\User',1,'{"type":"partner_application","title":"New partner application","body":"A partner application needs review.","data":{"target":{"screen":"AdminPartners","id":2601}},"action_url":null}',NULL,'2026-11-29 06:18:48','2026-11-29 06:18:48');

