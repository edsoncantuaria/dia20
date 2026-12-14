<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nfse_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('revenue_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->default('revisar');
            $table->boolean('revenue_created')->default(false);
            $table->string('original_filename');
            $table->char('file_hash', 64);
            $table->longText('xml_content')->nullable();
            $table->string('layout', 20)->nullable();
            $table->string('number', 40)->nullable();
            $table->string('verification_code', 80)->nullable();
            $table->date('competence_on')->nullable();
            $table->date('issued_on')->nullable();
            $table->string('provider_document', 18)->nullable();
            $table->string('provider_name')->nullable();
            $table->string('taker_document', 18)->nullable();
            $table->string('taker_name')->nullable();
            $table->string('service_code', 30)->nullable();
            $table->text('service_description')->nullable();
            $table->unsignedInteger('amount_cents')->nullable();
            $table->unsignedInteger('iss_cents')->nullable();
            $table->unsignedInteger('net_cents')->nullable();
            $table->string('municipality')->nullable();
            $table->string('parse_error')->nullable();
            $table->timestamps();

            $table->unique(['business_id', 'file_hash']);
            $table->index(['business_id', 'status', 'competence_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nfse_documents');
    }
};
