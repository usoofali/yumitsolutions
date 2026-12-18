<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table): void {
            $table->id();
            $table->string('client_code')->unique();
            $table->string('type')->default('organization')->index();
            $table->string('name')->index();
            $table->string('contact_person')->nullable();
            $table->string('email')->nullable()->index();
            $table->string('phone')->nullable()->index();
            $table->string('whatsapp_number')->nullable();
            $table->text('address')->nullable();
            $table->string('country')->default('Nigeria');
            $table->string('state')->nullable();
            $table->string('business_category')->nullable();
            $table->string('tax_id')->nullable();
            $table->date('registered_at')->nullable();
            $table->string('status')->default('active')->index();
            $table->text('internal_notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
