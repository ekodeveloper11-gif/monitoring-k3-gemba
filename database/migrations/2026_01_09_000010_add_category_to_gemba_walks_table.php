<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gemba_walks', function (Blueprint $table) {
            $table->string('category', 20)->default('k3')->after('document_number')->index();
        });
    }

    public function down(): void
    {
        Schema::table('gemba_walks', function (Blueprint $table) {
            $table->dropIndex(['category']);
            $table->dropColumn('category');
        });
    }
};
