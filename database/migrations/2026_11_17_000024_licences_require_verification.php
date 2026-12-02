<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * From now on the profile only holds a VERIFIED licence. Licences that were made current
     * without verification (v14) go back to "awaiting verification".
     */
    public function up(): void
    {
        DB::table('doctor_profiles')
            ->whereNotNull('current_license_id')
            ->where(fn ($q) => $q->whereNull('license_status')->orWhere('license_status', '!=', 'verified'))
            ->update([
                'current_license_id' => null,
                'license_issued_on' => null,
                'license_expires_on' => null,
                'license_status' => null,
                'license_reminded_days' => null,
            ]);
    }

    public function down(): void
    {
        //
    }
};
