<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agendamentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->constrained('clientes')->cascadeOnDelete();
            $table->foreignId('servico_id')->constrained('servicos')->restrictOnDelete();
            $table->dateTime('inicio');
            $table->dateTime('fim');
            $table->string('status', 20)->default('agendado');
            // Preço gravado no momento do agendamento: mudar a tabela de preços não altera o histórico.
            $table->unsignedInteger('preco_centavos');
            $table->text('observacoes')->nullable();
            $table->timestamps();

            $table->index(['inicio', 'fim']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agendamentos');
    }
};
