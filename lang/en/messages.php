<?php

return [
    // Employees & Roles
    'employee_created' => 'Employee created and activation invitation sent to their email.',
    'employee_updated' => 'Employee updated successfully.',
    'employee_suspended' => 'Employee suspended.',
    'employee_activated' => 'Employee activated.',
    'invitation_resent' => 'A new invitation has been sent.',
    'employee_deleted' => 'Employee deleted.',
    'role_created' => 'Role created successfully.',
    'role_updated' => 'Role updated successfully.',
    'role_deleted' => 'Role deleted successfully.',
    'role_has_members' => 'Cannot delete a role with employees. Reassign them first.',
    'system_role_locked' => 'System roles cannot be modified or deleted.',
    'already_activated' => 'This employee has already activated their account.',
    'forbidden' => 'You are not authorized to perform this action.',

    // Auth
    'login_success' => 'Logged in successfully',
    'logout_success' => 'Logged out successfully',
    'invalid_credentials' => 'Invalid credentials or account type does not match.',
    'account_pending' => 'Account is not activated yet. Open the activation link sent to your email.',
    'account_suspended' => 'This account is suspended. Contact Traway administration.',
    'partner_suspended' => 'Company / hotel account is suspended. Contact Traway administration.',
'password_reset_invalid' => 'The reset link is invalid or has expired.',
    // Password
    'forgot_password_sent' => 'If the email is registered with us, a reset link will arrive within minutes. The link is valid for one hour.',
    'password_reset_success' => 'Password changed successfully. Please log in now.',

    // Partner Request (matching UI)
    'partner_request_received' => 'Your request has been received!',
    'partner_request_received_detail' => 'Your request is now with the Traway team for review. We will email you as soon as it is approved, along with the owner account activation link.',
    'partner_request_email_unique' => 'This email is already in use or has a pending request.',
    'partner_request_terms_required' => 'You must accept the partnership terms and privacy policy.',
    'account_activated' => 'Your account has been activated successfully. Please log in now.',

    // ===== Customer App =====
    'customer_registered'         => 'Account created. Enter the verification code sent to your email/phone.',
    'customer_already_exists'     => 'This email or phone is already registered with another customer.',
    'customer_deletion_pending'   => 'Your account deletion request is under review. You cannot use the app until it is processed.',
    'unauthenticated'             => 'You must log in first.',

    'otp_sent'                    => 'Verification code sent.',
    'invalid_otp'                 => 'Verification code is invalid or expired.',
    'email_verified'              => 'Email verified successfully.',
    'fcm_updated'                 => 'FCM token saved.',
    'deletion_requested'          => 'Account deletion request received. It will be processed within 7 business days.',

    'profile_updated'             => 'Your profile has been updated.',
    'avatar_updated'              => 'Avatar updated.',
    'password_changed'            => 'Password changed. Please log in again on other devices.',
    'current_password_wrong'      => 'Current password is incorrect.',
    'preferences_updated'         => 'Preferences saved.',
    'phone_taken'                 => 'This phone number is already used by another customer.',

    'traveler_created'            => 'Traveler added.',
    'traveler_updated'            => 'Traveler updated.',
    'traveler_deleted'            => 'Traveler deleted.',
    'traveler_not_found'          => 'Traveler not found.',
    'traveler_duplicate'          => 'This traveler (same ID type and number) is already added.',
    'traveler_photo_uploaded'     => 'Traveler photo uploaded.',

    'favorite_added'              => 'Added to favorites.',
    'favorite_removed'            => 'Removed from favorites.',
    'favorite_already_exists'     => 'This item is already in favorites.',
    'favorite_not_found'          => 'Item not found in favorites.',
    'favorites_cleared'           => 'All favorites cleared.',
    'favorite_target_not_found'   => 'Target item not found.',

    'notification_not_found'      => 'Notification not found.',
    'notification_marked_read'    => 'Marked as read.',
    'notification_marked_unread'  => 'Marked as unread.',
    'all_notifications_read'      => 'All notifications marked as read.',
    'notification_deleted'        => 'Notification deleted.',
    'notifications_cleared'       => 'Notifications cleared.',

    'ticket_created'              => 'Support ticket created. Our team will contact you soon.',
    'ticket_replied'              => 'Your reply has been sent.',
    'ticket_not_found'            => 'Ticket not found.',
    'ticket_not_replyable'        => 'Cannot reply to this ticket in its current state.',
    'ticket_cannot_reopen'        => 'This ticket cannot be reopened.',
    'ticket_reopened'             => 'Ticket reopened.',
    'ticket_reopened_reason'      => 'Reopen reason',
    'ticket_not_rateable'         => 'Cannot rate this ticket before it is closed.',
    'ticket_rated'                => 'Thank you! Your rating has been saved.',
    'invalid_rating'              => 'Rating must be between 1 and 5.',
    'attachment_uploaded'         => 'Attachment uploaded.',

    // ===== Customer Auth: Forgot / Reset Password =====
    'password_reset_otp_sent'     => 'If the email/phone is registered with us, a verification code will arrive within minutes. The code is valid for 10 minutes.',
    'password_reset_success'      => 'Password changed successfully. Please log in again on all devices.',

    // ===== Customer Home =====
    'home_loaded'                 => 'Home page loaded.',

    // ===== Customer Bookings =====

    // Tours
    'tour_not_found'              => 'Tour not found or not published.',
    'departure_not_available'     => 'Departure is not available or has passed.',
    'tour_booking_created'        => 'Tour booking created. Awaiting company confirmation.',
    'booking_not_found'           => 'Booking not found or does not belong to your account.',
    'booking_cancel_not_allowed'  => 'Cannot cancel this booking in its current state.',

    // Hotels
    'hotel_not_found'             => 'Hotel not found or not published.',
    'room_type_not_found'         => 'Room type not found or not published.',
    'room_not_available'          => 'No rooms of this type available for the selected dates.',
    'room_capacity_exceeded'      => 'Number of adults exceeds room capacity.',
    'room_rate_closed'            => 'Rate is closed for date :date.',
    'hotel_booking_created'       => 'Hotel booking created. Awaiting hotel confirmation.',

    // Flights
    'flight_cancel_not_allowed'   => 'Cannot cancel flight booking in its current state (contact the company to cancel).',

    // Visa
    'visa_country_not_found'      => 'Visa country not found.',
    'visa_type_not_found'         => 'Visa type not found or not available.',
    'visa_request_not_found'      => 'Visa request not found or does not belong to your account.',
    'visa_upload_not_allowed'     => 'Cannot upload documents to this request in its current state.',
    'visa_documents_missing'      => 'Missing documents: :types',
    'visa_not_ready'              => 'The request is not ready for submission yet.',

    // eSIM
    'esim_package_not_found'      => 'Package not found or not published.',
    'esim_order_not_found'        => 'eSIM order not found or does not belong to your account.',
    'esim_order_created'          => 'eSIM order created. Awaiting activation.',
    'esim_order_cancelled'        => 'eSIM order cancelled.',
    'esim_cancel_not_allowed'     => 'Cannot cancel this order in its current state.',

    // Employees, Roles & Platform
    'bank_updated'                => 'Bank account details updated.',
    'commission_updated'          => 'Commission rate updated.',
    'company_updated'             => 'Company details updated.',
    'country_added'               => 'Country added.',
    'margin_updated'              => 'Profit margin updated.',
    'partner_activated'           => 'Partner activated.',
    'partner_created'             => 'Partner added and invited to activate.',
    'platform_settings_saved'     => 'Platform settings saved.',
    'responsible_partner_changed' => 'Processing company changed.',

    // Trips
    'trip_created'                => 'Trip created successfully.',
    'trip_updated'                => 'Trip updated.',
    'trip_deleted'                => 'Trip deleted.',
    'trip_status_updated'         => 'Trip status updated.',
    'trip_reviewed'               => 'Trip reviewed.',
    'invalid_status_transition'   => 'Cannot move to this status.',
    'no_seats_available'          => 'Not enough seats available for this departure.',

    // Bookings
    'booking_created'             => 'Booking created.',
    'booking_confirmed'           => 'Booking confirmed.',
    'booking_cancelled_ok'        => 'Booking cancelled.',
    'booking_cancelled'           => 'Cannot confirm a cancelled booking.',
    'invalid_booking_status'      => 'This action cannot be performed on the current booking status.',
    'invalid_date_range'          => 'Check-out date must be after the check-in date.',

    // Visa
    'visa_request_created'        => 'Visa request added.',
    'visa_request_submitted'      => 'Request submitted.',
    'visa_type_added'             => 'Visa type added.',
    'visa_type_updated'           => 'Visa type updated.',
    'visa_catalog_linked'         => 'Visa catalog linked to the company.',

    // Documents
    'document_uploaded'           => 'Document uploaded.',
    'document_reviewed'           => 'Document reviewed.',
    'document_already_reviewed'   => 'This document has already been reviewed.',
    'invalid_document_type'       => 'Invalid document type.',
    'document_added'              => 'Document added.',
    'document_removed'            => 'Document removed.',
    'documents_reordered'         => 'Order saved.',

    // Hotels
    'room_type_created'           => 'Room type added.',
    'room_type_updated'           => 'Room type updated.',
    'room_type_deleted'           => 'Room type deleted.',
    'room_type_publish_toggled'   => 'Publish status changed.',
    'rates_updated'               => 'Rates updated.',
    'hotel_booking_confirmed'     => 'Booking confirmed.',
    'hotel_booking_cancelled'     => 'Booking cancelled.',
    'guest_checked_in'            => 'Guest checked in.',
    'guest_checked_out'           => 'Guest checked out.',
    'hotel_profile_updated'       => 'Hotel profile updated.',
    'hotel_published'             => 'Hotel profile published.',

    // Packages
    'packages_synced'             => 'Packages synced with the provider.',
    'package_saved'               => 'Package saved.',
    'publish_toggled'             => 'Publish status changed.',
    'esim_sold'                   => 'eSIM order created.',

    // Customers
    'customer_suspended'          => 'Customer suspended.',
    'customer_activated'          => 'Customer activated.',
    'customer_deleted'            => 'Customer account deleted upon request.',
    'customer_deletion_rejected'  => 'Deletion request rejected and account reactivated.',

    // Finance
    'payout_created'              => 'New payout created.',
    'payout_marked_paid'          => 'Payout marked as paid.',
    'payout_cancelled'            => 'Payout cancelled.',

    // Offers
    'promotion_created'           => 'Offer created.',
    'promotion_updated'           => 'Offer updated.',
    'promotion_deleted'           => 'Offer deleted.',
    'promo_code_created'          => 'Promo code created.',
    'promo_code_updated'          => 'Promo code updated.',
    'promo_code_deleted'          => 'Promo code deleted.',
    'package_created'             => 'Featured package added.',
    'package_updated'             => 'Featured package updated.',
    'package_deleted'             => 'Featured package deleted.',

    // Coupons
    'coupon_invalid'              => 'The promo code is invalid or expired.',
    'coupon_not_applicable'       => 'This promo code does not apply to this order.',
    'coupon_first_booking_only'   => 'This promo code is valid for the first booking only.',
    'coupon_already_used'         => 'You have already used this code.',
    'esim_coupon_valid'           => 'Promo code is valid.',

    // Documents (additional)
    'document_deleted'            => 'Document deleted.',
    'document_not_found'          => 'Document not found.',
    'customer_document_not_found' => 'Document not found.',
    'customer_document_file_missing' => 'Document file is missing.',
    'visa_document_required'      => 'Document is required.',

    // Travelers (additional)
    'traveler_profile_incomplete' => 'Traveler profile is incomplete. Complete the missing details first.',

    // Company Visa Offerings
    'visa_offering_created'       => 'Visa offering added.',
    'visa_offering_updated'       => 'Visa offering updated.',
    'visa_offering_deleted'       => 'Visa offering deleted.',
    'visa_offering_exists'        => 'You already have an offering for this visa type.',
    'visa_offering_has_requests'  => 'Cannot delete this offering because it has requests. You can deactivate it instead.',
    'visa_offering_not_found'     => 'Visa offering not found or not available.',
    'visa_offering_required'      => 'Visa offering is required.',
    'visa_type_deleted'           => 'Visa type deleted.',
    'visa_type_has_requests'      => 'Cannot delete this visa type because it has requests.',
    'visa_request_cancelled'      => 'Visa request cancelled.',
    'visa_cancel_not_allowed'     => 'Cannot cancel the visa request in its current state.',

    // Finance (additional)
    'payout_not_found'            => 'Payout not found.',
];
