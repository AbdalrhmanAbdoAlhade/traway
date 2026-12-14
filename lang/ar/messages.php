<?php

return [
    // Employees & Roles
    'employee_created' => 'تم إنشاء الموظف وإرسال دعوة التفعيل على بريده.',
    'employee_updated' => 'تم تحديث بيانات الموظف.',
    'employee_suspended' => 'تم إيقاف الموظف.',
    'employee_activated' => 'تم تفعيل الموظف.',
    'invitation_resent' => 'تم إرسال دعوة جديدة.',
    'employee_deleted' => 'تم حذف الموظف.',
    'role_created' => 'تم إنشاء الدور بنجاح.',
    'role_updated' => 'تم تحديث الدور بنجاح.',
    'role_deleted' => 'تم حذف الدور بنجاح.',
    'role_has_members' => 'لا يمكن حذف دور عليه موظفون. انقلهم لدور آخر أولاً.',
    'system_role_locked' => 'أدوار النظام لا يمكن تعديلها أو حذفها.',
    'already_activated' => 'هذا الموظف فعّل حسابه بالفعل.',
    'forbidden' => 'غير مصرح لك بهذا الإجراء.',
'password_reset_invalid' => 'رابط إعادة التعيين غير صالح أو منتهي.',
    // Auth
    'login_success' => 'تم تسجيل الدخول بنجاح',
    'logout_success' => 'تم تسجيل الخروج',
    'invalid_credentials' => 'بيانات الدخول غير صحيحة أو نوع الحساب غير مطابق.',
    'account_pending' => 'الحساب لم يتم تفعيله بعد. افتح رابط التفعيل المرسل على بريدك.',
    'account_suspended' => 'هذا الحساب موقوف. تواصل مع إدارة Traway.',
    'partner_suspended' => 'حساب الشركة / الفندق موقوف. تواصل مع إدارة Traway.',

    // Password
    'forgot_password_sent' => 'لو البريد مسجل عندنا، هيوصلك رابط إعادة التعيين خلال دقائق. الرابط صالح لمدة ساعة.',
    'password_reset_success' => 'تم تغيير كلمة المرور بنجاح، سجّل دخولك الآن.',

    // Partner Request (matching UI)
    'partner_request_received' => 'تم استلام طلبك!',
    'partner_request_received_detail' => 'طلبك الآن لدى فريق Traway للمراجعة. سنراسلك على البريد فور قبوله، ومعه رابط تفعيل حساب المالك.',
    'partner_request_email_unique' => 'هذا البريد مستخدم بالفعل أو لديه طلب قيد المراجعة.',
    'partner_request_terms_required' => 'يجب الموافقة على شروط الشراكة وسياسة الخصوصية.',
    'account_activated' => 'تم تفعيل حسابك بنجاح، سجّل دخولك الآن.',

    'trip_created' => 'تم إنشاء الرحلة بنجاح.',
'trip_updated' => 'تم تحديث الرحلة.',
'trip_deleted' => 'تم حذف الرحلة.',
'trip_status_updated' => 'تم تحديث حالة الرحلة.',
'invalid_status_transition' => 'لا يمكن الانتقال لهذه الحالة.',
'booking_created' => 'تم إنشاء الحجز.',
'booking_confirmed' => 'تم تأكيد الحجز.',
'booking_cancelled_ok' => 'تم إلغاء الحجز.',
'no_seats_available' => 'لا توجد مقاعد كافية في هذا الموعد.',
'booking_cancelled' => 'لا يمكن تأكيد حجز ملغي.',
'visa_request_created' => 'تم إضافة طلب التأشيرة.',
'visa_request_submitted' => 'تم تقديم الطلب.',
'visa_not_ready' => 'الطلب غير جاهز للتقديم بعد.',
'document_uploaded' => 'تم رفع المستند.',
'document_reviewed' => 'تمت مراجعة المستند.',
'document_already_reviewed' => 'تمت مراجعة هذا المستند من قبل.',
'invalid_document_type' => 'نوع المستند غير صالح.',
'company_updated' => 'تم تحديث بيانات الشركة.',
'bank_updated' => 'تم تحديث بيانات الحساب البنكي.',

'room_type_created' => 'تمت إضافة نوع الغرفة.',
'room_type_updated' => 'تم تحديث نوع الغرفة.',
'room_type_deleted' => 'تم حذف نوع الغرفة.',
'room_type_publish_toggled' => 'تم تغيير حالة النشر.',
'rates_updated' => 'تم تحديث الأسعار.',
'hotel_booking_created' => 'تم إنشاء الحجز.',
'hotel_booking_confirmed' => 'تم تأكيد الحجز.',
'hotel_booking_cancelled' => 'تم إلغاء الحجز.',
'guest_checked_in' => 'تم تسجيل وصول الضيف.',
'guest_checked_out' => 'تم تسجيل مغادرة الضيف.',
'invalid_booking_status' => 'لا يمكن تنفيذ هذا الإجراء على حالة الحجز الحالية.',
'invalid_date_range' => 'تاريخ المغادرة يجب أن يكون بعد تاريخ الوصول.',
'hotel_profile_updated' => 'تم تحديث ملف الفندق.',
'hotel_published' => 'تم نشر ملف الفندق.',

'partner_created' => 'تمت إضافة الشريك ودعوته للتفعيل.',
'commission_updated' => 'تم تحديث نسبة العمولة.',
'partner_suspended' => 'تم إيقاف الشريك.',
'partner_activated' => 'تم تفعيل الشريك.',
'trip_reviewed' => 'تمت مراجعة الرحلة.',
'country_added' => 'تمت إضافة الدولة.',
'visa_type_added' => 'تمت إضافة نوع التأشيرة.',
'visa_type_updated' => 'تم تحديث نوع التأشيرة.',
'responsible_partner_changed' => 'تم تغيير الشركة المسؤولة عن المعالجة.',
'document_added' => 'تمت إضافة المستند.',
'documents_reordered' => 'تم حفظ الترتيب.',
'document_removed' => 'تم حذف المستند.',
'packages_synced' => 'تمت مزامنة الباقات مع المزود.',
'margin_updated' => 'تم تحديث هامش الربح.',
'package_saved' => 'تم حفظ الباقة.',
'publish_toggled' => 'تم تغيير حالة النشر.',
'esim_sold' => 'تم إنشاء طلب الشريحة.',

    // Customers (العملاء)
'customer_suspended' => 'تم إيقاف العميل.',
'customer_activated' => 'تم تفعيل العميل.',
'customer_deleted' => 'تم حذف حساب العميل بناءً على طلبه.',
'customer_deletion_rejected' => 'تم رفض طلب الحذف وإعادة تفعيل الحساب.',

// Finance (المالية والعمولات)
'payout_created' => 'تم إنشاء كشف تحويل جديد.',
'payout_marked_paid' => 'تم تحديد الكشف كمدفوع.',
'payout_cancelled' => 'تم إلغاء كشف التحويل.',

// Offers (العروض والوجهات)
'promotion_created' => 'تم إنشاء العرض.',
'promotion_updated' => 'تم تحديث العرض.',
'promotion_deleted' => 'تم حذف العرض.',
'promo_code_created' => 'تم إنشاء كود الخصم.',
'promo_code_updated' => 'تم تحديث كود الخصم.',
'promo_code_deleted' => 'تم حذف كود الخصم.',
'package_created' => 'تمت إضافة الباقة المميزة.',
'package_updated' => 'تم تحديث الباقة المميزة.',
'package_deleted' => 'تم حذف الباقة المميزة.',

// Platform Settings (إعدادات المنصة)
'platform_settings_saved' => 'تم حفظ إعدادات المنصة.',

// Company Visa Catalog
'visa_catalog_linked' => 'تم ربط كتالوج التأشيرات بالشركة.',

// ===== Customer App (تطبيق العميل) =====
'customer_registered'        => 'تم إنشاء حسابك بنجاح. أدخل رمز التحقق المرسل إلى بريدك/هاتفك.',
'customer_already_exists'    => 'هذا البريد أو الهاتف مسجّل لدى عميل آخر.',
'customer_deletion_pending'  => 'طلب حذف حسابك قيد المراجعة. لن تتمكن من استخدام التطبيق حتى البتّ في الطلب.',
'unauthenticated'            => 'يجب تسجيل الدخول أولًا.',

'otp_sent'                   => 'تم إرسال رمز التحقق.',
'invalid_otp'                => 'رمز التحقق غير صحيح أو منتهي الصلاحية.',
'email_verified'             => 'تم تأكيد البريد الإلكتروني بنجاح.',
'fcm_updated'                => 'تم حفظ توكن الإشعارات.',
'deletion_requested'         => 'تم استلام طلب حذف الحساب. سيتم البتّ فيه خلال 7 أيام عمل.',

'profile_updated'            => 'تم تحديث بياناتك.',
'avatar_updated'             => 'تم تحديث الصورة الرمزية.',
'password_changed'           => 'تم تغيير كلمة المرور. يُرجى إعادة تسجيل الدخول على الأجهزة الأخرى.',
'current_password_wrong'     => 'كلمة المرور الحالية غير صحيحة.',
'preferences_updated'        => 'تم حفظ التفضيلات.',
'phone_taken'                => 'رقم الهاتف مستخدم بالفعل لدى عميل آخر.',

// Travelers (المسافرون المرتبطون)
'traveler_created'           => 'تمت إضافة المسافر.',
'traveler_updated'           => 'تم تحديث بيانات المسافر.',
'traveler_deleted'           => 'تم حذف المسافر.',
'traveler_not_found'         => 'المسافر غير موجود.',
'traveler_duplicate'         => 'هذا المسافر (بنفس نوع ورقم الهوية) مُضاف بالفعل.',
'traveler_photo_uploaded'    => 'تم تحميل صورة المسافر.',

// Favorites (المفضّلة)
'favorite_added'             => 'تمت الإضافة للمفضّلة.',
'favorite_removed'           => 'تمت الإزالة من المفضّلة.',
'favorite_already_exists'    => 'هذا العنصر مُضاف للمفضّلة بالفعل.',
'favorite_not_found'         => 'العنصر غير موجود في المفضّلة.',
'favorites_cleared'          => 'تم مسح كل المفضّلة.',
'favorite_target_not_found'  => 'العنصر المستهدف غير موجود.',

// Notifications (الإشعارات)
'notification_not_found'         => 'الإشعار غير موجود.',
'notification_marked_read'       => 'تم وضع علامة مقروء.',
'notification_marked_unread'     => 'تم وضع علامة غير مقروء.',
'all_notifications_read'         => 'تم وضع علامة مقروء على كل الإشعارات.',
'notification_deleted'           => 'تم حذف الإشعار.',
'notifications_cleared'          => 'تم مسح الإشعارات.',

// Support (الدعم الفني)
'ticket_created'              => 'تم إنشاء تذكرة الدعم. سيتواصل معك فريقنا قريبًا.',
'ticket_replied'              => 'تم إرسال ردك.',
'ticket_not_found'            => 'التذكرة غير موجودة.',
'ticket_not_replyable'        => 'لا يمكن الرد على هذه التذكرة في حالتها الحالية.',
'ticket_cannot_reopen'        => 'لا يمكن إعادة فتح هذه التذكرة.',
'ticket_reopened'             => 'تمت إعادة فتح التذكرة.',
'ticket_reopened_reason'      => 'سبب إعادة الفتح',
'ticket_not_rateable'         => 'لا يمكن تقييم هذه التذكرة قبل إغلاقها.',
'ticket_rated'                => 'شكرًا! تم حفظ تقييمك.',
'invalid_rating'              => 'التقييم يجب أن يكون بين 1 و5.',
'attachment_uploaded'         => 'تم رفع المرفق.',

// ===== Customer Auth: Forgot / Reset Password =====
'password_reset_otp_sent'     => 'لو كان البريد/الهاتف مسجّلًا لدينا، سيصلك رمز تحقق خلال دقائق. الرابط صالح لمدة 10 دقائق.',
'password_reset_success'      => 'تم تغيير كلمة المرور بنجاح. سجّل دخولك الآن على جميع الأجهزة.',

// ===== Customer Home =====
'home_loaded'                 => 'تم تحميل الصفحة الرئيسية.',

// ===== Customer Bookings (الحجوزات من وجهة نظر العميل) =====

// Tours (الرحلات السياحية)
'tour_not_found'              => 'الرحلة غير موجودة أو غير منشورة.',
'departure_not_available'     => 'الموعد غير متاح أو منتهي.',
'tour_booking_created'        => 'تم إنشاء حجز الرحلة. في انتظار تأكيد الشركة.',
'booking_not_found'           => 'الحجز غير موجود أو لا يخص حسابك.',
'booking_cancel_not_allowed'  => 'لا يمكن إلغاء هذا الحجز في حالته الحالية.',

// Hotels (الفنادق)
'hotel_not_found'             => 'الفندق غير موجود أو غير منشور.',
'room_type_not_found'         => 'نوع الغرفة غير موجود أو غير منشور.',
'room_not_available'          => 'لا توجد غرف متاحة من هذا النوع في الفترة المحددة.',
'room_capacity_exceeded'      => 'عدد البالغين يتجاوز سعة الغرفة.',
'room_rate_closed'            => 'السعر مغلق ليوم :date.',
'hotel_booking_created'       => 'تم إنشاء حجز الفندق. في انتظار تأكيد الفندق.',

// Flights (الطيران)
'flight_cancel_not_allowed'   => 'لا يمكن إلغاء حجز الطيران في حالته الحالية (للإلغاء تواصل مع الشركة).',

// Visa (التأشيرات)
'visa_country_not_found'      => 'دولة التأشيرة غير موجودة.',
'visa_type_not_found'         => 'نوع التأشيرة غير موجود أو غير متاح.',
'visa_request_not_found'      => 'طلب التأشيرة غير موجود أو لا يخص حسابك.',
'visa_upload_not_allowed'     => 'لا يمكن رفع مستندات على هذا الطلب في حالته الحالية.',
'visa_documents_missing'      => 'مستندات ناقصة: :types',
'visa_not_ready'              => 'الطلب غير جاهز للتقديم بعد.',

// eSIM (الشرائح)
'esim_package_not_found'      => 'الباقة غير موجودة أو غير منشورة.',
'esim_order_not_found'        => 'طلب الشريحة غير موجود أو لا يخص حسابك.',
'esim_order_created'          => 'تم إنشاء طلب الشريحة. في انتظار التفعيل.',
'esim_order_cancelled'        => 'تم إلغاء طلب الشريحة.',
'esim_cancel_not_allowed'     => 'لا يمكن إلغاء هذا الطلب في حالته الحالية.',

// Coupons (كودات الخصم)
'coupon_invalid'              => 'كود الخصم غير صالح أو منتهي.',
'coupon_not_applicable'       => 'كود الخصم لا ينطبق على هذا الطلب.',
'coupon_first_booking_only'   => 'كود الخصم خاص بالحجز الأول فقط.',
'coupon_already_used'         => 'لقد استخدمت هذا الكود من قبل.',
'esim_coupon_valid'           => 'كود الخصم صالح.',

// Documents (المستندات)
'document_deleted'            => 'تم حذف المستند.',
'document_not_found'          => 'المستند غير موجود.',
'customer_document_not_found' => 'المستند غير موجود.',
'customer_document_file_missing' => 'ملف المستند غير موجود.',
'visa_document_required'      => 'المستند مطلوب.',

// Travelers (المسافرون)
'traveler_profile_incomplete' => 'بيانات المسافر غير مكتملة. أكمل البيانات الناقصة أولاً.',

// Company Visa Offerings (عروض التأشيرات)
'visa_offering_created'       => 'تمت إضافة عرض التأشيرة.',
'visa_offering_updated'       => 'تم تحديث عرض التأشيرة.',
'visa_offering_deleted'       => 'تم حذف عرض التأشيرة.',
'visa_offering_exists'        => 'لديك عرض لهذا النوع من التأشيرات بالفعل.',
'visa_offering_has_requests'  => 'لا يمكن حذف العرض لوجود طلبات مرتبطة به. يمكنك إيقافه بدلًا من ذلك.',
'visa_offering_not_found'     => 'عرض التأشيرة غير موجود أو غير متاح.',
'visa_offering_required'      => 'يجب اختيار عرض التأشيرة.',
'visa_type_deleted'           => 'تم حذف نوع التأشيرة.',
'visa_type_has_requests'      => 'لا يمكن حذف نوع التأشيرة لوجود طلبات مرتبطة به.',
'visa_request_cancelled'      => 'تم إلغاء طلب التأشيرة.',
'visa_cancel_not_allowed'     => 'لا يمكن إلغاء طلب التأشيرة في حالته الحالية.',

// Finance (المالية)
'payout_not_found'            => 'كشف التحويل غير موجود.',
];
