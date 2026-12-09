<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // rate = how many units of this currency equal 1 unit of the base currency (config/tour.php)
        Schema::create('tour_exchange_rates', function (Blueprint $t) {
            $t->id();
            $t->string('currency_code', 3)->unique();
            $t->decimal('rate', 18, 6);
            $t->date('rates_date');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tour_exchange_rates');
    }
};
