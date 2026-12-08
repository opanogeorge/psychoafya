<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** A service can offer several clerking forms; services.clerking_form stays the default one. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->json('clerking_forms')->nullable()->after('clerking_form');
        });

        foreach (DB::table('services')->get(['id', 'clerking_form']) as $s) {
            $list = $s->clerking_form && $s->clerking_form !== 'auto' ? [$s->clerking_form] : [];
            if ($s->clerking_form === 'psychotherapy') {
                $list[] = 'therapy_followup'; // initial clerking + later session notes
            }
            DB::table('services')->where('id', $s->id)->update(['clerking_forms' => json_encode($list)]);
        }
    }

    public function down(): void
    {
        Schema::table('services', fn (Blueprint $t) => $t->dropColumn('clerking_forms'));
    }
};
