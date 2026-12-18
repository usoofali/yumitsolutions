<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenance_contracts', function (Blueprint $table): void {
            $table->id();
            $table->string('contract_reference')->unique();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('maintenance_package_id')->nullable()->constrained()->nullOnDelete();
            $table->string('managed_application');
            $table->string('contract_type')->default('Professional Care');
            $table->date('start_date');
            $table->date('end_date')->index();
            $table->date('renewal_date')->index();
            $table->decimal('amount', 15, 2);
            $table->string('billing_frequency')->default('monthly');
            $table->string('currency', 3)->default('NGN');
            $table->text('scope_of_support')->nullable();
            $table->string('service_level')->nullable();
            $table->string('status')->default('active')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_contracts');
    }
};
