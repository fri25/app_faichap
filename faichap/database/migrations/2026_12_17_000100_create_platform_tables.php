<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Paramètres de la plateforme : réglages, zones, règles tarifaires, CGU.
 * Sections 3.3 et 4.1 du document technique.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Réglages modifiables depuis l'admin (délai de réponse partenaire, règle de rémunération livreur…).
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->json('value')->nullable();
            $table->string('description')->nullable();
            $table->timestamps();
        });

        // Quartiers desservis et supplément par zone de destination.
        Schema::create('delivery_zones', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->unsignedInteger('supplement')->default(0)->comment('FCFA');
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        // Règles de calcul des frais de livraison (aucune formule codée en dur).
        Schema::create('pricing_rules', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('base_fee')->comment('Tarif de base, FCFA');
            $table->unsignedInteger('extra_pickup_fee')->default(0)->comment('Supplément par point de retrait additionnel, FCFA');
            $table->unsignedInteger('per_km_fee')->nullable()->comment('Facultatif : tarif au kilomètre, FCFA');
            $table->unsignedInteger('included_km')->nullable()->comment('Kilomètres inclus dans le tarif de base');
            $table->boolean('is_active')->default(false);
            $table->timestamp('effective_from')->nullable();
            $table->timestamps();
        });

        // Conditions générales : versions publiées.
        Schema::create('terms_versions', function (Blueprint $table) {
            $table->id();
            $table->string('version')->unique();
            $table->longText('content');
            $table->boolean('is_current')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('terms_versions');
        Schema::dropIfExists('pricing_rules');
        Schema::dropIfExists('delivery_zones');
        Schema::dropIfExists('settings');
    }
};
