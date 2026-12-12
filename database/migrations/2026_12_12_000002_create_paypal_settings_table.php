<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paypal_settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
        });

        if (! Schema::hasColumn('subscriptions', 'last_reminder')) {
            Schema::table('subscriptions', function (Blueprint $table) {
                $table->string('last_reminder', 20)->nullable();   // e.g. "2026-12-30:3"
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('paypal_settings');
    }
};
