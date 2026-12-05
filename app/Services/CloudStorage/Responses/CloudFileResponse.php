<?php

namespace App\Services\CloudStorage\Responses;

class CloudFileResponse
{
    public function __construct(
        public string $cloudFileId,
        public string $cloudFileUrl,
        public string $cloudChecksum,
        public int $fileSizeBytes
    ) {}
}
