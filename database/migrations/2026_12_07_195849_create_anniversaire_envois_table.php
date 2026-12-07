<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('anniversaire_envois', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entreprise_id')->nullable()->constrained('entreprises')->onDelete('cascade');
            $table->foreignId('personnel_id')->constrained('personnels')->onDelete('cascade');

            $table->date('date');
            $table->boolean('sms_tente')->default(false);
            $table->boolean('sms_ok')->nullable();
            $table->string('sms_erreur')->nullable();

            $table->timestamps();

            $table->index(['entreprise_id', 'date']);
            $table->index(['personnel_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anniversaire_envois');
    }
};
