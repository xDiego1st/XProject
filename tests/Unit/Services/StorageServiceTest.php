<?php

namespace Tests\Unit\Services;

use App\Services\System\StorageService;
use Tests\TestCase;

class StorageServiceTest extends TestCase
{
    public function test_get_disk_usage()
    {
        $service = new StorageService;
        $usage = $service->getDiskUsage();

        $this->assertArrayHasKey('total', $usage);
        $this->assertArrayHasKey('free', $usage);
        $this->assertArrayHasKey('used', $usage);
        $this->assertArrayHasKey('percentage', $usage);
        $this->assertArrayHasKey('status', $usage);
    }
}
