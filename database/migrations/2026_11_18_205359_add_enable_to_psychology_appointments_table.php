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
        Schema::table('psychology_appointments', function (Blueprint $table) {
            // Verificamos si la columna NO existe antes de crearla
            if (!Schema::hasColumn('psychology_appointments', 'enable')) {
                $table->tinyInteger('enable')->default(1)->after('status_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('psychology_appointments', function (Blueprint $table) {
            if (Schema::hasColumn('psychology_appointments', 'enable')) {
                $table->dropColumn('enable');
            }
        });
    }
};
