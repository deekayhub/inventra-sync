<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            if (! Schema::hasColumn('tenants', 'stripe_id')) {
                $table->string('stripe_id')->nullable()->index();
            }
            if (! Schema::hasColumn('tenants', 'pm_type')) {
                $table->string('pm_type')->nullable();
            }
            if (! Schema::hasColumn('tenants', 'pm_last_four')) {
                $table->string('pm_last_four', 4)->nullable();
            }
            if (! Schema::hasColumn('tenants', 'trial_ends_at')) {
                $table->timestamp('trial_ends_at')->nullable();
            }
        });

        Schema::table('subscriptions', function (Blueprint $table): void {
            if (! Schema::hasColumn('subscriptions', 'tenant_id')) {
                $table->string('tenant_id')->nullable()->after('id')->index();
            }
        });

        // Cashier subscriptions were published for users (user_id). For tenant-billable mode we need tenant_id.
        // Make user_id nullable when possible without requiring doctrine/dbal.
        if (Schema::hasColumn('subscriptions', 'user_id')) {
            $driver = Schema::getConnection()->getDriverName();

            try {
                if ($driver === 'mysql') {
                    DB::statement('ALTER TABLE subscriptions MODIFY user_id BIGINT UNSIGNED NULL');
                } elseif ($driver === 'pgsql') {
                    DB::statement('ALTER TABLE subscriptions ALTER COLUMN user_id DROP NOT NULL');
                }
            } catch (Throwable) {
                // Leave as-is; local trial mode does not require Cashier subscription rows.
            }
        }
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table): void {
            if (Schema::hasColumn('subscriptions', 'tenant_id')) {
                $table->dropColumn('tenant_id');
            }
        });

        Schema::table('tenants', function (Blueprint $table): void {
            $columns = ['trial_ends_at', 'pm_last_four', 'pm_type', 'stripe_id'];
            foreach ($columns as $column) {
                if (Schema::hasColumn('tenants', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
