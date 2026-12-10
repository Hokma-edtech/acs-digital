<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('insurance_orders', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 30)->unique();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('portfolio_id')->constrained()->restrictOnDelete();
            $table->foreignId('branch_id')->constrained('insurance_branches')->restrictOnDelete();
            $table->foreignId('insured_asset_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('type', 30);
            $table->string('channel', 30);
            $table->timestamp('received_at');
            $table->string('status', 30)->default('enregistre')->index();
            $table->text('description')->nullable();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
        });

        Schema::create('order_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('insurance_order_id')->constrained()->restrictOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('comment', 1000)->nullable();
            $table->timestamp('created_at', 6);
        });

        Schema::create('quotations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('insurance_order_id')->constrained()->restrictOnDelete();
            $table->foreignId('insurer_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->string('status', 20)->default('demandee'); // demandee, recue, acceptee, rejetee
            $table->unsignedBigInteger('net_premium')->nullable();
            $table->unsignedBigInteger('total_premium')->nullable();
            $table->text('guarantees')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['insurance_order_id', 'insurer_id', 'version']);
        });

        Schema::create('policies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('insurer_id')->constrained()->restrictOnDelete();
            $table->string('policy_number', 60);
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('insurance_order_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('branch_id')->constrained('insurance_branches')->restrictOnDelete();
            $table->foreignId('insured_asset_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('risk_category', 50)->nullable();
            $table->date('effective_date');
            $table->date('expiry_date');
            $table->string('status', 20)->default('active');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['insurer_id', 'policy_number']);
        });

        Schema::create('endorsements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('policy_id')->constrained()->restrictOnDelete();
            $table->string('number', 60);
            $table->string('type', 30);
            $table->date('effective_date');
            $table->text('description')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['policy_id', 'number']);
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('number', 30)->nullable()->unique(); // attribué à l'émission
            $table->string('kind', 20)->default('facture'); // facture | avoir
            $table->foreignId('credited_invoice_id')->nullable()->constrained('invoices')->restrictOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('policy_id')->constrained()->restrictOnDelete();
            $table->foreignId('endorsement_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('insurer_id')->constrained()->restrictOnDelete();
            $table->date('invoice_date')->nullable();
            $table->date('due_date')->nullable();
            $table->char('currency', 3)->default('XOF');
            $table->string('status', 20)->default('brouillon'); // brouillon | emise | annulee
            $table->bigInteger('total_ttc')->default(0);
            $table->unsignedInteger('commission_rate_bp')->default(0); // points de base : 1500 = 15 %
            $table->bigInteger('commission_amount')->default(0);
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('issued_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('issued_at')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
        });

        Schema::create('invoice_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->restrictOnDelete();
            $table->string('component', 30);
            $table->bigInteger('amount');
            $table->string('beneficiary', 20); // compagnie | acs | etat
            $table->timestamps();
            $table->unique(['invoice_id', 'component']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_lines');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('endorsements');
        Schema::dropIfExists('policies');
        Schema::dropIfExists('quotations');
        Schema::dropIfExists('order_events');
        Schema::dropIfExists('insurance_orders');
    }
};
