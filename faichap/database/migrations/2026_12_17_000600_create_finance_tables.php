<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Paiements, remboursements, reversements aux partenaires.
 * Sections 3.3, 4.9 et 6 du document technique.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('delivery_id')->nullable()->constrained()->nullOnDelete()->comment('Course manuelle');
            $table->string('gateway', 30)->comment('Implémentation PaymentGateway utilisée');
            $table->string('method', 30); // PaymentMethod
            $table->unsignedInteger('amount');
            $table->string('status', 20)->default('en_attente'); // PaymentStatus
            $table->string('provider_reference')->nullable()->comment('Référence de transaction du prestataire');
            $table->unsignedInteger('provider_fee')->default(0)->comment('Frais du prestataire, FCFA');
            // Idempotence : une transaction ne peut jamais être comptée deux fois.
            $table->string('idempotency_key')->unique();
            $table->json('payload')->nullable()->comment('Dernier webhook reçu');
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
            $table->unique(['gateway', 'provider_reference']);
        });

        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('amount');
            $table->string('reason');
            $table->string('reference')->nullable();
            $table->foreignId('refunded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('refunded_at');
            $table->timestamps();
        });

        // Reversements manuels et historisés aux partenaires (phase 1).
        Schema::create('partner_settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('amount');
            $table->string('method', 20); // SettlementMethod
            $table->string('reference')->nullable()->comment('Référence de transaction ou n° de reçu');
            $table->date('period_from')->nullable();
            $table->date('period_to')->nullable();
            $table->text('note')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_settlements');
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('payments');
    }
};
