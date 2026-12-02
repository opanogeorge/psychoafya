<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('contact_person')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->string('kra_pin', 20)->nullable();
            $table->string('payment_terms', 60)->nullable(); // e.g. Cash, 30 days
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('medicine_batches', function (Blueprint $table) {
            $table->foreignId('supplier_id')->nullable()->after('supplier')->constrained()->nullOnDelete();
        });

        // Turn supplier names already typed on batches into supplier records.
        $names = DB::table('medicine_batches')->whereNotNull('supplier')->where('supplier', '!=', '')->distinct()->pluck('supplier');
        foreach ($names as $name) {
            $name = trim($name);
            $id = DB::table('suppliers')->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->value('id')
                ?? DB::table('suppliers')->insertGetId(['name' => $name, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('medicine_batches')->where('supplier', $name)->update(['supplier_id' => $id]);
        }
    }

    public function down(): void
    {
        Schema::table('medicine_batches', function (Blueprint $table) {
            $table->dropConstrainedForeignId('supplier_id');
        });
        Schema::dropIfExists('suppliers');
    }
};
