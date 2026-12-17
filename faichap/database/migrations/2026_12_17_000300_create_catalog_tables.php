<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catalogue : catégories, produits (3 prix), historique des prix, programmation des menus.
 * Section 3.2 du document technique.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Rubriques du menu d'un partenaire (Chawarma, Grillades, Jus…).
        Schema::create('product_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
            $table->unique(['partner_id', 'name']);
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->text('description')->nullable();
            $table->unsignedInteger('usual_price')->comment('Prix habituel en boutique, FCFA');
            $table->unsignedInteger('partner_price')->comment('Prix partenaire négocié, FCFA');
            $table->unsignedInteger('public_price')->comment('Prix public fixé par FaiChap, FCFA');
            $table->unsignedInteger('proposed_partner_price')->nullable()->comment('Prix proposé par le partenaire, en attente de validation');
            $table->string('status', 20)->default('disponible'); // ProductStatus
            $table->timestamp('unavailable_until')->nullable()->comment('Indisponible temporairement / pour la journée');
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['partner_id', 'slug']);
            $table->index(['partner_id', 'status']);
        });

        // Chaque modification de prix est horodatée, avec l'auteur.
        Schema::create('product_price_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('old_usual_price')->nullable();
            $table->unsignedInteger('old_partner_price')->nullable();
            $table->unsignedInteger('old_public_price')->nullable();
            $table->unsignedInteger('new_usual_price');
            $table->unsignedInteger('new_partner_price');
            $table->unsignedInteger('new_public_price');
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        // Programmation des menus par jour et par horaire.
        Schema::create('product_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week')->comment('1 = lundi … 7 = dimanche');
            $table->time('starts_at');
            $table->time('ends_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_schedules');
        Schema::dropIfExists('product_price_history');
        Schema::dropIfExists('products');
        Schema::dropIfExists('product_categories');
    }
};
