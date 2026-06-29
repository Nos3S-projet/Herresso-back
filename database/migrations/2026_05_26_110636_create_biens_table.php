<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('biens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('utilisateur_id')->constrained('users')->onDelete('cascade');
            $table->string('titre');
            $table->text('description');
            $table->decimal('prix', 10, 2);
            $table->string('type_bien')->default('logement'); // logement, local_commercial
            $table->string('type_location')->default('long_terme'); // long_terme, sejour
            $table->string('statut')->default('disponible'); // disponible, loue, reserve
            $table->string('ville');
            $table->string('secteur')->nullable();
            $table->string('quartier')->nullable();
            $table->integer('nombre_chambres')->nullable();
            $table->integer('nombre_salles_de_bain')->nullable();
            $table->boolean('eau')->default(false);
            $table->boolean('electricite')->default(false);
            $table->boolean('wifi')->default(false);
            $table->boolean('climatisation')->default(false);
            $table->boolean('parking')->default(false);
            $table->json('photos')->nullable();
            $table->decimal('note_moyenne', 3, 2)->nullable();
            $table->integer('nombre_avis')->default(0);
            $table->timestamps();
        });
         }

    public function down(): void {
        Schema::dropIfExists('biens');
    }
};
