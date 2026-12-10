<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sensor_logs', function (Blueprint $table) {
            $table->id();
            $table->float('temperature');                       // °C
            $table->float('humidity');                          // %
            $table->boolean('motion_detected')->default(false);
            $table->string('room_status', 30);                  // Kosong | Terdeteksi Gerakan
            $table->string('condition_status', 20);             // Nyaman | Hangat | Panas
            $table->string('led_status', 10);                   // Hijau | Kuning | Merah
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sensor_logs');
    }
};
