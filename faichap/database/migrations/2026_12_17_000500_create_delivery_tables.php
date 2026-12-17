<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Courses et tournées, liens de suivi, incidents, rémunération des livreurs.
 * Sections 3.1, 3.3, 4.4 et 4.8 du document technique.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('deliveries', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique()->comment('Identifiant unique de course, ex. CRS-1051');
            $table->foreignId('order_id')->nullable()->unique()->constrained()->nullOnDelete()->comment('Nul pour une course manuelle');
            $table->string('source', 20)->default('site');       // OrderSource
            $table->string('service_type', 30)->default('repas'); // ServiceType
            $table->string('status', 20)->default('a_affecter');   // DeliveryStatus
            // Livreur et réponse à l'affectation.
            $table->foreignId('courier_id')->nullable()->constrained()->nullOnDelete();
            $table->string('courier_acceptance', 20)->nullable(); // CourierAcceptance
            $table->timestamp('assigned_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            // Client / destinataire.
            $table->string('customer_name');
            $table->string('customer_phone', 30);
            // Champs propres aux courses manuelles (téléphone, WhatsApp).
            $table->string('pickup_location')->nullable()->comment('Point de récupération');
            $table->string('destination')->nullable();
            $table->text('package_description')->nullable();
            $table->unsignedInteger('price')->default(0)->comment('Prix de la course manuelle, FCFA');
            $table->unsignedInteger('amount_to_collect')->default(0)->comment('Montant à encaisser par le livreur');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('departed_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason')->nullable();
            $table->timestamps();
            $table->index(['courier_id', 'status']);
        });

        // Étapes ordonnées : retraits (n) puis livraisons (1..n). Réaffectation possible par étape.
        Schema::create('delivery_stops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('sequence');
            $table->string('type', 20); // DeliveryStopType
            $table->string('status', 20)->default('en_attente'); // DeliveryStopStatus
            $table->foreignId('sub_order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('partner_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('courier_id')->nullable()->constrained()->nullOnDelete()->comment('Si réaffectée à un autre livreur');
            $table->string('address')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        // Jetons uniques de suivi sans inscription.
        Schema::create('tracking_links', function (Blueprint $table) {
            $table->id();
            $table->string('token', 64)->unique();
            $table->foreignId('order_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('delivery_id')->nullable()->constrained()->cascadeOnDelete();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('last_viewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_id')->constrained()->cascadeOnDelete();
            $table->foreignId('courier_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 30);                     // IncidentType
            $table->text('details')->nullable();
            $table->string('status', 20)->default('ouvert'); // IncidentStatus
            $table->text('resolution')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        // Rémunération figée à la livraison (règle configurable, section 4.8).
        Schema::create('courier_earnings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('courier_id')->constrained()->restrictOnDelete();
            $table->foreignId('delivery_id')->unique()->constrained()->restrictOnDelete();
            $table->unsignedInteger('amount');
            $table->json('rule')->nullable()->comment('Règle appliquée au moment du calcul');
            $table->string('status', 20)->default('du'); // EarningStatus
            $table->string('payment_reference')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('courier_earnings');
        Schema::dropIfExists('incidents');
        Schema::dropIfExists('tracking_links');
        Schema::dropIfExists('delivery_stops');
        Schema::dropIfExists('deliveries');
    }
};
