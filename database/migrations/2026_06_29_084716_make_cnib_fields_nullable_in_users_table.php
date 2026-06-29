<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
                                {
    Schema::table('users', function (Blueprint $table) {
        $table->string('cnib_numero')->nullable()->change();
        $table->string('cnib_photo')->nullable()->change();
        $table->string('selfie_photo')->nullable()->change();
        $table->string('avatar')->nullable()->change();
    });
}

public function down(): void
{
    Schema::table('users', function (Blueprint $table) {
        $table->string('cnib_numero')->nullable(false)->change();
        $table->string('cnib_photo')->nullable(false)->change();
        $table->string('selfie_photo')->nullable(false)->change();
        $table->string('avatar')->nullable(false)->change();
    });
}

};
