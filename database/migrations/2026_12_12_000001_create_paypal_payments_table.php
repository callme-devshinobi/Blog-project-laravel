<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paypal_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('order_id')->unique();
            $table->string('capture_id')->nullable();
            // created -> captured (money taken) -> granted (Pro extended)  |  failed
            $table->string('status', 20)->default('created');
            $table->string('amount', 16);
            $table->string('currency', 3);
            $table->unsignedTinyInteger('months')->default(1);
            $table->string('payer_email')->nullable();
            $table->timestamp('granted_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paypal_payments');
    }
};
