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
        foreach (['pedimentos', 'coves', 'dodas'] as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'equipo_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropConstrainedForeignId('equipo_id');
                });
            }
        }

        if (Schema::hasTable('equipo_user')) {
            Schema::drop('equipo_user');
        }

        if (Schema::hasTable('equipos')) {
            Schema::drop('equipos');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('equipos')) {
            Schema::create('equipos', function (Blueprint $table) {
                $table->id();
                $table->string('nombre');
                $table->string('descripcion')->nullable();
                $table->boolean('activo')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('equipo_user')) {
            Schema::create('equipo_user', function (Blueprint $table) {
                $table->id();
                $table->foreignId('equipo_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('rol_en_equipo')->default('miembro');
                $table->timestamps();
                $table->unique(['equipo_id', 'user_id']);
            });
        }

        foreach (['pedimentos', 'coves', 'dodas'] as $tableName) {
            if (Schema::hasTable($tableName) && ! Schema::hasColumn($tableName, 'equipo_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->foreignId('equipo_id')->nullable()->constrained('equipos')->nullOnDelete();
                });
            }
        }
    }
};
