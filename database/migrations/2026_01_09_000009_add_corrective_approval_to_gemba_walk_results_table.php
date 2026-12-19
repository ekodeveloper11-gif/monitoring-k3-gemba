<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gemba_walk_results', function (Blueprint $table) {
            $table->foreignId('corrective_approved_by')
                ->nullable()
                ->after('corrective_completed_at')
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('corrective_approved_at')
                ->nullable()
                ->after('corrective_approved_by');
        });
    }

    public function down(): void
    {
        Schema::table('gemba_walk_results', function (Blueprint $table) {
            $table->dropConstrainedForeignId('corrective_approved_by');
            $table->dropColumn('corrective_approved_at');
        });
    }
};
