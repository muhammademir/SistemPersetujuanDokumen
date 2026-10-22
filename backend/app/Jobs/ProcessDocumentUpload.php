<?php

namespace App\Jobs;

use App\Models\ApplicationDocument;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ProcessDocumentUpload implements ShouldQueue
{
    use Queueable;

    public function __construct(public ApplicationDocument $document)
    {
    }

    public function handle(): void
    {
        // Reserved for checksum / thumbnail processing.
    }
}
