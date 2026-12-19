<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('safety_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->date('record_date');
            $table->enum('status', ['ok', 'env_issue', 'k3_issue']);
            $table->text('notes')->nullable();
            $table->string('photo_path')->nullable()->comment('Path relatif pada disk public: safety_photos/...');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['department_id', 'record_date'], 'safety_records_dept_date_unique');
            $table->index(['record_date', 'status']);
            $table->index(['department_id', 'status']);
        });

        // Tabel Audit Trail historis untuk kebutuhan bukti audit ISO / K3
        Schema::create('safety_record_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('safety_record_id')->nullable()->index();
            $table->foreignId('department_id')->constrained('departments')->cascadeOnDelete();
            $table->date('record_date');
            $table->enum('action', ['created', 'updated', 'deleted']);
            $table->string('old_status', 30)->nullable();
            $table->string('new_status', 30)->nullable();
            $table->text('old_notes')->nullable();
            $table->text('new_notes')->nullable();
            $table->string('old_photo_path')->nullable();
            $table->string('new_photo_path')->nullable();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['department_id', 'record_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('safety_record_logs');
        Schema::dropIfExists('safety_records');
    }
};
