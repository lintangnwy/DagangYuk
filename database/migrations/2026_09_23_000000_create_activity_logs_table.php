<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration ini adalah duplikat dari 2026_09_22_000001_create_activity_logs_table.php
 * Dikosongkan agar tidak terjadi conflict "Table already exists" saat migrate:fresh.
 * Tabel activity_logs yang sesungguhnya dibuat oleh migration 2026_09_22_000001.
 */
return new class extends Migration
{
    public function up(): void
    {
        // No-op: tabel activity_logs sudah dibuat di 2026_09_22_000001
    }

    public function down(): void
    {
        // No-op
    }
};
