<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_bank_accounts', function (Blueprint $table): void {
            $table->id();
            $table->string('label', 120)->nullable();
            $table->string('bank_name', 150);
            $table->string('account_name', 150);
            $table->string('account_number', 80);
            $table->string('account_type', 60)->nullable();
            $table->string('currency', 3)->default('NGN')->index();
            $table->string('routing_number', 80)->nullable();
            $table->string('wire_routing_number', 80)->nullable();
            $table->string('sort_code', 80)->nullable();
            $table->string('swift_code', 80)->nullable();
            $table->string('bank_address', 300)->nullable();
            $table->text('instructions')->nullable();
            $table->boolean('is_default')->default(false)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_bank_accounts');
    }
};
