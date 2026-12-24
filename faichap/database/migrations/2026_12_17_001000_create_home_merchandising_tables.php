<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mise en avant sur l'accueil (maquette client) :
 * catégories de cuisine, ventes flash, prix barrés (« deals »).
 */
return new class extends Migration
{
    public function up(): void
    {
        // « Que voulez-vous manger aujourd'hui ? »
        Schema::create('cuisine_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('subtitle')->nullable()->comment('Ex. Dès 700 F, Populaire');
            $table->string('icon', 16)->nullable()->comment('Emoji affiché sans image');
            $table->unsignedSmallInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('cuisine_category_id')->nullable()->after('product_category_id')->constrained()->nullOnDelete();
            $table->unsignedInteger('compare_at_price')->nullable()->after('public_price')->comment('Ancien prix barré (deal)');
        });

        // Ventes flash : prix réduit, stock limité, période.
        Schema::create('flash_sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('flash_price')->comment('FCFA');
            $table->unsignedInteger('stock')->comment('Quantité mise en vente flash');
            $table->unsignedInteger('sold')->default(0)->comment('Quantité déjà réservée par des commandes');
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['is_active', 'starts_at', 'ends_at']);
        });

        // Ligne de commande achetée en vente flash (pour rendre le stock en cas d'annulation).
        Schema::table('order_items', function (Blueprint $table) {
            $table->foreignId('flash_sale_id')->nullable()->after('product_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('order_items', fn (Blueprint $t) => $t->dropConstrainedForeignId('flash_sale_id'));
        Schema::dropIfExists('flash_sales');
        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cuisine_category_id');
            $table->dropColumn('compare_at_price');
        });
        Schema::dropIfExists('cuisine_categories');
    }
};
