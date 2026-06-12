<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreClientRequest;
use App\Http\Requests\UpdateClientRequest;
use App\Models\Client;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClientController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->input('search');
        $visitDay = $request->input('visit_day');
        $consentStatus = $request->input('consent_status');
        $activeFilter = $request->input('is_active');

        $clients = Client::query()
            ->when($search, fn ($q, $v) => $q->where(function ($q) use ($v) {
                $q->where('name', 'like', "%{$v}%")
                    ->orWhere('phone', 'like', "%{$v}%");
            }))
            ->when($visitDay, fn ($q, $v) => $q->where('visit_day', $v))
            ->when($consentStatus, fn ($q, $v) => $q->where('consent_status', $v))
            ->when($activeFilter !== null, fn ($q) => $q->where('is_active', $activeFilter === '1'))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $days = [
            'monday' => 'Lunes',
            'tuesday' => 'Martes',
            'wednesday' => 'Miercoles',
            'thursday' => 'Jueves',
            'friday' => 'Viernes',
            'saturday' => 'Sabado',
            'sunday' => 'Domingo',
        ];

        return view('admin.clients.index', compact('clients', 'days'));
    }

    public function create(): View
    {
        $days = [
            'monday' => 'Lunes',
            'tuesday' => 'Martes',
            'wednesday' => 'Miercoles',
            'thursday' => 'Jueves',
            'friday' => 'Viernes',
            'saturday' => 'Sabado',
            'sunday' => 'Domingo',
        ];

        return view('admin.clients.create', compact('days'));
    }

    public function store(StoreClientRequest $request): RedirectResponse
    {
        $client = Client::create($request->validated());

        return redirect()->route('clients.show', $client)
            ->with('status', 'Cliente creado correctamente.');
    }

    public function show(Client $client): View
    {
        $client->load(['orders' => fn ($q) => $q->latest()->limit(20), 'whatsappMessages' => fn ($q) => $q->latest()->limit(20)]);

        $days = [
            'monday' => 'Lunes',
            'tuesday' => 'Martes',
            'wednesday' => 'Miercoles',
            'thursday' => 'Jueves',
            'friday' => 'Viernes',
            'saturday' => 'Sabado',
            'sunday' => 'Domingo',
        ];

        $consentLabels = [
            'pending' => 'Pendiente',
            'approved' => 'Aprobado',
            'denied' => 'Denegado',
        ];

        $statusLabels = [
            'pending_review' => 'Pendiente revision',
            'approved' => 'Aprobado',
            'doubtful' => 'Dudoso',
            'discarded' => 'Descartado',
            'cancelled' => 'Cancelado',
        ];

        return view('admin.clients.show', compact('client', 'days', 'consentLabels', 'statusLabels'));
    }

    public function edit(Client $client): View
    {
        $days = [
            'monday' => 'Lunes',
            'tuesday' => 'Martes',
            'wednesday' => 'Miercoles',
            'thursday' => 'Jueves',
            'friday' => 'Viernes',
            'saturday' => 'Sabado',
            'sunday' => 'Domingo',
        ];

        return view('admin.clients.edit', compact('client', 'days'));
    }

    public function update(UpdateClientRequest $request, Client $client): RedirectResponse
    {
        $client->update($request->validated());

        return redirect()->route('clients.show', $client)
            ->with('status', 'Cliente actualizado correctamente.');
    }

    public function destroy(Client $client): RedirectResponse
    {
        $client->delete();

        return redirect()->route('clients.index')
            ->with('status', 'Cliente eliminado correctamente.');
    }

    public function toggleActive(Client $client): RedirectResponse
    {
        $client->update(['is_active' => ! $client->is_active]);

        return redirect()->back()
            ->with('status', $client->is_active ? 'Cliente activado.' : 'Cliente desactivado.');
    }
}
