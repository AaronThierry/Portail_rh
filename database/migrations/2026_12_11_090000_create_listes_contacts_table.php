<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('listes_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entreprise_id')->nullable()->constrained('entreprises')->onDelete('cascade');
            $table->string('nom');
            $table->text('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['entreprise_id']);
        });

        Schema::create('liste_contact_personnel', function (Blueprint $table) {
            $table->id();
            $table->foreignId('liste_contact_id')->constrained('listes_contacts')->onDelete('cascade');
            $table->foreignId('personnel_id')->constrained('personnels')->onDelete('cascade');
            $table->timestamps();

            $table->unique(['liste_contact_id', 'personnel_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('liste_contact_personnel');
        Schema::dropIfExists('listes_contacts');
    }
};
