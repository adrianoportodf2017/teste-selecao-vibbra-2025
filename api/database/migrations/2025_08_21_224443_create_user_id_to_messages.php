<?php

// database/migrations/2025_08_21_000200_add_to_user_id_to_messages.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::table('messages', function (Blueprint $table) {
      $table->unsignedBigInteger('to_user_id')->nullable()->after('user_id');
      $table->foreign('to_user_id')->references('id')->on('users')->cascadeOnDelete();
      $table->index(['deal_id','user_id','to_user_id']);
    });
  }
  public function down(): void {
    Schema::table('messages', function (Blueprint $table) {
      $table->dropForeign(['to_user_id']);
      $table->dropColumn('to_user_id');
    });
  }
};
