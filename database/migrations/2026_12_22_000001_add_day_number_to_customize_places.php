<?php

use App\Models\CustomizePackage;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $table = (new CustomizePackage)->places()->getRelated()->getTable();

        Schema::table($table, function (Blueprint $t) {
            $t->unsignedSmallInteger('day_number')->default(1);
        });
    }
};
