<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The last saved exchange rate for each currency. Base is always INR: 1 INR = rate units of the currency. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exchange_rates', function (Blueprint $table) {
            $table->id();
            $table->char('currency', 3)->unique();
            $table->decimal('rate', 18, 8);           // 1 INR in this currency
            $table->date('rate_date')->nullable();    // the date the provider published it
            $table->string('source', 40)->default('frankfurter');
            $table->timestamp('fetched_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exchange_rates');
    }
};
