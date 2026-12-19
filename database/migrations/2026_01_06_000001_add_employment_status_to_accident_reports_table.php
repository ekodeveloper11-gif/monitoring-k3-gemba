<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accident_reports', function (Blueprint $table) {
            if (! Schema::hasColumn('accident_reports', 'employment_status')) {
                $table->string('employment_status', 40)
                    ->nullable()
                    ->after('victim_position')
                    ->comment('Status kepegawaian: tetap, kontrak, outsourcing, magang');
                $table->index('employment_status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('accident_reports', function (Blueprint $table) {
            if (Schema::hasColumn('accident_reports', 'employment_status')) {
                $table->dropIndex(['employment_status']);
                $table->dropColumn('employment_status');
            }
        });
    }
};
