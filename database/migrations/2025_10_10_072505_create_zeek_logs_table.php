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
        Schema::create('zeek_logs', function (Blueprint $table) {
		$table->id();
       		$table->string('uid')->unique(); // Unique ID dari Zeek
        	$table->decimal('ts', 18, 6);   // Timestamp
        	$table->ipAddress('source_ip');
        	$table->integer('source_port');
        	$table->ipAddress('destination_ip');
        	$table->integer('destination_port');
        	$table->string('proto');
        	$table->string('service')->nullable();
        	$table->string('conn_state');
        	$table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('zeek_logs');
    }
};
