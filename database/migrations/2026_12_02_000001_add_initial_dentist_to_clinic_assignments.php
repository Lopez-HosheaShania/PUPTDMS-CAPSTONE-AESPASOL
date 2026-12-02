<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clinic_dentist_assignments', function (Blueprint $table) {
            $table->foreignId('initial_dentist_id')
                ->nullable()
                ->after('dentist_id')
                ->constrained('users')
                ->restrictOnDelete();
        });

        $assignment = DB::table('clinic_dentist_assignments')->where('slot', 'primary')->first();
        if (! $assignment) {
            return;
        }

        // The first activated transition records the original clinic dentist as
        // its source. If there has been no handover, the current dentist is the
        // first known assignment.
        $initialDentistId = DB::table('dentist_transitions')
            ->whereNotNull('activated_at')
            ->orderBy('activated_at')
            ->orderBy('id')
            ->value('dentist_id')
            ?: $assignment->dentist_id;

        if ($initialDentistId) {
            DB::table('clinic_dentist_assignments')
                ->where('slot', 'primary')
                ->whereNull('initial_dentist_id')
                ->update(['initial_dentist_id' => $initialDentistId]);
        }
    }

    public function down(): void
    {
        Schema::table('clinic_dentist_assignments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('initial_dentist_id');
        });
    }
};
