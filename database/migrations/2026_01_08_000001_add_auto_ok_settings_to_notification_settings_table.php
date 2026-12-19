<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notification_settings', function (Blueprint $table) {
            $table->boolean('auto_ok_enabled')->default(false)->after('lti_baseline_date');
            $table->string('auto_ok_time', 5)->default('17:00')->after('auto_ok_enabled');
            $table->boolean('auto_ok_include_weekends')->default(false)->after('auto_ok_time');
            $table->timestamp('auto_ok_last_run_at')->nullable()->after('auto_ok_include_weekends');
        });
    }

    public function down(): void
    {
        Schema::table('notification_settings', function (Blueprint $table) {
            $table->dropColumn([
                'auto_ok_enabled',
                'auto_ok_time',
                'auto_ok_include_weekends',
                'auto_ok_last_run_at',
            ]);
        });
    }
};
