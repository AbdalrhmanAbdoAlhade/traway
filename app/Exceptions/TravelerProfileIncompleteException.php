<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

class TravelerProfileIncompleteException extends Exception
{
    /** @param string[] $missing */
    public function __construct(private readonly int $travelerId, private readonly array $missing)
    {
        parent::__construct(__('messages.traveler_profile_incomplete'));
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'message'     => $this->getMessage(),
            'code'        => 'traveler_profile_incomplete',
            'traveler_id' => $this->travelerId,
            'missing'     => $this->missing,
        ], 422);
    }
}