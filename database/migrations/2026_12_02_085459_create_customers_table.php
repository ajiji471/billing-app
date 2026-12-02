<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete()->unique();
            $table->foreignId('package_id')->constrained();
            $table->string('phone', 20)->nullable();
            $table->string('address');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('status', 20)->default('pending');
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('installed_at')->nullable();
            $table->date('start_date')->nullable();
            $table->text('notes')->nullable();
            $table->string('reject_reason')->nullable();
            $table->string('install_token', 64)->nullable()->unique();
            $table->timestamps();
            $table->index('status');
            $table->index('package_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
