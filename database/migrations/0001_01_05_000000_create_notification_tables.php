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
        $driver = Schema::getConnection()->getDriverName();

        if (! Schema::hasTable('notification_templates')) {
            Schema::create('notification_templates', function (Blueprint $table) {
                $table->id();
                $table->string('key', 120)->unique();
                $table->string('name');
                $table->string('category', 60)->default('system');
                $table->string('trigger_event', 120)->nullable();
                $table->json('channels')->nullable();
                $table->string('in_app_title')->nullable();
                $table->text('in_app_body')->nullable();
                $table->string('in_app_url', 500)->nullable();
                $table->string('email_subject')->nullable();
                $table->text('email_body')->nullable();
                $table->text('wa_body')->nullable();
                $table->json('available_placeholders')->nullable();
                $table->boolean('is_system')->default(false);
                $table->boolean('is_active')->default(true);
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        } else {
            if ($driver === 'pgsql' && Schema::hasColumn('notification_templates', 'content')) {
                DB::statement('ALTER TABLE notification_templates ALTER COLUMN content DROP NOT NULL');
            }

            Schema::table('notification_templates', function (Blueprint $table) {
                if (! Schema::hasColumn('notification_templates', 'key')) {
                    $table->string('key', 120)->nullable()->after('id');
                }
                if (! Schema::hasColumn('notification_templates', 'category')) {
                    $table->string('category', 60)->default('system')->after('name');
                }
                if (! Schema::hasColumn('notification_templates', 'trigger_event')) {
                    $table->string('trigger_event', 120)->nullable()->after('category');
                }
                if (! Schema::hasColumn('notification_templates', 'in_app_title')) {
                    $table->string('in_app_title')->nullable()->after('channels');
                }
                if (! Schema::hasColumn('notification_templates', 'in_app_body')) {
                    $table->text('in_app_body')->nullable()->after('in_app_title');
                }
                if (! Schema::hasColumn('notification_templates', 'in_app_url')) {
                    $table->string('in_app_url', 500)->nullable()->after('in_app_body');
                }
                if (! Schema::hasColumn('notification_templates', 'email_subject')) {
                    $table->string('email_subject')->nullable()->after('in_app_url');
                }
                if (! Schema::hasColumn('notification_templates', 'email_body')) {
                    $table->text('email_body')->nullable()->after('email_subject');
                }
                if (! Schema::hasColumn('notification_templates', 'wa_body')) {
                    $table->text('wa_body')->nullable()->after('email_body');
                }
                if (! Schema::hasColumn('notification_templates', 'available_placeholders')) {
                    $table->json('available_placeholders')->nullable()->after('wa_body');
                }
                if (! Schema::hasColumn('notification_templates', 'is_system')) {
                    $table->boolean('is_system')->default(false)->after('available_placeholders');
                }
                if (! Schema::hasColumn('notification_templates', 'is_active')) {
                    $table->boolean('is_active')->default(true)->after('is_system');
                }
                if (! Schema::hasColumn('notification_templates', 'updated_by')) {
                    $table->foreignId('updated_by')->nullable()->after('is_active')->constrained('users')->nullOnDelete();
                }
            });

            if (Schema::hasColumn('notification_templates', 'name') && Schema::hasColumn('notification_templates', 'key')) {
                DB::table('notification_templates')
                    ->whereNull('key')
                    ->update(['key' => DB::raw('name')]);
            }

            if ($driver === 'pgsql') {
                DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS notification_templates_key_unique ON notification_templates ("key")');
            }
        }

        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('type', 30)->default('user'); // user | role | all | system
                $table->json('target_roles')->nullable();
                $table->json('user_ids')->nullable();
                $table->string('category', 60)->default('general');
                $table->text('title')->nullable();
                $table->text('body')->nullable();
                $table->text('action_url')->nullable();
                $table->boolean('is_read')->default(false);
                $table->timestamp('read_at')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'is_read', 'created_at'], 'notifications_user_read_created_idx');
                $table->index(['type', 'created_at'], 'notifications_type_created_idx');
            });
        } else {
            if ($driver === 'pgsql') {
                DB::statement('ALTER TABLE notifications DROP CONSTRAINT IF EXISTS notifications_type_check');
                if (Schema::hasColumn('notifications', 'keterangan')) {
                    DB::statement('ALTER TABLE notifications ALTER COLUMN keterangan DROP NOT NULL');
                }
            }

            Schema::table('notifications', function (Blueprint $table) {
                if (! Schema::hasColumn('notifications', 'target_roles')) {
                    $table->json('target_roles')->nullable()->after('type');
                }
                if (! Schema::hasColumn('notifications', 'category')) {
                    $table->string('category', 60)->default('general')->after('user_ids');
                }
                if (! Schema::hasColumn('notifications', 'body')) {
                    $table->text('body')->nullable()->after('title');
                }
                if (! Schema::hasColumn('notifications', 'action_url')) {
                    $table->text('action_url')->nullable()->after('body');
                }
                if (! Schema::hasColumn('notifications', 'is_read')) {
                    $table->boolean('is_read')->default(false)->after('action_url');
                }
                if (! Schema::hasColumn('notifications', 'read_at')) {
                    $table->timestamp('read_at')->nullable()->after('is_read');
                }
            });

            if (Schema::hasColumn('notifications', 'keterangan') && Schema::hasColumn('notifications', 'body')) {
                DB::table('notifications')
                    ->whereNull('body')
                    ->whereNotNull('keterangan')
                    ->update(['body' => DB::raw('keterangan')]);
            }
            if (Schema::hasColumn('notifications', 'url') && Schema::hasColumn('notifications', 'action_url')) {
                DB::table('notifications')
                    ->whereNull('action_url')
                    ->whereNotNull('url')
                    ->update(['action_url' => DB::raw('url')]);
            }

            if ($driver === 'pgsql') {
                DB::statement('CREATE INDEX IF NOT EXISTS notifications_user_read_created_idx ON notifications (user_id, is_read, created_at)');
                DB::statement('CREATE INDEX IF NOT EXISTS notifications_type_created_idx ON notifications (type, created_at)');
            }
        }

        if (! Schema::hasTable('notification_user_reads')) {
            Schema::create('notification_user_reads', function (Blueprint $table) {
                $table->id();
                $table->foreignId('notification_id')->constrained('notifications')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->timestamp('read_at')->nullable();

                $table->unique(['notification_id', 'user_id']);
            });
        }

        if (! Schema::hasTable('notification_deliveries')) {
            Schema::create('notification_deliveries', function (Blueprint $table) {
                $table->id();
                $table->foreignId('notification_id')->nullable()->constrained('notifications')->cascadeOnDelete();
                $table->unsignedBigInteger('campaign_id')->nullable()->index();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('subject_type', 150)->nullable();
                $table->string('subject_id', 100)->nullable();
                $table->string('channel', 30); // in_app | email | whatsapp | broadcast
                $table->string('recipient_masked', 150)->nullable();
                $table->string('template_key', 120)->nullable();
                $table->string('idempotency_key', 100)->nullable()->unique();
                $table->string('status', 30)->default('pending'); // pending | sent | failed | skipped
                $table->unsignedSmallInteger('attempts')->default(0);
                $table->text('error_message')->nullable();
                $table->timestamp('sent_at')->nullable();
                $table->timestamps();

                $table->index(['subject_type', 'subject_id'], 'notif_deliveries_subject_idx');
                $table->index(['status', 'created_at'], 'notif_deliveries_status_created_idx');
            });
        } else {
            Schema::table('notification_deliveries', function (Blueprint $table) {
                if (! Schema::hasColumn('notification_deliveries', 'campaign_id')) {
                    $table->unsignedBigInteger('campaign_id')->nullable()->after('notification_id');
                }
                if (! Schema::hasColumn('notification_deliveries', 'subject_type')) {
                    $table->string('subject_type', 150)->nullable()->after('user_id');
                }
                if (! Schema::hasColumn('notification_deliveries', 'subject_id')) {
                    $table->string('subject_id', 100)->nullable()->after('subject_type');
                }
                if (! Schema::hasColumn('notification_deliveries', 'recipient_masked')) {
                    $table->string('recipient_masked', 150)->nullable()->after('channel');
                }
                if (! Schema::hasColumn('notification_deliveries', 'template_key')) {
                    $table->string('template_key', 120)->nullable()->after('recipient_masked');
                }
                if (! Schema::hasColumn('notification_deliveries', 'idempotency_key')) {
                    $table->string('idempotency_key', 100)->nullable()->after('template_key');
                }
                if (! Schema::hasColumn('notification_deliveries', 'attempts')) {
                    $table->unsignedSmallInteger('attempts')->default(0)->after('status');
                }
            });

            if ($driver === 'pgsql') {
                DB::statement('CREATE INDEX IF NOT EXISTS notification_deliveries_campaign_id_index ON notification_deliveries (campaign_id)');
                DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS notification_deliveries_idempotency_key_unique ON notification_deliveries (idempotency_key)');
                DB::statement('CREATE INDEX IF NOT EXISTS notif_deliveries_subject_idx ON notification_deliveries (subject_type, subject_id)');
                DB::statement('CREATE INDEX IF NOT EXISTS notif_deliveries_status_created_idx ON notification_deliveries (status, created_at)');
            }
        }

        if (! Schema::hasTable('user_notification_preferences')) {
            Schema::create('user_notification_preferences', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('category', 60);
                $table->string('channel', 30);
                $table->boolean('is_enabled')->default(true);
                $table->timestamps();

                $table->unique(['user_id', 'category', 'channel'], 'uq_user_notif_pref');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_notification_preferences');
        Schema::dropIfExists('notification_deliveries');
        Schema::dropIfExists('notification_user_reads');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('notification_templates');
    }
};
