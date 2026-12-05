<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // wellness_duration_id and its foreign key
        // already exist in the database.
    }

    public function down(): void
    {
        // Do not remove the column because it is
        // already managed by the existing database schema.
    }
};