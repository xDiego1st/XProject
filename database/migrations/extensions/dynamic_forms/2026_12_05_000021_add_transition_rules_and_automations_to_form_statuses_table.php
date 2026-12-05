<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('form_statuses')) {
            return;
        }

        Schema::table('form_statuses', function (Blueprint $table): void {
            if (! Schema::hasColumn('form_statuses', 'allowed_from_keys')) {
                $table->json('allowed_from_keys')->nullable()->after('allowed_roles');
            }

            if (! Schema::hasColumn('form_statuses', 'allow_requester')) {
                $table->boolean('allow_requester')->default(false)->after('requires_note');
            }

            if (! Schema::hasColumn('form_statuses', 'allow_revision')) {
                $table->boolean('allow_revision')->default(false)->after('allow_requester');
            }

            if (! Schema::hasColumn('form_statuses', 'notify_applicant')) {
                $table->boolean('notify_applicant')->default(true)->after('allow_revision');
            }
        });

        if (! Schema::hasColumns('form_statuses', ['id', 'key', 'allowed_roles', 'allowed_from_keys', 'requires_note', 'allow_requester'])) {
            return;
        }

        // Normalize existing rows cleanly:
        // 1. Strip SUPER-ADMIN from allowed_roles (SUPER-ADMIN automatically bypasses all restrictions).
        // 2. Backfill smart default source-status restrictions on DIBATALKAN & DITOLAK when unconfigured.
        DB::table('form_statuses')
            ->select(['id', 'key', 'allowed_roles', 'allowed_from_keys', 'requires_note', 'allow_requester'])
            ->orderBy('id')
            ->chunkById(200, function ($rows): void {
                foreach ($rows as $row) {
                    $updates = [];
                    $upperKey = strtoupper(trim((string) ($row->key ?? '')));

                    if ($row->allowed_roles !== null && $row->allowed_roles !== '') {
                        $decoded = json_decode((string) $row->allowed_roles, true);
                        if (is_array($decoded)) {
                            $filtered = array_values(array_filter(
                                array_map(static fn ($r): string => trim((string) $r), $decoded),
                                static fn (string $r): bool => $r !== '' && strtoupper($r) !== 'SUPER-ADMIN'
                            ));
                            $normalized = $filtered !== [] ? json_encode($filtered) : null;
                            if ($normalized !== $row->allowed_roles) {
                                $updates['allowed_roles'] = $normalized;
                            }
                        }
                    }

                    if ($upperKey === 'DIBATALKAN' && $row->allowed_from_keys === null) {
                        $updates['allowed_from_keys'] = json_encode(['DIAJUKAN']);
                        $updates['requires_note'] = true;
                        $updates['allow_requester'] = true;
                    }

                    if ($upperKey === 'DITOLAK' && $row->allowed_from_keys === null) {
                        $updates['allowed_from_keys'] = json_encode(['DIAJUKAN', 'DIVERIFIKASI']);
                        $updates['requires_note'] = true;
                    }

                    if ($updates !== []) {
                        DB::table('form_statuses')->where('id', $row->id)->update($updates);
                    }
                }
            });
    }

    public function down(): void
    {
        if (! Schema::hasTable('form_statuses')) {
            return;
        }

        $dropCols = [];
        foreach (['notify_applicant', 'allow_revision', 'allow_requester', 'allowed_from_keys'] as $col) {
            if (Schema::hasColumn('form_statuses', $col)) {
                $dropCols[] = $col;
            }
        }

        if ($dropCols !== []) {
            Schema::table('form_statuses', function (Blueprint $table) use ($dropCols): void {
                $table->dropColumn($dropCols);
            });
        }
    }
};
