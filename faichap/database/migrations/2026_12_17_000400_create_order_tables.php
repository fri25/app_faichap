<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Commandes multi-restaurants : commande globale, sous-commandes, lignes à prix figés.
 * Section 3.1 du document technique.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique()->comment('Ex. FC-1051');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete()->comment('Nul pour une commande sans compte');
            $table->string('source', 20)->default('site'); // OrderSource
            $table->string('status', 30)->default('recue'); // OrderStatus
            // Client et adresse (copiés : la commande reste lisible même si le compte change).
            $table->string('customer_name');
            $table->string('customer_phone', 30);
            $table->foreignId('delivery_zone_id')->nullable()->constrained()->nullOnDelete();
            $table->string('zone_name')->nullable();
            $table->string('landmark')->nullable();
            $table->string('address_details')->nullable();
            $table->text('delivery_instructions')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            // Montants en FCFA, figés à la confirmation.
            $table->unsignedInteger('products_total')->default(0);
            $table->unsignedInteger('delivery_fee')->default(0)->comment('Calculé par DeliveryFeeCalculator');
            $table->integer('delivery_fee_adjustment')->default(0)->comment('Ajustement manuel par l’admin');
            $table->unsignedInteger('discount_products')->default(0);
            $table->unsignedInteger('discount_delivery')->default(0);
            $table->unsignedInteger('service_fee')->default(0);
            $table->unsignedInteger('total')->default(0);
            $table->string('payment_method', 30)->nullable(); // PaymentMethod
            $table->string('payment_status', 20)->default('en_attente'); // PaymentStatus
            $table->string('cancel_reason')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });

        // Une sous-commande par restaurant : chaque restaurant ne voit que la sienne.
        Schema::create('sub_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('partner_id')->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('en_attente'); // SubOrderStatus
            $table->unsignedSmallInteger('prep_minutes')->nullable()->comment('Temps de préparation annoncé à l’acceptation');
            $table->string('refusal_reason')->nullable();
            $table->unsignedInteger('subtotal_public')->default(0);
            $table->unsignedInteger('subtotal_partner')->default(0)->comment('Montant dû au partenaire');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('ready_at')->nullable();
            $table->timestamp('picked_up_at')->nullable();
            $table->timestamp('refused_at')->nullable();
            $table->timestamps();
            $table->unique(['order_id', 'partner_id']);
            $table->index(['partner_id', 'status']);
        });

        // Lignes produits avec prix FIGÉS : le prix d'une commande validée ne change jamais.
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sub_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name');
            $table->unsignedSmallInteger('quantity');
            $table->unsignedInteger('usual_price');
            $table->unsignedInteger('partner_price');
            $table->unsignedInteger('public_price');
            $table->unsignedInteger('margin')->comment('public - partenaire, par unité');
            $table->unsignedInteger('discount')->default(0);
            $table->string('note')->nullable()->comment('Instruction du client, ex. sans piment');
            $table->timestamps();
        });

        // CGU : version, date et heure d'acceptation.
        Schema::create('terms_acceptances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('terms_version_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('phone', 30)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamp('accepted_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('terms_acceptances');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('sub_orders');
        Schema::dropIfExists('orders');
    }
};
