<?php

declare(strict_types=1);

namespace Tests\Feature\Stage4;

use App\Extensions\Webhooks\Jobs\DeliverWebhookJob;
use App\Extensions\Webhooks\Models\WebhookDelivery;
use App\Extensions\Webhooks\Models\WebhookEndpoint;
use App\Extensions\Webhooks\Services\WebhookDispatcherService;
use App\Extensions\Webhooks\WebhooksExtension;
use App\Livewire\Extensions\Webhooks\WebhookManager;
use App\Models\Role;
use App\Models\User;
use App\Platform\Iam\UnifiedAuthorizationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class Step6WebhooksExtensionTest extends TestCase
{
    use DatabaseTransactions;

    private function createUserWithRole(string $roleName): User
    {
        $role = Role::firstOrCreate(
            ['name' => $roleName, 'guard_name' => 'web'],
            ['level' => (int) config("platform.role_scale.{$roleName}", 10)]
        );

        $user = User::factory()->create([
            'email_verified_at' => now(),
            'status_account' => 1,
        ]);
        $user->syncRoles([$role->name]);
        app(UnifiedAuthorizationService::class)->invalidateCache($user);

        return $user;
    }

    public function test_hmac_signature_ssrf_block_delivery_circuit_breaker_and_replay(): void
    {
        Http::fake([
            'https://1.1.1.1/ok' => Http::response(['received' => true], 200),
            'https://1.1.1.1/fail' => Http::response('Upstream Error', 502),
        ]);

        $dispatcher = app(WebhookDispatcherService::class);
        $secret = $dispatcher->generateSecret();
        $ts = time();
        $sig = $dispatcher->signPayload('{"hello":"world"}', $secret, $ts);

        $this->assertTrue($dispatcher->verifySignature('{"hello":"world"}', $secret, $ts, $sig));
        $this->assertFalse($dispatcher->verifySignature('{"hello":"tampered"}', $secret, $ts, $sig));
        $this->assertFalse($dispatcher->verifySignature('{"hello":"world"}', $secret, $ts - 600, $sig, 300));

        // 1. Successful delivery with HMAC headers
        $endpoint = WebhookEndpoint::query()->create([
            'name' => 'Partner ERP',
            'url' => 'https://1.1.1.1/ok',
            'secret' => $secret,
            'events' => ['workflow.*'],
            'is_active' => true,
            'timeout_seconds' => 5,
            'max_retries' => 3,
            'circuit_breaker_threshold' => 3,
        ]);

        Queue::fake();
        $dispatched = $dispatcher->dispatch('workflow.transitioned', ['id' => 42]);
        $this->assertSame(1, $dispatched);
        Queue::assertPushed(DeliverWebhookJob::class);

        $delivery = WebhookDelivery::where('webhook_endpoint_id', $endpoint->id)->firstOrFail();
        $delivered = $dispatcher->deliver($delivery);
        $this->assertSame(WebhookDelivery::STATUS_DELIVERED, $delivered->status);
        $this->assertSame(200, $delivered->response_status);

        Http::assertSent(static function ($request) use ($dispatcher, $secret): bool {
            $tsHeader = (int) ($request->header('X-Webhook-Timestamp')[0] ?? 0);
            $sigHeader = (string) ($request->header('X-Webhook-Signature')[0] ?? '');

            return $request->url() === 'https://1.1.1.1/ok'
                && $dispatcher->verifySignature($request->body(), $secret, $tsHeader, $sigHeader);
        });

        // 2. Circuit breaker opens after consecutive failures reach threshold
        $failingEndpoint = WebhookEndpoint::query()->create([
            'name' => 'Flaky Receiver',
            'url' => 'https://1.1.1.1/fail',
            'secret' => $dispatcher->generateSecret(),
            'events' => ['*'],
            'is_active' => true,
            'timeout_seconds' => 5,
            'max_retries' => 3,
            'circuit_breaker_threshold' => 3,
        ]);

        for ($i = 0; $i < 3; $i++) {
            $d = WebhookDelivery::query()->create([
                'webhook_endpoint_id' => $failingEndpoint->id,
                'delivery_uuid' => (string) Str::uuid(),
                'event' => 'webhook.ping',
                'payload' => ['ping' => $i],
                'status' => WebhookDelivery::STATUS_PENDING,
                'attempts' => 0,
            ]);
            $dispatcher->deliver($d);
            $failingEndpoint->refresh();
        }

        $this->assertFalse((bool) $failingEndpoint->is_active);
        $this->assertNotNull($failingEndpoint->disabled_at);
        $this->assertStringContainsString('Circuit breaker', (string) $failingEndpoint->disabled_reason);

        // 3. Replay schedules a fresh delivery job
        $replayed = $dispatcher->replay($delivered);
        $this->assertNotSame($delivered->delivery_uuid, $replayed->delivery_uuid);
        Queue::assertPushed(DeliverWebhookJob::class, static fn (DeliverWebhookJob $j): bool => $j->deliveryId === $replayed->id);
    }

    public function test_webhook_manager_ui_blocks_ssrf_and_unauthorized_users(): void
    {
        $ext = new WebhooksExtension;
        $this->assertSame('webhooks', $ext->key());

        $superAdmin = $this->createUserWithRole('SUPER-ADMIN');
        $basicUser = $this->createUserWithRole('USER');

        $this->actingAs($basicUser)
            ->get(route('admin.system.webhooks.index'))
            ->assertForbidden();

        // SSRF internal URL rejected in Livewire form
        Livewire::actingAs($superAdmin)
            ->test(WebhookManager::class)
            ->call('openCreateModal')
            ->set('name', 'SSRF Attempt')
            ->set('url', 'http://127.0.0.1/admin')
            ->set('events', ['*'])
            ->call('saveEndpoint')
            ->assertHasErrors(['url']);

        // Valid public endpoint created & reveals one-time secret
        Livewire::actingAs($superAdmin)
            ->test(WebhookManager::class)
            ->call('openCreateModal')
            ->set('name', 'Public ERP Hook')
            ->set('url', 'https://1.1.1.1/hook')
            ->set('events', ['workflow.transitioned'])
            ->call('saveEndpoint')
            ->assertHasNoErrors()
            ->assertSee('whsec_');

        // Tier-1 toggle disables Webhooks cleanly
        config()->set('platform.extensions.webhooks.enabled', false);
        $this->assertFalse(app(WebhookDispatcherService::class)->isEnabled($superAdmin));
    }
}
