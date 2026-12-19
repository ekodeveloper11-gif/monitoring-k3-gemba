<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accident_reports', function (Blueprint $table) {
            if (! Schema::hasColumn('accident_reports', 'photo_paths')) {
                $table->json('photo_paths')->nullable()->after('photo_path');
            }
        });

        // Backfill foto existing (photo_path tunggal) ke array JSON photo_paths
        $existing = DB::table('accident_reports')
            ->whereNotNull('photo_path')
            ->where('photo_path', '!=', '')
            ->get(['id', 'photo_path']);

        foreach ($existing as $row) {
            DB::table('accident_reports')
                ->where('id', $row->id)
                ->update(['photo_paths' => json_encode([$row->photo_path])]);
        }
    }

    public function down(): void
    {
        Schema::table('accident_reports', function (Blueprint $table) {
            if (Schema::hasColumn('accident_reports', 'photo_paths')) {
                $table->dropColumn('photo_paths');
            }
        });
    }
};
