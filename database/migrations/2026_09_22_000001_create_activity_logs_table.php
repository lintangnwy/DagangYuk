<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_name');          // snapshot nama user saat itu
            $table->string('actor_role');          // snapshot role
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->nullOnDelete();
            $table->string('action');              // CREATE, UPDATE, DELETE, LOGIN, LOGOUT, dll
            $table->string('model')->nullable();   // App\Models\Product
            $table->unsignedBigInteger('model_id')->nullable();
            $table->text('description');           // "Membuat produk: Nasi Goreng"
            $table->json('before')->nullable();    // state sebelum perubahan
            $table->json('after')->nullable();     // state sesudah perubahan
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
