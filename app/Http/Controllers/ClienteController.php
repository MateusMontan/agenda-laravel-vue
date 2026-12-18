<?php

namespace App\Http\Controllers;

use App\Http\Requests\ClienteRequest;
use App\Models\Cliente;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ClienteController extends Controller
{
    public function index(Request $request): Response
    {
        $busca = trim((string) $request->query('busca', ''));

        return Inertia::render('clientes/Index', [
            'clientes' => Cliente::query()
                ->busca($busca)
                ->withCount('agendamentos')
                ->orderBy('nome')
                ->paginate(12)
                ->withQueryString(),
            'busca' => $busca,
        ]);
    }

    public function store(ClienteRequest $request): RedirectResponse
    {
        $cliente = Cliente::query()->create($request->validated());

        return back()->with('sucesso', "Cliente {$cliente->nome} cadastrado(a).");
    }

    public function update(ClienteRequest $request, Cliente $cliente): RedirectResponse
    {
        $cliente->update($request->validated());

        return back()->with('sucesso', 'Dados do cliente atualizados.');
    }

    public function destroy(Cliente $cliente): RedirectResponse
    {
        $cliente->delete();

        return back()->with('sucesso', "Cliente {$cliente->nome} excluído(a), junto com os agendamentos.");
    }
}
