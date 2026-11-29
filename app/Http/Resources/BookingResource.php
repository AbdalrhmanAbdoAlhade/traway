<?php

namespace App\Http\Resources;

use App\Models\Booking;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Booking
 */
class BookingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'service' => $this->service,
            'status' => $this->status,
            'user_id' => $this->user_id,
            'organization_id' => $this->organization_id,
            'hotel_id' => $this->hotel_id,
            'subtotal_cents' => $this->subtotal_cents,
            'taxes_cents' => $this->taxes_cents,
            'fees_cents' => $this->fees_cents,
            'discount_cents' => $this->discount_cents,
            'total_cents' => $this->total_cents,
            'currency' => Money::CURRENCY,
            'coupon_code' => $this->coupon_code,
            'commission_rate_bp' => $this->commission_rate_bp,
            'commission_cents' => $this->commission_cents,
            'partner_net_cents' => $this->partner_net_cents,
            'contact' => [
                'name' => $this->contact_name,
                'email' => $this->contact_email,
                'phone' => $this->contact_phone,
            ],
            'expires_at' => $this->expires_at?->toISOString(),
            'confirmed_at' => $this->confirmed_at?->toISOString(),
            'completed_at' => $this->completed_at?->toISOString(),
            'cancelled_at' => $this->cancelled_at?->toISOString(),
            'cancellation_reason' => $this->cancellation_reason,
            'metadata' => $this->metadata,
            'tour' => $this->whenLoaded('tour', fn () => $this->tour ? [
                'tour_id' => $this->tour->tour_id,
                'tour_slot_id' => $this->tour->tour_slot_id,
                'pickup_point_id' => $this->tour->pickup_point_id,
                'participants' => $this->tour->participants,
                'child_participants' => $this->tour->child_participants,
            ] : null),
            'hotel' => $this->whenLoaded('hotel', fn () => $this->hotel ? [
                'hotel_id' => $this->hotel->hotel_id,
                'room_type_id' => $this->hotel->room_type_id,
                'check_in' => $this->hotel->check_in?->toDateString(),
                'check_out' => $this->hotel->check_out?->toDateString(),
                'nights' => $this->hotel->nights,
                'rooms' => $this->hotel->rooms,
                'adults' => $this->hotel->adults,
                'children' => $this->hotel->children,
                'payment_timing' => $this->hotel->payment_timing,
            ] : null),
            'visa_application' => $this->whenLoaded('visaApplication', fn () => $this->visaApplication ? [
                'id' => $this->visaApplication->id,
                'status' => $this->visaApplication->status,
                'visa_offering_id' => $this->visaApplication->visa_offering_id,
                'applicant_name' => $this->visaApplication->applicant_name,
            ] : null),
            'esim' => $this->whenLoaded('esim', fn () => $this->esim ? [
                'id' => $this->esim->id,
                'esim_package_id' => $this->esim->esim_package_id,
                'status' => $this->esim->status,
            ] : null),
            'payments' => PaymentResource::collection($this->whenLoaded('payments')),
            'refunds' => RefundResource::collection($this->whenLoaded('refunds')),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
