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
        $teams = (bool) config('permission.teams', false);
        $tableNames = config('permission.table_names', [
            'roles' => 'roles',
            'permissions' => 'permissions',
            'model_has_permissions' => 'model_has_permissions',
            'model_has_roles' => 'model_has_roles',
            'role_has_permissions' => 'role_has_permissions',
        ]);
        $columnNames = config('permission.column_names', [
            'role_pivot_key' => null,
            'permission_pivot_key' => null,
            'model_morph_key' => 'model_id',
            'team_foreign_key' => 'team_id',
        ]);
        $pivotRole = $columnNames['role_pivot_key'] ?? 'role_id';
        $pivotPermission = $columnNames['permission_pivot_key'] ?? 'permission_id';
        $modelMorphKey = $columnNames['model_morph_key'] ?? 'model_id';
        $teamForeignKey = $columnNames['team_foreign_key'] ?? 'team_id';

        if (! Schema::hasTable('iam_permission_groups')) {
            Schema::create('iam_permission_groups', function (Blueprint $table) {
                $table->id();
                $table->foreignId('parent_id')->nullable()->constrained('iam_permission_groups')->nullOnDelete();
                $table->string('name', 100)->unique();
                $table->string('slug', 100)->unique();
                $table->string('display_name', 150)->nullable();
                $table->text('description')->nullable();
                $table->string('icon', 50)->nullable();
                $table->string('color', 20)->nullable();
                $table->smallInteger('sort_order')->default(0)->index();
                $table->boolean('is_active')->default(true);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        } else {
            Schema::table('iam_permission_groups', function (Blueprint $table) {
                if (! Schema::hasColumn('iam_permission_groups', 'parent_id')) {
                    $table->foreignId('parent_id')->nullable()->after('id')->constrained('iam_permission_groups')->nullOnDelete();
                }
                if (! Schema::hasColumn('iam_permission_groups', 'slug')) {
                    $table->string('slug', 100)->nullable()->after('name');
                }
            });

            if (Schema::hasColumn('iam_permission_groups', 'slug') && Schema::hasColumn('iam_permission_groups', 'name')) {
                DB::table('iam_permission_groups')
                    ->whereNull('slug')
                    ->update(['slug' => DB::raw('name')]);
            }

            if ($driver === 'pgsql') {
                DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS iam_permission_groups_slug_unique ON iam_permission_groups (slug)');
            }
        }

        if (! Schema::hasTable($tableNames['permissions'])) {
            Schema::create($tableNames['permissions'], function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->foreignId('group_id')->nullable()->constrained('iam_permission_groups')->nullOnDelete();
                $table->string('name');
                $table->string('display_name', 150)->nullable();
                $table->string('module', 80)->nullable()->index();
                $table->string('action', 60)->nullable();
                $table->string('guard_name');
                $table->boolean('is_system')->default(false);
                $table->timestamps();

                $table->unique(['name', 'guard_name']);
            });
        } else {
            Schema::table($tableNames['permissions'], function (Blueprint $table) use ($tableNames) {
                if (! Schema::hasColumn($tableNames['permissions'], 'group_id')) {
                    $table->foreignId('group_id')->nullable()->after('id')->constrained('iam_permission_groups')->nullOnDelete();
                }
                if (! Schema::hasColumn($tableNames['permissions'], 'display_name')) {
                    $table->string('display_name', 150)->nullable()->after('name');
                }
                if (! Schema::hasColumn($tableNames['permissions'], 'module')) {
                    $table->string('module', 80)->nullable()->after('display_name');
                }
                if (! Schema::hasColumn($tableNames['permissions'], 'action')) {
                    $table->string('action', 60)->nullable()->after('module');
                }
                if (! Schema::hasColumn($tableNames['permissions'], 'is_system')) {
                    $table->boolean('is_system')->default(false)->after('guard_name');
                }
            });

            if ($driver === 'pgsql') {
                DB::statement("CREATE INDEX IF NOT EXISTS permissions_module_index ON {$tableNames['permissions']} (module)");
            }
        }

        if (! Schema::hasTable($tableNames['roles'])) {
            Schema::create($tableNames['roles'], function (Blueprint $table) use ($teams, $teamForeignKey) {
                $table->bigIncrements('id');
                if ($teams || config('permission.testing')) {
                    $table->unsignedBigInteger($teamForeignKey)->nullable();
                    $table->index($teamForeignKey, 'roles_team_foreign_key_index');
                }
                $table->string('name');
                $table->unsignedSmallInteger('level')->default(10)->index();
                $table->text('description')->nullable();
                $table->boolean('is_system')->default(false);
                $table->string('guard_name');
                $table->timestamps();

                if ($teams || config('permission.testing')) {
                    $table->unique([$teamForeignKey, 'name', 'guard_name']);
                } else {
                    $table->unique(['name', 'guard_name']);
                }
            });
        } else {
            Schema::table($tableNames['roles'], function (Blueprint $table) use ($tableNames) {
                if (! Schema::hasColumn($tableNames['roles'], 'level')) {
                    $table->unsignedSmallInteger('level')->default(10)->after('name');
                }
                if (! Schema::hasColumn($tableNames['roles'], 'description')) {
                    $table->text('description')->nullable()->after('level');
                }
                if (! Schema::hasColumn($tableNames['roles'], 'is_system')) {
                    $table->boolean('is_system')->default(false)->after('description');
                }
            });
        }

        if (! Schema::hasTable($tableNames['model_has_permissions'])) {
            Schema::create($tableNames['model_has_permissions'], function (Blueprint $table) use ($tableNames, $pivotPermission, $modelMorphKey, $teams, $teamForeignKey) {
                $table->unsignedBigInteger($pivotPermission);
                $table->string('model_type');
                $table->unsignedBigInteger($modelMorphKey);
                $table->index([$modelMorphKey, 'model_type'], 'model_has_permissions_model_id_model_type_index');

                $table->foreign($pivotPermission)
                    ->references('id')
                    ->on($tableNames['permissions'])
                    ->onDelete('cascade');

                if ($teams) {
                    $table->unsignedBigInteger($teamForeignKey);
                    $table->index($teamForeignKey, 'model_has_permissions_team_foreign_key_index');
                    $table->primary([$teamForeignKey, $pivotPermission, $modelMorphKey, 'model_type'], 'model_has_permissions_permission_model_type_primary');
                } else {
                    $table->primary([$pivotPermission, $modelMorphKey, 'model_type'], 'model_has_permissions_permission_model_type_primary');
                }
            });
        }

        if (! Schema::hasTable($tableNames['model_has_roles'])) {
            Schema::create($tableNames['model_has_roles'], function (Blueprint $table) use ($tableNames, $pivotRole, $modelMorphKey, $teams, $teamForeignKey) {
                $table->unsignedBigInteger($pivotRole);
                $table->string('model_type');
                $table->unsignedBigInteger($modelMorphKey);
                $table->index([$modelMorphKey, 'model_type'], 'model_has_roles_model_id_model_type_index');

                $table->foreign($pivotRole)
                    ->references('id')
                    ->on($tableNames['roles'])
                    ->onDelete('cascade');

                if ($teams) {
                    $table->unsignedBigInteger($teamForeignKey);
                    $table->index($teamForeignKey, 'model_has_roles_team_foreign_key_index');
                    $table->primary([$teamForeignKey, $pivotRole, $modelMorphKey, 'model_type'], 'model_has_roles_role_model_type_primary');
                } else {
                    $table->primary([$pivotRole, $modelMorphKey, 'model_type'], 'model_has_roles_role_model_type_primary');
                }
            });
        }

        if (! Schema::hasTable($tableNames['role_has_permissions'])) {
            Schema::create($tableNames['role_has_permissions'], function (Blueprint $table) use ($tableNames, $pivotRole, $pivotPermission) {
                $table->unsignedBigInteger($pivotPermission);
                $table->unsignedBigInteger($pivotRole);

                $table->foreign($pivotPermission)
                    ->references('id')
                    ->on($tableNames['permissions'])
                    ->onDelete('cascade');

                $table->foreign($pivotRole)
                    ->references('id')
                    ->on($tableNames['roles'])
                    ->onDelete('cascade');

                $table->primary([$pivotPermission, $pivotRole], 'role_has_permissions_permission_id_role_id_primary');
            });
        }

        if (! Schema::hasTable('iam_user_overrides')) {
            Schema::create('iam_user_overrides', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
                $table->string('effect', 10)->default('allow'); // allow | deny
                $table->text('reason')->nullable();
                $table->foreignId('granted_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('expires_at')->nullable();
                $table->boolean('is_active')->default(true);
                $table->json('metadata')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->unique(['user_id', 'permission_id'], 'uq_iam_user_override_pair');
                $table->index(['user_id', 'effect', 'expires_at'], 'idx_iam_user_override_eval');
            });
        } else {
            Schema::table('iam_user_overrides', function (Blueprint $table) {
                if (! Schema::hasColumn('iam_user_overrides', 'effect')) {
                    $table->string('effect', 10)->default('allow')->after('permission_id');
                }
            });

            if (Schema::hasColumn('iam_user_overrides', 'type') && Schema::hasColumn('iam_user_overrides', 'effect')) {
                DB::table('iam_user_overrides')
                    ->whereNull('effect')
                    ->whereNotNull('type')
                    ->update(['effect' => DB::raw('type')]);
            }

            if ($driver === 'pgsql') {
                DB::statement('CREATE INDEX IF NOT EXISTS idx_iam_user_override_eval ON iam_user_overrides (user_id, effect, expires_at)');
            }
        }

        if (! Schema::hasTable('iam_role_menu_permissions')) {
            Schema::create('iam_role_menu_permissions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
                $table->string('menu_key', 150);
                $table->string('route_name', 200)->nullable();
                $table->boolean('is_visible')->default(true);
                $table->boolean('can_access')->default(true);
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['role_id', 'menu_key'], 'uq_iam_role_menu');
            });
        }

        if (! Schema::hasTable('iam_feature_flags')) {
            Schema::create('iam_feature_flags', function (Blueprint $table) {
                $table->id();
                $table->string('key', 100)->unique();
                $table->string('display_name', 150);
                $table->text('description')->nullable();
                $table->boolean('is_enabled')->default(false)->index();
                $table->unsignedTinyInteger('rollout_percentage')->default(100);
                $table->json('conditions')->nullable();
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('ends_at')->nullable();
                $table->string('category', 50)->default('general')->index();
                $table->json('metadata')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        } else {
            Schema::table('iam_feature_flags', function (Blueprint $table) {
                if (! Schema::hasColumn('iam_feature_flags', 'rollout_percentage')) {
                    $table->unsignedTinyInteger('rollout_percentage')->default(100)->after('is_enabled');
                }
                if (! Schema::hasColumn('iam_feature_flags', 'conditions')) {
                    $table->json('conditions')->nullable()->after('rollout_percentage');
                }
                if (! Schema::hasColumn('iam_feature_flags', 'starts_at')) {
                    $table->timestamp('starts_at')->nullable()->after('conditions');
                }
                if (! Schema::hasColumn('iam_feature_flags', 'ends_at')) {
                    $table->timestamp('ends_at')->nullable()->after('starts_at');
                }
            });
        }

        if (! Schema::hasTable('iam_feature_flag_targets')) {
            Schema::create('iam_feature_flag_targets', function (Blueprint $table) {
                $table->id();
                $table->foreignId('feature_flag_id')->constrained('iam_feature_flags')->cascadeOnDelete();
                $table->string('target_type', 20); // role | user
                $table->unsignedBigInteger('target_id');
                $table->boolean('is_enabled')->default(true);
                $table->text('reason')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['feature_flag_id', 'target_type', 'target_id'], 'uq_iam_ff_target');
                $table->index(['target_type', 'target_id']);
            });
        }

        if (! Schema::hasTable('iam_settings')) {
            Schema::create('iam_settings', function (Blueprint $table) {
                $table->id();
                $table->string('key', 150)->unique();
                $table->text('value')->nullable();
                $table->string('type', 20)->default('string');
                $table->string('group', 50)->default('general')->index();
                $table->string('display_name', 200)->nullable();
                $table->text('description')->nullable();
                $table->boolean('is_public')->default(false);
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('iam_access_requests')) {
            Schema::create('iam_access_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('requester_id')->constrained('users')->cascadeOnDelete();
                $table->string('request_type', 30);
                $table->string('target_type', 30);
                $table->unsignedBigInteger('target_id')->nullable();
                $table->string('target_name', 150)->nullable();
                $table->text('reason');
                $table->text('business_justification')->nullable();
                $table->string('requested_duration', 50)->nullable();
                $table->timestamp('requested_expires_at')->nullable();
                $table->string('priority', 10)->default('medium')->index();
                $table->string('status', 20)->default('submitted')->index();
                $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
                $table->text('reviewer_notes')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamp('applied_at')->nullable();
                $table->foreignId('applied_by')->nullable()->constrained('users')->nullOnDelete();
                $table->json('metadata')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->index('requester_id');
                $table->index('reviewer_id');
                $table->index('created_at');
            });
        }

        if (! Schema::hasTable('iam_access_request_comments')) {
            Schema::create('iam_access_request_comments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('access_request_id')->constrained('iam_access_requests')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->text('comment');
                $table->boolean('is_internal')->default(false);
                $table->timestamps();

                $table->index('access_request_id');
            });
        }
    }

    public function down(): void
    {
        $tableNames = config('permission.table_names', [
            'roles' => 'roles',
            'permissions' => 'permissions',
            'model_has_permissions' => 'model_has_permissions',
            'model_has_roles' => 'model_has_roles',
            'role_has_permissions' => 'role_has_permissions',
        ]);

        Schema::dropIfExists('iam_access_request_comments');
        Schema::dropIfExists('iam_access_requests');
        Schema::dropIfExists('iam_settings');
        Schema::dropIfExists('iam_feature_flag_targets');
        Schema::dropIfExists('iam_feature_flags');
        Schema::dropIfExists('iam_role_menu_permissions');
        Schema::dropIfExists('iam_user_overrides');
        Schema::dropIfExists($tableNames['role_has_permissions']);
        Schema::dropIfExists($tableNames['model_has_roles']);
        Schema::dropIfExists($tableNames['model_has_permissions']);
        Schema::dropIfExists($tableNames['roles']);
        Schema::dropIfExists($tableNames['permissions']);
        Schema::dropIfExists('iam_permission_groups');
    }
};
