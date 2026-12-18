<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saas_products', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('target_audience')->nullable();
            $table->text('description')->nullable();
            $table->json('features')->nullable();
            $table->json('supported_billing_cycles')->nullable();

            // Dual NGN / USD pricing for setup & recurring cycles
            $table->decimal('default_setup_fee', 15, 2)->default(0);
            $table->decimal('usd_setup_fee', 15, 2)->nullable();
            $table->decimal('default_annual_fee', 15, 2)->default(0);
            $table->decimal('usd_annual_fee', 15, 2)->nullable();
            $table->decimal('default_termly_fee', 15, 2)->default(0);
            $table->decimal('usd_termly_fee', 15, 2)->nullable();
            $table->decimal('default_quarterly_fee', 15, 2)->default(0);
            $table->decimal('usd_quarterly_fee', 15, 2)->nullable();
            $table->decimal('default_monthly_fee', 15, 2)->default(0);
            $table->decimal('usd_monthly_fee', 15, 2)->nullable();

            // Dual NGN / USD defaults for infrastructure add-ons
            $table->decimal('default_hosting_fee', 15, 2)->default(0);
            $table->decimal('usd_hosting_fee', 15, 2)->nullable();
            $table->decimal('default_domain_fee', 15, 2)->default(0);
            $table->decimal('usd_domain_fee', 15, 2)->nullable();
            $table->decimal('default_ssl_fee', 15, 2)->default(0);
            $table->decimal('usd_ssl_fee', 15, 2)->nullable();
            $table->decimal('default_maintenance_fee', 15, 2)->default(0);
            $table->decimal('usd_maintenance_fee', 15, 2)->nullable();

            $table->boolean('is_active')->default(true)->index();
            $table->boolean('is_public')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saas_products');
    }
};
