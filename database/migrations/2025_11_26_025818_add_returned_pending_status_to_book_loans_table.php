<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('book_loans', function (Blueprint $table) {
                // Modificar la columna status para incluir 'returned_pending'
                // Nota: En MySQL, modificar un ENUM requiere redefinir todas las opciones
                DB::statement("ALTER TABLE book_loans MODIFY COLUMN status ENUM('pending_pickup', 'ready_for_pickup', 'active', 'overdue', 'returned', 'returned_pending', 'cancelled') NOT NULL DEFAULT 'active'");
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('book_loans', function (Blueprint $table) {
                DB::statement("ALTER TABLE book_loans MODIFY COLUMN status ENUM('pending_pickup', 'ready_for_pickup', 'active', 'overdue', 'returned', 'cancelled') NOT NULL DEFAULT 'active'");
            });
        }
    }
};
