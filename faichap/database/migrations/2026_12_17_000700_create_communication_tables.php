<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Messagerie, notifications, synchronisation avec l'outil existant.
 * Sections 3.3, 4.2 et 4.6 du document technique.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Messagerie client ↔ restaurant, modérable par l'admin.
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('partner_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();
            $table->unique(['order_id', 'partner_id']);
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sender_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('sender_role', 20)->comment('client, partenaire, admin');
            $table->text('body');
            $table->boolean('is_hidden')->default(false)->comment('Masqué par la modération');
            $table->foreignId('hidden_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        // Notifications Laravel (canal « database » : la cloche du site).
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        // Chaque utilisateur choisit ses canaux dans son profil.
        Schema::create('notification_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('channel', 20); // NotificationChannel
            $table->boolean('enabled')->default(true);
            $table->timestamps();
            $table->unique(['user_id', 'channel']);
        });

        // Canal, statut de livraison et coût estimé de chaque envoi.
        Schema::create('notification_logs', function (Blueprint $table) {
            $table->id();
            $table->nullableMorphs('notifiable');
            $table->string('notification')->comment('Classe de notification');
            $table->string('channel', 20); // NotificationChannel
            $table->string('recipient')->nullable()->comment('Téléphone, email ou endpoint');
            $table->string('status', 20)->default('en_file'); // NotificationDeliveryStatus
            $table->string('provider_message_id')->nullable()->index();
            $table->decimal('estimated_cost', 10, 4)->default(0)->comment('En USD pour WhatsApp, FCFA pour SMS');
            $table->string('cost_currency', 3)->default('XOF');
            $table->text('error')->nullable();
            $table->foreignId('fallback_of_id')->nullable()->constrained('notification_logs')->nullOnDelete()->comment('Repli SMS d’un WhatsApp non délivré');
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();
        });

        // Journal des échanges avec l'outil de gestion existant.
        Schema::create('sync_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('delivery_id')->nullable()->constrained()->nullOnDelete();
            $table->string('operation', 50)->comment('Ex. course.create, course.status');
            $table->string('idempotency_key')->index();
            $table->json('request')->nullable();
            $table->json('response')->nullable();
            $table->string('status', 20)->default('en_attente'); // SyncStatus
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->timestamp('next_retry_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_logs');
        Schema::dropIfExists('notification_logs');
        Schema::dropIfExists('notification_preferences');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('messages');
        Schema::dropIfExists('conversations');
    }
};
