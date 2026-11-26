<?php

namespace App\Enums;

enum VisaApplicationStatus: string
{
    case NEW              = 'new';
    case DOCS_INCOMPLETE  = 'docs_incomplete';
    case READY_TO_SUBMIT  = 'ready_to_submit';
    case SUBMITTED        = 'submitted';
    case APPROVED         = 'approved';
    case REJECTED         = 'rejected';
}