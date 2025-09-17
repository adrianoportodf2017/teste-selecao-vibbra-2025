<?php

// database/migrations/2025_08_22_011345_add_image_b64_to_deal_photos.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('deal_photos', function (Blueprint $table) {
            if (!Schema::hasColumn('deal_photos', 'mime')) {
                $table->string('mime', 100)->nullable();
            }
            if (!Schema::hasColumn('deal_photos', 'size')) {
                $table->unsignedInteger('size')->nullable();
            }
            if (!Schema::hasColumn('deal_photos', 'checksum')) {
                $table->string('checksum', 64)->nullable()->index();
            }
            // campo portátil pra qualquer driver
            if (!Schema::hasColumn('deal_photos', 'image_b64')) {
                $table->longText('image_b64')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('deal_photos', function (Blueprint $table) {
            // Remover colunas (em SQLite pode precisar do doctrine/dbal; se não tiver,
            // pode deixar o down vazio em dev).
            if (Schema::hasColumn('deal_photos', 'image_b64')) $table->dropColumn('image_b64');
            if (Schema::hasColumn('deal_photos', 'checksum'))  $table->dropColumn('checksum');
            if (Schema::hasColumn('deal_photos', 'size'))      $table->dropColumn('size');
            if (Schema::hasColumn('deal_photos', 'mime'))      $table->dropColumn('mime');
        });
    }
};
