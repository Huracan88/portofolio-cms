<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('profiles')
            ->where('location', 'Chetumal, Quintana Roo, México')
            ->update(['location' => 'Quintana Roo, México', 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('profiles')
            ->where('location', 'Quintana Roo, México')
            ->update(['location' => 'Chetumal, Quintana Roo, México', 'updated_at' => now()]);
    }
};
