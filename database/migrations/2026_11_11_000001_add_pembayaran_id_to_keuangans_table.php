<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('keuangans', function (Blueprint $table) {
            $table->foreignId('pembayaran_id')
                ->nullable()
                ->unique()
                ->constrained('pembayarans')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('keuangans', function (Blueprint $table) {
            $table->dropUnique('keuangans_pembayaran_id_unique');
            $table->dropConstrainedForeignId('pembayaran_id');
        });
    }
};
