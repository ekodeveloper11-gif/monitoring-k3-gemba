<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('home_gemba_location_id')
                ->nullable()
                ->after('department_id')
                ->constrained('gemba_locations')
                ->nullOnDelete();
        });

        Schema::create('gemba_schedules', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->foreignId('auditor_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('gemba_location_id')->constrained('gemba_locations')->cascadeOnDelete();
            $table->string('category', 20)->default('k3');
            $table->foreignId('inspection_template_id')->nullable()->constrained('inspection_templates')->nullOnDelete();
            $table->foreignId('gemba_walk_id')->nullable()->constrained('gemba_walks')->nullOnDelete();
            $table->string('status', 20)->default('pending');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['year', 'month', 'auditor_id']);
            $table->index(['year', 'month', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gemba_schedules');

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('home_gemba_location_id');
        });
    }
};
