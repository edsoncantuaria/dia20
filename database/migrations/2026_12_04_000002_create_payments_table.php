<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 10);
            $table->string('competence', 7);
            $table->date('paid_on');
            $table->unsignedInteger('amount_cents')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->unique(['business_id', 'kind', 'competence']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
