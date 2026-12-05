<?php

namespace Tests\Unit\Services;

use App\Services\System\SystemHealthService;
use Tests\TestCase;

class SystemHealthServiceTest extends TestCase
{
    public function test_check_ssl_returns_ok()
    {
        $service = new SystemHealthService;
        $result = $service->checkSSL();

        $this->assertEquals('OK', $result['status']);
        $this->assertEquals('success', $result['color']);
    }

    public function test_check_nginx_returns_ok()
    {
        $service = new SystemHealthService;
        $result = $service->checkNginx();

        $this->assertEquals('OK', $result['status']);
        $this->assertEquals('Active', $result['uptime']);
    }

    public function test_check_server_returns_array()
    {
        $service = new SystemHealthService;
        $result = $service->checkServer();

        $this->assertArrayHasKey('status', $result);
        $this->assertArrayHasKey('cpu', $result);
        $this->assertArrayHasKey('color', $result);
    }
}
