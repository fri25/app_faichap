<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Acteurs : partenaires, livreurs, profils clients, adresses.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partners', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('type', 20)->default('restaurant');      // PartnerType
            $table->string('status', 20)->default('en_validation'); // PartnerStatus
            $table->string('category')->nullable()->comment('Catégorie d’activité affichée, ex. Chawarma & grillades');
            $table->text('description')->nullable();
            $table->foreignId('delivery_zone_id')->nullable()->constrained()->nullOnDelete();
            $table->string('address')->nullable();
            $table->string('landmark')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            // Coordonnées privées : visibles par l'admin uniquement (section 5).
            $table->string('contact_name')->nullable();
            $table->string('private_phone', 30)->nullable();
            $table->string('private_email')->nullable();
            $table->json('opening_hours')->nullable()->comment('Horaires par jour');
            $table->boolean('is_open')->default(true)->comment('Ouverture manuelle / fermeture temporaire');
            $table->unsignedSmallInteger('default_prep_minutes')->default(20);
            $table->timestamp('validated_at')->nullable();
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        // Comptes rattachés à un partenaire (gérant, employés).
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('partner_id')->nullable()->after('id')->constrained()->nullOnDelete();
        });

        Schema::create('couriers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('vehicle')->nullable();
            $table->string('plate_number')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_available')->default(false)->comment('En service / disponible pour une course');
            $table->decimal('last_latitude', 10, 7)->nullable();
            $table->decimal('last_longitude', 10, 7)->nullable();
            $table->timestamp('last_position_at')->nullable();
            $table->timestamps();
        });

        // Données complémentaires des clients.
        Schema::create('customer_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('second_phone', 30)->nullable()->comment('2e numéro joignable (WhatsApp ou proche)');
            $table->json('food_preferences')->nullable()->comment('Ex. peu piquant, sans porc, végétarien');
            $table->text('delivery_instructions')->nullable()->comment('Instructions habituelles, pré-remplies à chaque commande');
            $table->string('preferred_payment_method', 30)->nullable();
            $table->timestamps();
        });

        Schema::create('addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('label')->default('Domicile');
            $table->foreignId('delivery_zone_id')->nullable()->constrained()->nullOnDelete();
            $table->string('landmark')->nullable()->comment('Repère géographique');
            $table->string('details')->nullable()->comment('Indication complémentaire');
            $table->string('phone', 30)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('addresses');
        Schema::dropIfExists('customer_profiles');
        Schema::dropIfExists('couriers');
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('partner_id');
        });
        Schema::dropIfExists('partners');
    }
};
