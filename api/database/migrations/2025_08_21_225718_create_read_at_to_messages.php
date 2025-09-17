<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  public function up(): void {
    Schema::table('messages', function (Blueprint $table) {
      $table->timestamp('read_at')->nullable()->after('message');
      $table->index(['deal_id', 'user_id', 'to_user_id', 'created_at'], 'msg_composite_idx');
    });
  }
  public function down(): void {
    Schema::table('messages', function (Blueprint $table) {
      $table->dropIndex('msg_composite_idx');
      $table->dropColumn('read_at');
    });
  }
};
