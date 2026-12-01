<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const SERVICES = [
        'Medication' => 'Medication and prescription services',
        'Oral Ulcer Management' => 'Assessment and treatment of oral ulcers',
    ];

    public function up(): void
    {
        foreach (self::SERVICES as $name => $description) {
            $values = [
                'description' => $description,
                'is_active_for_booking' => true,
                'is_default' => true,
                'updated_at' => now(),
            ];

            $existingService = DB::table('service_types')
                ->where('name', $name)
                ->exists();

            if ($existingService) {
                DB::table('service_types')
                    ->where('name', $name)
                    ->update($values);
            } else {
                DB::table('service_types')->insert([
                    ...$values,
                    'name' => $name,
                    'created_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('service_types')
            ->whereIn('name', array_keys(self::SERVICES))
            ->update([
                'is_default' => false,
                'updated_at' => now(),
            ]);
    }
};
