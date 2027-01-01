<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Suggestions, complaints and compliments from the website. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feedback', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 12)->unique();
            $table->string('type', 20);                 // suggestion | complaint | compliment
            $table->string('about', 30)->nullable();    // booking | clinician | payment | video | clinic | website | other
            $table->text('message');
            $table->string('name', 120)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('phone', 30)->nullable();
            $table->boolean('anonymous')->default(false);
            $table->boolean('wants_reply')->default(false);
            $table->string('status', 20)->default('new'); // new | in_progress | resolved
            $table->text('response')->nullable();        // reply sent to the person
            $table->text('internal_note')->nullable();   // staff only
            $table->timestamp('responded_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feedback');
    }
};
