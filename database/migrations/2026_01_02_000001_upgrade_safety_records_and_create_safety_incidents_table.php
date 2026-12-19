<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Buat tabel detail kejadian (One-to-Many dari safety_records)
        Schema::create('safety_incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('safety_record_id')->constrained('safety_records')->cascadeOnDelete();
            $table->time('incident_time')->nullable()->comment('Jam kejadian (HH:MM)');
            $table->enum('category', ['env_issue', 'k3_issue']);
            $table->string('location', 150)->nullable()->comment('Area / lokasi spesifik kejadian');
            $table->text('notes');
            $table->string('photo_path')->comment('Wajib ada foto bukti pada disk public: safety_photos/...');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['safety_record_id', 'category']);
            $table->index(['category', 'created_at']);
        });

        // 2. Migrasikan data temuan existing (Oranye/Merah) dari safety_records ke safety_incidents agar tidak hilang
        if (Schema::hasColumn('safety_records', 'status')) {
            $existingIssues = DB::table('safety_records')
                ->whereIn('status', ['env_issue', 'k3_issue'])
                ->get();

            foreach ($existingIssues as $record) {
                DB::table('safety_incidents')->insert([
                    'safety_record_id' => $record->id,
                    'incident_time' => null,
                    'category' => $record->status,
                    'location' => null,
                    'notes' => $record->notes ?: 'Temuan tercatat sebelum pembaruan multi-kejadian.',
                    'photo_path' => $record->photo_path ?: '',
                    'created_by' => $record->created_by,
                    'updated_by' => $record->updated_by,
                    'created_at' => $record->created_at ?? now(),
                    'updated_at' => $record->updated_at ?? now(),
                ]);
            }

            // 3. Hapus index lama yang merujuk kolom status sebelum rename
            Schema::table('safety_records', function (Blueprint $table) {
                $table->dropIndex(['record_date', 'status']);
                $table->dropIndex(['department_id', 'status']);
            });

            // 4. Rename status -> overall_status
            Schema::table('safety_records', function (Blueprint $table) {
                $table->renameColumn('status', 'overall_status');
            });
        }

        // 5. Tambahkan kolom incidents_count dan index baru
        Schema::table('safety_records', function (Blueprint $table) {
            if (! Schema::hasColumn('safety_records', 'incidents_count')) {
                $table->unsignedInteger('incidents_count')->default(0)->after('overall_status');
            }

            $table->index(['record_date', 'overall_status']);
            $table->index(['department_id', 'overall_status']);
        });

        // 6. Sinkronkan jumlah incidents_count pada header safety_records
        $incidentCounts = DB::table('safety_incidents')
            ->selectRaw('safety_record_id, COUNT(*) as total')
            ->groupBy('safety_record_id')
            ->pluck('total', 'safety_record_id');

        foreach ($incidentCounts as $recordId => $total) {
            DB::table('safety_records')
                ->where('id', $recordId)
                ->update(['incidents_count' => (int) $total]);
        }
    }

    public function down(): void
    {
        Schema::table('safety_records', function (Blueprint $table) {
            $table->dropIndex(['record_date', 'overall_status']);
            $table->dropIndex(['department_id', 'overall_status']);

            if (Schema::hasColumn('safety_records', 'incidents_count')) {
                $table->dropColumn('incidents_count');
            }
        });

        if (Schema::hasColumn('safety_records', 'overall_status')) {
            Schema::table('safety_records', function (Blueprint $table) {
                $table->renameColumn('overall_status', 'status');
            });

            Schema::table('safety_records', function (Blueprint $table) {
                $table->index(['record_date', 'status']);
                $table->index(['department_id', 'status']);
            });
        }

        Schema::dropIfExists('safety_incidents');
    }
};
