<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('safety_incidents', function (Blueprint $table) {
            if (! Schema::hasColumn('safety_incidents', 'k3_category')) {
                $table->string('k3_category', 40)
                    ->nullable()
                    ->after('category')
                    ->comment('Kategori keparahan kecelakaan K3: fatality, lti, mtc, fac, nearmiss, property_damage');
                $table->index('k3_category');
            }
        });
    }

    public function down(): void
    {
        Schema::table('safety_incidents', function (Blueprint $table) {
            if (Schema::hasColumn('safety_incidents', 'k3_category')) {
                $table->dropIndex(['k3_category']);
                $table->dropColumn('k3_category');
            }
        });
    }
};
