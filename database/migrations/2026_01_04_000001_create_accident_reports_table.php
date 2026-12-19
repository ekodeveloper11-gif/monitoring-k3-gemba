<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accident_reports', function (Blueprint $table) {
            $table->id();
            $table->string('report_number', 50)->unique();
            $table->foreignId('safety_incident_id')->nullable()->constrained('safety_incidents')->nullOnDelete();

            // A. Klasifikasi Kecelakaan Kerja
            $table->enum('accident_classification', ['workplace_incident', 'commuting_accident']);

            // B. Kategori Kecelakaan Kerja
            $table->enum('accident_category', [
                'fatality',
                'lti',
                'mtc',
                'fac',
                'nearmiss',
                'property_damage',
            ]);

            // C. Keterangan Tenaga Kerja Penderita
            $table->string('victim_name', 150);
            $table->date('victim_birth_date')->nullable();
            $table->enum('victim_gender', ['laki_laki', 'perempuan']);
            $table->foreignId('department_id')->constrained('departments')->restrictOnDelete();
            $table->string('victim_position', 120);

            // D. Tempat dan Waktu Terjadinya Kecelakaan
            $table->string('area_location', 200);
            $table->date('incident_date');
            $table->time('incident_time');
            $table->string('shift', 30)->nullable();
            $table->string('injured_body_part', 200)->nullable();
            $table->boolean('using_ppe')->default(true);
            $table->string('no_ppe_reason', 255)->nullable();
            $table->decimal('lost_time_value', 8, 2)->nullable();
            $table->enum('lost_time_unit', ['jam', 'hari'])->nullable();
            $table->string('damaged_property', 255)->nullable();
            $table->decimal('estimated_loss', 15, 2)->nullable();

            // E. Kronologi & Penyebab Utama
            $table->text('chronology_and_root_cause');

            // F. Tindakan Perbaikan dan Pencegahan
            $table->text('corrective_action')->nullable();
            $table->text('preventive_action')->nullable();

            // G. Saksi
            $table->string('witness_1', 120)->nullable();
            $table->string('witness_2', 120)->nullable();
            $table->string('witness_3', 120)->nullable();

            // Lampiran & Pengesahan
            $table->string('photo_path')->nullable();
            $table->string('report_city', 100)->default('Cikarang');
            $table->date('report_date');
            $table->string('reporter_name', 120);
            $table->string('supervisor_name', 120)->nullable();
            $table->string('p2k3_reviewer_name', 120)->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['department_id', 'incident_date']);
            $table->index(['accident_classification', 'accident_category']);
            $table->index('incident_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accident_reports');
    }
};
