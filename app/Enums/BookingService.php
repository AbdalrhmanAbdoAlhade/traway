<?php

namespace App\Enums;

enum BookingService: string
{
    case FLIGHT = 'flight';
    case HOTEL  = 'hotel';
    case TOUR   = 'tour';
    case VISA   = 'visa';
    case ESIM   = 'esim';
}