<?php

namespace App\Http\Controllers;

use App\Http\Requests\ServicoRequest;
use App\Models\Servico;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ServicoController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('servicos/Index', [
            'servicos' => Servico::query()->withCount('agendamentos')->orderByDesc('ativo')->orderBy('nome')->get(),
        ]);
    }

    public function store(ServicoRequest $request): RedirectResponse
    {
        Servico::query()->create($request->dados());

        return back()->with('sucesso', 'Serviço cadastrado.');
    }

    public function update(ServicoRequest $request, Servico $servico): RedirectResponse
    {
        $servico->update($request->dados());

        return back()->with('sucesso', 'Serviço atualizado. Agendamentos já feitos mantêm o preço antigo.');
    }

    public function destroy(Servico $servico): RedirectResponse
    {
        if ($servico->agendamentos()->exists()) {
            $servico->update(['ativo' => false]);

            return back()->with('sucesso', 'O serviço tem agendamentos no histórico, então foi desativado em vez de excluído.');
        }

        $servico->delete();

        return back()->with('sucesso', 'Serviço excluído.');
    }
}
