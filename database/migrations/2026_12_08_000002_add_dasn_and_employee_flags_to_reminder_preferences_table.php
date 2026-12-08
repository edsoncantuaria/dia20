<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reminder_preferences', function (Blueprint $table) {
            $table->boolean('remind_dasn')->default(true)->after('remind_on_day');
            $table->boolean('has_employee')->default(false)->after('remind_dasn');
            $table->boolean('remind_esocial')->default(true)->after('has_employee');
        });
    }

    public function down(): void
    {
        Schema::table('reminder_preferences', function (Blueprint $table) {
            $table->dropColumn(['remind_dasn', 'has_employee', 'remind_esocial']);
        });
    }
};
