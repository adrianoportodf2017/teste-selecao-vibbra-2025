<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

 return new class extends Migration {
    public function up(): void {
      Schema::table('users', function (Blueprint $t) {
        $t->decimal('lat',10,7)->nullable();
        $t->decimal('lng',10,7)->nullable();
        $t->string('address')->nullable();
        $t->string('city')->nullable();
        $t->string('state',2)->nullable();
        $t->integer('zip_code')->nullable();
        $t->string('login')->unique()->nullable();
        $t->string('avatar_url')->nullable();
      });
    }
    public function down(): void {
      Schema::table('users', function (Blueprint $t) {
        $t->dropColumn(['lat','lng','address','city','state','zip_code','login','avatar_url']);
      });
    }
  };
  