<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Which clerking form bookings for this service use: auto (by age) | adult | child | forensic
        Schema::table('services', function (Blueprint $table) {
            $table->string('clerking_form', 20)->default('auto')->after('offers_telehealth');
        });

        // A service whose name mentions "forensic" starts on the forensic form.
        DB::table('services')->where(fn ($q) => $q->where('name', 'like', '%forensic%')->orWhere('slug', 'like', '%forensic%'))
            ->update(['clerking_form' => 'forensic']);
    }

    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn('clerking_form');
        });
    }
};
