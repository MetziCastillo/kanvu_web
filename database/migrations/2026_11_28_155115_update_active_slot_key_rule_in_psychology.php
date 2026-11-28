<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('psychology_appointments', function (Blueprint $table) {
            $table->dropUnique('uniq_psych_active_slot');
            $table->dropColumn('active_slot_key');
        });

        Schema::table('psychology_appointments', function (Blueprint $table) {
            $table->string('active_slot_key', 100)
                ->nullable()

                ->virtualAs("IF(deleted_at IS NULL AND enable = 1 AND status_id IN (1, 2), CONCAT(employee_id, '|', appointment_date, '|', time_start), NULL)");

            $table->unique('active_slot_key', 'uniq_psych_active_slot');
        });
    }

    public function down(): void
    {
        Schema::table('psychology_appointments', function (Blueprint $table) {
            $table->dropUnique('uniq_psych_active_slot');
            $table->dropColumn('active_slot_key');


            $table->string('active_slot_key', 100)
                ->nullable()
                ->virtualAs("IF(deleted_at IS NULL AND enable = 1 AND status_id = 1, CONCAT(employee_id, '|', appointment_date, '|', time_start), NULL)");
            $table->unique('active_slot_key', 'uniq_psych_active_slot');
        });
    }
};
