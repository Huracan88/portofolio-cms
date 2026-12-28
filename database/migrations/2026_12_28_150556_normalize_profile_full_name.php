<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('profiles')
            ->where('full_name', 'Andrés Adrián Pinto Cámara')
            ->update(['full_name' => 'Andrés Pinto', 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('profiles')
            ->where('full_name', 'Andrés Pinto')
            ->update(['full_name' => 'Andrés Adrián Pinto Cámara', 'updated_at' => now()]);
    }
};
