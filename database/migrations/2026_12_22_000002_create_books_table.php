<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            // Nilai work_key dari Open Library. NULL berarti buku hanya ada di katalog lokal.
            $table->string('external_id', 50)->nullable()->unique();
            $table->string('title', 500);
            $table->string('author_name', 500)->nullable();
            $table->unsignedSmallInteger('first_publish_year')->nullable();
            $table->dateTime('synced_at')->nullable();
            // Proses sinkronisasi yang terakhir menulis baris ini. NULL berarti penulis terakhirnya pengguna lokal.
            $table->foreignId('sync_log_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};
