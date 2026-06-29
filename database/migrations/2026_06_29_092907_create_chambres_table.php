<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void{
                                
            Schema::create('chambres', function (Blueprint $table) {
             $table->id();
             $table->foreignId('bien_id')->constrained('biens')->onDelete('cascade');
             $table->string('type'); // standard, suite, vip, dortoir, privee
            $table->string('nom');  // ex: "Suite présidentielle"
              $table->decimal('prix', 10, 2);
            $table->integer('capacite')->default(1);
            $table->boolean('petit_dejeuner')->default(false);
             $table->boolean('dejeuner')->default(false);
             $table->boolean('diner')->default(false);
            $table->integer('nombre_disponible')->default(1);
            $table->timestamps();
        });
     }

    public function down(): void
    {
    Schema::dropIfExists('chambres');
    }
};
