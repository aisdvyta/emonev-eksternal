<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Agregat skor SAQ per indikator untuk submission yang SAQ-nya sudah FINAL, dikirim pusat lewat sinkronisasi.
 *
 * Dipakai halaman "Review SAQ" (peta dan skor per indikator seluruh Kab/Kota) agar penilai eksternal tidak perlu
 * menerima skor/catatan per jawaban. Hanya penjumlahan skor jawaban per indikator; tidak ada tabel jawaban
 * Kab/Kota yang tidak ditugaskan di satelit.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('saq_indicator_scores')) {
            return;
        }

        Schema::create('saq_indicator_scores', function (Blueprint $table) {
            $table->unsignedBigInteger('id_submission');
            $table->unsignedBigInteger('id_indicators');
            $table->double('earned')->default(0);

            $table->primary(['id_submission', 'id_indicators']);
            $table->index('id_indicators');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saq_indicator_scores');
    }
};
