<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('book_acquisitions', function (Blueprint $table) {
            $table->id();

            // Identificador público usado por el QR.
            // Nunca mostramos el ID consecutivo interno.
            $table->uuid('public_id')->unique();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('book_id')
                ->constrained()
                ->cascadeOnDelete();

            // physical_loan | digital_download
            $table->string('operation_type', 30);

            // Solo uno de estos estará ocupado según la operación.
            $table->foreignId('book_loan_id')
                ->nullable()
                ->unique()
                ->constrained('book_loans')
                ->nullOnDelete();

            $table->foreignId('user_download_id')
                ->nullable()
                ->unique()
                ->constrained('user_downloads')
                ->nullOnDelete();

            $table->timestamp('issued_at');

            // Lo dejamos preparado para poder invalidar un QR en el futuro.
            $table->timestamp('revoked_at')->nullable();

            $table->timestamps();

            $table->index(['user_id', 'operation_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_acquisitions');
    }
};