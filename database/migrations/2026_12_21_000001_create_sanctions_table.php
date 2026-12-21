<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sanctions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('personne_id');
            $table->string('type');
            $table->text('motif');
            $table->date('date_sanction');
            $table->date('date_fin')->nullable();
            $table->text('observations')->nullable();
            $table->uuid('created_by')->nullable();
            $table->uuid('modified_by')->nullable();
            $table->timestamps();

            $table->foreign('personne_id')->references('id')->on('personnes')->cascadeOnDelete();
            $table->foreign('created_by')->references('id')->on('users')->nullOnDelete();
            $table->foreign('modified_by')->references('id')->on('users')->nullOnDelete();
            $table->index(['personne_id', 'date_sanction']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sanctions');
    }
};
