<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('memoires', function (Blueprint $table) {
            // Chemin relatif de la page de garde (couvertures/{id}.jpg), générée depuis le PDF
            $table->string('couverture', 255)->nullable()->after('fichier');
        });
    }

    public function down(): void
    {
        Schema::table('memoires', function (Blueprint $table) {
            $table->dropColumn('couverture');
        });
    }
};
