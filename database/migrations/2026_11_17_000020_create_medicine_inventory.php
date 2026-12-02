<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The drug list (catalogue). stock_on_hand is kept in step with the ledger below.
        Schema::create('medicines', function (Blueprint $table) {
            $table->id();
            $table->string('name');                       // e.g. Sertraline
            $table->string('generic_name')->nullable();
            $table->string('strength', 60)->nullable();   // e.g. 50 mg
            $table->string('form', 30)->default('tablet');// tablet, capsule, syrup, injection…
            $table->string('unit', 30)->default('tablet');// counting unit: tablet, ml, vial…
            $table->string('category', 60)->nullable();   // Antidepressant, Antipsychotic…
            $table->string('code', 40)->nullable()->unique(); // internal / barcode
            $table->unsignedInteger('reorder_level')->default(0);
            $table->decimal('unit_cost', 12, 2)->nullable();
            $table->decimal('unit_price', 12, 2)->nullable();
            $table->integer('stock_on_hand')->default(0);
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['is_active', 'name']);
        });

        // Batches with expiry dates. Stock is withdrawn first-expiry-first-out.
        Schema::create('medicine_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medicine_id')->constrained()->cascadeOnDelete();
            $table->string('batch_no', 60)->nullable();
            $table->date('expiry_date')->nullable();
            $table->integer('quantity')->default(0);      // remaining in this batch
            $table->decimal('unit_cost', 12, 2)->nullable();
            $table->string('supplier')->nullable();
            $table->timestamps();
            $table->index(['medicine_id', 'expiry_date']);
        });

        // Every change to stock – the audit log.
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medicine_id')->constrained()->cascadeOnDelete();
            $table->foreignId('batch_id')->nullable()->constrained('medicine_batches')->nullOnDelete();
            $table->string('type', 20);                   // opening | receipt | dispense | adjust_in | adjust_out | expired | damaged | return | reversal
            $table->integer('quantity');                  // + in, − out
            $table->integer('balance_after');
            $table->string('reason')->nullable();
            $table->string('reference', 120)->nullable(); // invoice / delivery note / appointment ref
            $table->foreignId('appointment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('clinical_record_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['medicine_id', 'created_at']);
            $table->index(['type', 'created_at']);
        });

        // Starter Pharmacy / Store role.
        if (Schema::hasTable('roles') && ! DB::table('roles')->where('slug', 'pharmacy')->exists()) {
            DB::table('roles')->insert([
                'name' => 'Pharmacy / Stores',
                'slug' => 'pharmacy',
                'description' => 'Keeps the medicine inventory: opening stock, deliveries and adjustments.',
                'permissions' => json_encode(['dashboard.view', 'inventory.view', 'inventory.manage', 'inventory.adjust']),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        $manager = Schema::hasTable('roles') ? DB::table('roles')->where('slug', 'clinic-manager')->first() : null;
        if ($manager) {
            $perms = json_decode($manager->permissions ?: '[]', true) ?: [];
            foreach (['inventory.view', 'inventory.manage', 'inventory.adjust'] as $p) {
                if (! in_array($p, $perms, true)) $perms[] = $p;
            }
            DB::table('roles')->where('id', $manager->id)->update(['permissions' => json_encode(array_values($perms))]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('medicine_batches');
        Schema::dropIfExists('medicines');
    }
};
