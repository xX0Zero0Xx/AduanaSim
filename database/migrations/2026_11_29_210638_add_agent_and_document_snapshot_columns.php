<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('departamentos', function (Blueprint $table) {
            $table->foreignId('agente_id')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
            $table->index(['agente_id', 'activo']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('agente_id')->nullable()->after('departamento_id')->constrained('users')->nullOnDelete();
            $table->index(['agente_id', 'rol']);
        });

        foreach (['pedimentos', 'coves', 'dodas'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->foreignId('agente_id')->nullable()->after('user_id')->constrained('users')->nullOnDelete();
                $table->foreignId('departamento_id')->nullable()->after('agente_id')->constrained('departamentos')->nullOnDelete();
                $table->foreignId('enviado_por')->nullable()->after('revisado_por')->constrained('users')->nullOnDelete();
                $table->index(['agente_id', 'estatus']);
                $table->index(['departamento_id', 'estatus']);
            });
        }

        DB::table('departamentos')->whereNull('agente_id')->orderBy('id')->eachById(function ($departamento) {
            $agenteId = DB::table('users')
                ->where('id', $departamento->created_by)
                ->where('rol', 'agente')
                ->value('id');

            if ($agenteId) {
                DB::table('departamentos')->where('id', $departamento->id)->update(['agente_id' => $agenteId]);
            }
        });

        DB::table('users')->where('rol', 'capturista')->orderBy('id')->eachById(function ($capturista) {
            $departamento = $capturista->departamento_id
                ? DB::table('departamentos')->where('id', $capturista->departamento_id)->first()
                : null;

            DB::table('users')->where('id', $capturista->id)->update([
                'agente_id' => $departamento?->agente_id,
            ]);
        });

        foreach (['pedimentos', 'coves', 'dodas'] as $tableName) {
            DB::table($tableName)->orderBy('id')->eachById(function ($document) use ($tableName) {
                $capturista = DB::table('users')->where('id', $document->user_id)->first();

                if (! $capturista) {
                    return;
                }

                DB::table($tableName)->where('id', $document->id)->update([
                    'departamento_id' => $capturista->departamento_id,
                    'agente_id' => $capturista->agente_id,
                ]);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['pedimentos', 'coves', 'dodas'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropConstrainedForeignId('enviado_por');
                $table->dropConstrainedForeignId('departamento_id');
                $table->dropConstrainedForeignId('agente_id');
            });
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('agente_id');
        });

        Schema::table('departamentos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('agente_id');
        });
    }
};
