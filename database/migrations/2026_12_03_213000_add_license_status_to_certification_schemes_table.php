<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('certification_schemes', function (Blueprint $table): void {
            $table->string('license_status')->default('Okupasi Nasional')->after('type');
        });
    }

    public function down(): void
    {
        Schema::table('certification_schemes', function (Blueprint $table): void {
            $table->dropColumn('license_status');
        });
    }
};
