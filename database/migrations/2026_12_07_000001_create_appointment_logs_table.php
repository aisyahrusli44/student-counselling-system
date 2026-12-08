<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * History of each appointment: who did what, and when
 * (requested, edited, approved, rejected, cancelled).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointment_logs', function (Blueprint $table) {
            $table->id();
            // Kept (as null) when a cancelled appointment is deleted, so the record is not lost
            $table->foreignId('appointment_id')->nullable()->constrained()->nullOnDelete();
            // Who did it (student or admin); null if unknown
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 20);
            $table->text('note')->nullable();
            $table->timestamps();
        });

        // Start the history of existing appointments from what is already saved
        foreach (DB::table('appointments')->orderBy('id')->get() as $appointment) {
            DB::table('appointment_logs')->insert([
                'appointment_id' => $appointment->id,
                'user_id' => $appointment->user_id,
                'action' => 'requested',
                'note' => null,
                'created_at' => $appointment->created_at,
                'updated_at' => $appointment->created_at,
            ]);

            if (in_array($appointment->status, ['Approved', 'Rejected'], true)) {
                DB::table('appointment_logs')->insert([
                    'appointment_id' => $appointment->id,
                    'user_id' => null, // the admin who decided was not recorded before
                    'action' => strtolower($appointment->status),
                    'note' => $appointment->status === 'Rejected' ? $appointment->rejection_reason : null,
                    'created_at' => $appointment->updated_at,
                    'updated_at' => $appointment->updated_at,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_logs');
    }
};
