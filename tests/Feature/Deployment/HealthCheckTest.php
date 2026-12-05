<?php

namespace Tests\Feature\Deployment;

use Tests\TestCase;

class HealthCheckTest extends TestCase
{
    /**
     * Test /up liveness endpoint returns 200 OK without requiring authentication.
     */
    public function test_liveness_probe_returns_ok_unauthenticated(): void
    {
        $response = $this->getJson('/up');

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'ok',
            ])
            ->assertJsonStructure([
                'status',
                'timestamp',
            ]);

        // Ensure zero sensitive information is leaked
        $content = $response->getContent();
        $this->assertStringNotContainsString('database', strtolower($content));
        $this->assertStringNotContainsString('password', strtolower($content));
        $this->assertStringNotContainsString('version', strtolower($content));
    }

    /**
     * Test /up/ready readiness endpoint returns 200 and checks subsystems.
     */
    public function test_readiness_probe_returns_status(): void
    {
        $response = $this->getJson('/up/ready');

        $this->assertContains($response->getStatusCode(), [200, 503]);

        $response->assertJsonStructure([
            'status',
            'subsystems' => [
                'database',
                'cache',
            ],
            'timestamp',
        ]);

        // Security check: ensure no credentials or raw stack traces in response
        $content = $response->getContent();
        $this->assertStringNotContainsString('password', strtolower($content));
        $this->assertStringNotContainsString('select', strtolower($content));
        $this->assertStringNotContainsString('stack', strtolower($content));
    }
}
