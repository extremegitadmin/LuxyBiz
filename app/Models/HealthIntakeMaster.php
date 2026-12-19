<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Health & intake master: a single text area. Only one row exists. */
class HealthIntakeMaster extends Model
{
    protected $table = 'health_intake_master';

    protected $guarded = [];

    public static function current(): self
    {
        return static::query()->first() ?? static::create(['content' => null]);
    }
}
