<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->boolean('show_in_calendar')->default(false)->after('is_active');
            $table->boolean('show_in_gemba')->default(true)->after('show_in_calendar');
        });

        // Migrasi data eksisting dengan aman:
        // - Departemen yang sebelumnya aktif -> tampil di Kalender K3 & Gemba Walk
        // - Departemen yang sebelumnya nonaktif -> tetap tidak tampil di Kalender K3, namun tampil di Gemba Walk
        DB::table('departments')->update([
            'show_in_calendar' => DB::raw('is_active'),
            'show_in_gemba' => true,
            'is_active' => true,
        ]);

        Schema::table('gemba_walks', function (Blueprint $table) {
            $table->foreignId('department_id')->nullable()->after('gemba_location_id')->constrained('departments')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('gemba_walks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('department_id');
        });

        Schema::table('departments', function (Blueprint $table) {
            $table->dropColumn(['show_in_calendar', 'show_in_gemba']);
        });
    }
};
