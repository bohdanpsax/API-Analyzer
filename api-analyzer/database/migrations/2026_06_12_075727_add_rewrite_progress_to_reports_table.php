<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->integer('rewrite_progress')->default(0)->after('status');
            $table->string('rewrite_status_message')->nullable()->after('rewrite_progress');
        });
    }

    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->dropColumn(['rewrite_progress', 'rewrite_status_message']);
        });
    }
};