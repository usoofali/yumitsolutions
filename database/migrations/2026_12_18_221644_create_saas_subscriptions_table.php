<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saas_subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->string('subscription_code')->unique();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('saas_product_id')->constrained()->cascadeOnDelete();
            $table->string('instance_domain')->nullable();
            $table->string('billing_cycle')->default('annual')->index();
            $table->string('currency', 3)->default('NGN');

            $table->decimal('setup_fee', 15, 2)->default(0);
            $table->decimal('subscription_fee', 15, 2)->default(0);
            $table->decimal('hosting_fee', 15, 2)->default(0);
            $table->decimal('domain_fee', 15, 2)->default(0);
            $table->decimal('ssl_fee', 15, 2)->default(0);
            $table->decimal('maintenance_fee', 15, 2)->default(0);

            $table->date('start_date');
            $table->date('current_period_end')->index();
            $table->date('next_billing_date')->index();
            $table->date('domain_expiry_date')->nullable()->index();
            $table->date('ssl_expiry_date')->nullable()->index();

            $table->string('status')->default('active')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saas_subscriptions');
    }
};
