<?php

namespace App\Events\Tours;

use App\Models\Tour;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TourSubmittedForReview
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly Tour $tour) {}
}
