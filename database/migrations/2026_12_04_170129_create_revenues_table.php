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
        Schema::create('revenues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->date('received_on');
            $table->unsignedInteger('amount_cents');
            $table->string('activity', 30);
            $table->string('invoice', 20);
            $table->string('invoice_number', 40)->nullable();
            $table->string('customer_document', 18)->nullable();
            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->index(['business_id', 'received_on']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('revenues');
    }
};
