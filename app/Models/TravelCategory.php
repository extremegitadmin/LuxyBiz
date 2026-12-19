<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Travel categories master (Single, Couple, Family, Group) with the number of members each includes. */
class TravelCategory extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['members_included' => 'integer'];
    }
}
