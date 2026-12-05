<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** The MAT clinic clerking form is no longer used: remove it and the MAT service it came with. */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        // Records already clerked on the MAT form open as general psychiatry records (their answers stay in the database).
        if (Schema::hasColumn('clinical_records', 'form_type')) {
            DB::table('clinical_records')->where('form_type', 'mat')->update(['form_type' => 'general', 'updated_at' => $now]);
        }

        if (Schema::hasTable('clerking_forms')) {
            DB::table('clerking_forms')->where('key', 'mat')->delete();
        }

        if (Schema::hasColumn('services', 'clerking_form')) {
            // The MAT service added in v20: delete it if nobody booked it, otherwise hide it.
            foreach (DB::table('services')->where('slug', 'like', 'mat-clinic%')->get() as $service) {
                $used = Schema::hasTable('appointments') && DB::table('appointments')->where('service_id', $service->id)->exists();
                $used
                    ? DB::table('services')->where('id', $service->id)->update(['is_active' => false, 'clerking_form' => 'auto', 'updated_at' => $now])
                    : DB::table('services')->where('id', $service->id)->delete();
            }
            DB::table('services')->where('clerking_form', 'mat')->update(['clerking_form' => 'auto', 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        // Nothing to restore.
    }
};
