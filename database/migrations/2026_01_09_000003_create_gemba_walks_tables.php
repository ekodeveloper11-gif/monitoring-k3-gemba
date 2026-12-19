<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gemba_walks', function (Blueprint $table) {
            $table->id();
            $table->string('document_number', 50)->unique();
            $table->foreignId('auditor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('gemba_location_id')->constrained('gemba_locations')->restrictOnDelete();
            $table->date('inspection_date');
            $table->string('status', 20)->default('draft')->index(); // draft, pending, approved, rejected
            $table->text('notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('gemba_walk_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gemba_walk_id')->constrained('gemba_walks')->cascadeOnDelete();
            $table->foreignId('inspection_template_id')->constrained('inspection_templates')->cascadeOnDelete();
            $table->foreignId('inspection_template_item_id')->constrained('inspection_template_items')->cascadeOnDelete();
            $table->string('result', 15); // ok, not_ok, na
            $table->text('finding_notes')->nullable();
            $table->json('photo_paths')->nullable();
            $table->timestamps();

            $table->unique(['gemba_walk_id', 'inspection_template_item_id'], 'gemba_walk_item_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gemba_walk_results');
        Schema::dropIfExists('gemba_walks');
    }
};
