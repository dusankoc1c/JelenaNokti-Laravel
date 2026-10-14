<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone', 40)->nullable();
            $table->string('email')->nullable();
            $table->string('note')->nullable();

            $table->date('date');
            $table->string('start_time', 5);
            $table->unsignedSmallInteger('slot_count');
            $table->unsignedSmallInteger('duration_minutes');
            $table->decimal('price', 10, 2)->nullable();

            $table->string('status', 20)->default('pending');   // pending, confirmed, rejected, cancelled
            $table->string('source', 10)->default('client');

            $table->string('cancelled_by', 10)->nullable();     // client ili admin
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->timestamp('expires_at')->nullable();        // za zahteve na cekanju (kasnije)

            $table->timestamps();

            $table->index(['date', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
