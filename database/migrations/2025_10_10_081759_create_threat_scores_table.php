<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('threat_scores', function (Blueprint $table) {
        $table->id();
        $table->ipAddress('ip_address')->unique();
        $table->integer('score')->default(0);
        $table->json('details')->nullable(); // Untuk menyimpan alasan kenapa skor bertambah
        $table->string('status')->default('monitoring'); // Status: monitoring, alerted, blocked
        $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('threat_scores');
    }
};
