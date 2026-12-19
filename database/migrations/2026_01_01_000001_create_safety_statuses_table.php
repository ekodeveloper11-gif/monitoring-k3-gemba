<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('safety_statuses', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique(); // ok, env_issue, k3_issue
            $table->string('name', 100);
            $table->string('color_hex', 20)->default('#16a34a');
            $table->string('description')->nullable();
            $table->boolean('requires_photo')->default(false);
            $table->boolean('triggers_notification')->default(false);
            $table->enum('priority', ['normal', 'high', 'critical'])->default('normal');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('safety_statuses');
    }
};
