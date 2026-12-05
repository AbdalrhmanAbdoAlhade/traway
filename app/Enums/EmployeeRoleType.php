<?php

namespace App\Enums;

enum EmployeeRoleType: string
{
    case Admin = 'admin';
    case Hotel = 'hotel';
    case TourismCompany = 'tourism_company';
}