<?php

// database/migrations/2025_01_01_000000_create_deals_tables.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::create('deals', function (Blueprint $t) {
      $t->id();
      $t->foreignId('user_id')->constrained()->cascadeOnDelete();
      $t->unsignedTinyInteger('type'); // 1 venda, 2 troca, 3 desejo
      $t->decimal('value', 12, 2)->default(0);
      $t->string('description');
      $t->string('trade_for')->nullable();
      // localização “achatada” para facilitar busca
      $t->decimal('lat', 10, 7)->nullable();
      $t->decimal('lng', 10, 7)->nullable();
      $t->string('address')->nullable();
      $t->string('city')->nullable();
      $t->string('state', 2)->nullable();
      $t->integer('zip_code')->nullable();
      // urgência
      $t->unsignedTinyInteger('urgency_type')->default(1); // 1..4
      $t->date('urgency_limit_date')->nullable();
      $t->timestamps();
    });

    Schema::create('deal_photos', function (Blueprint $t) {
      $t->id();
      $t->foreignId('deal_id')->constrained('deals')->cascadeOnDelete();
      $t->string('src'); // URL pública
      $t->timestamps();
    });

    Schema::create('bids', function (Blueprint $t) {
      $t->id();
      $t->foreignId('deal_id')->constrained('deals')->cascadeOnDelete();
      $t->foreignId('user_id')->constrained()->cascadeOnDelete();
      $t->boolean('accepted')->default(false);
      $t->decimal('value', 12, 2)->default(0);
      $t->string('description')->nullable();
      $t->timestamps();
    });

    Schema::create('messages', function (Blueprint $t) {
      $t->id();
      $t->foreignId('deal_id')->constrained('deals')->cascadeOnDelete();
      $t->foreignId('user_id')->constrained()->cascadeOnDelete();
      $t->string('title')->nullable();
      $t->text('message');
      $t->timestamps();
    });

    Schema::create('invites', function (Blueprint $t) {
      $t->id();
      $t->foreignId('user_id')->constrained()->cascadeOnDelete(); // remetente
      $t->unsignedBigInteger('user_invited')->nullable();         // id do convidado (se já existir)
      $t->string('name');
      $t->string('email');
      $t->string('status')->default('sent'); // sent, accepted, revoked...
      $t->timestamps();
    });
  }

  public function down(): void {
    Schema::dropIfExists('invites');
    Schema::dropIfExists('messages');
    Schema::dropIfExists('bids');
    Schema::dropIfExists('deal_photos');
    Schema::dropIfExists('deals');
  }
};
