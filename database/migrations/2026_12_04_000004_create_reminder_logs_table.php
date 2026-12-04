<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reminder_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 10);
            $table->string('competence', 7);
            $table->string('channel', 20);
            $table->date('sent_on');
            $table->timestamps();

            $table->unique(['business_id', 'kind', 'competence', 'channel', 'sent_on'], 'reminder_logs_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reminder_logs');
    }
};
