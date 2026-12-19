<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gemba_walk_results', function (Blueprint $table) {
            $table->date('target_date')->nullable()->after('pic_user_id');
            $table->text('corrective_action')->nullable()->after('target_date');
            $table->json('corrective_photo_paths')->nullable()->after('corrective_action');
            $table->string('corrective_status', 20)->default('open')->index()->after('corrective_photo_paths');
            $table->foreignId('corrective_updated_by')->nullable()->after('corrective_status')->constrained('users')->nullOnDelete();
            $table->timestamp('corrective_completed_at')->nullable()->after('corrective_updated_by');
        });
    }

    public function down(): void
    {
        Schema::table('gemba_walk_results', function (Blueprint $table) {
            $table->dropConstrainedForeignId('corrective_updated_by');
            $table->dropColumn([
                'target_date',
                'corrective_action',
                'corrective_photo_paths',
                'corrective_status',
                'corrective_completed_at',
            ]);
        });
    }
};
