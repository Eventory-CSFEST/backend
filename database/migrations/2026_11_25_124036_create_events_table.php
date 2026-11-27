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
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('created_by')->constrained('users')->onDelete('cascade');
            $table->string('title');
            $table->text('description');
            $table->string('thumbnail')->nullable();
            $table->enum('type', ['on-site', 'online'])->default('on-site');
            $table->string('location_or_link'); // Alamat gedung atau link Zoom/Meet
            $table->dateTime('event_date');
            $table->dateTime('end_date');

            // Pengaturan Sertifikat
            $table->boolean('has_certificate')->default(false);
            $table->string('certificate_template')->nullable(); // Path file gambar template sertifikat

            // Token unik untuk URL QR Code Presensi
            $table->string('qr_token')->unique();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
