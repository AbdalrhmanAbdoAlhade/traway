<?php

namespace App\Events\Visa;

use App\Models\VisaApplication;
use App\Models\VisaApplicationDocument;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class VisaDocumentRejected
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly VisaApplication $application,
        public readonly VisaApplicationDocument $document,
        public readonly string $reason,
    ) {}
}
