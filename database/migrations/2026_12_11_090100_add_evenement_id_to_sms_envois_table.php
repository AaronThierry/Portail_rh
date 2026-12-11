<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sms_envois', function (Blueprint $table) {
            $table->foreignId('evenement_id')->nullable()->after('personnel_id')->constrained('evenements')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('sms_envois', function (Blueprint $table) {
            $table->dropConstrainedForeignId('evenement_id');
        });
    }
};
