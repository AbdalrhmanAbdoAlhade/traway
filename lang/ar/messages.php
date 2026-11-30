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
];
