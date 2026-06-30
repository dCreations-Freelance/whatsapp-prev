<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Message;
use App\Services\Messaging\MessageStatus;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MessageController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'provider' => ['nullable', 'string', 'in:whatsapp,telegram'],
            'direction' => ['nullable', 'string', 'in:incoming,outgoing'],
            'status' => ['nullable', 'string', 'in:'.implode(',', MessageStatus::all())],
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'search' => ['nullable', 'string', 'max:120'],
        ]);

        $messages = Message::query()
            ->with('client')
            ->when($filters['provider'] ?? null, fn ($q, $v) => $q->where('provider', $v))
            ->when($filters['direction'] ?? null, fn ($q, $v) => $q->where('direction', $v))
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['client_id'] ?? null, fn ($q, $v) => $q->where('client_id', $v))
            ->when($filters['search'] ?? null, function ($q, string $v) {
                $q->where(function ($q) use ($v) {
                    $q->where('body', 'like', "%{$v}%")
                        ->orWhere('template_name', 'like', "%{$v}%")
                        ->orWhere('provider_message_id', 'like', "%{$v}%");
                });
            })
            ->when($filters['date_from'] ?? null, function ($q, $v) {
                $q->where(function ($q) use ($v) {
                    $q->whereDate('sent_at', '>=', $v)
                        ->orWhereDate('received_at', '>=', $v);
                });
            })
            ->when($filters['date_to'] ?? null, function ($q, $v) {
                $q->where(function ($q) use ($v) {
                    $q->whereDate('sent_at', '<=', $v)
                        ->orWhereDate('received_at', '<=', $v);
                });
            })
            ->latest('created_at')
            ->paginate(25)
            ->withQueryString();

        $statuses = MessageStatus::all();
        $providers = ['whatsapp' => 'WhatsApp', 'telegram' => 'Telegram'];
        $directions = ['incoming' => 'Recibido', 'outgoing' => 'Enviado'];
        $clients = Client::query()->orderBy('name')->get(['id', 'name']);

        return view('admin.messages.index', [
            'messages' => $messages,
            'filters' => $filters,
            'statuses' => $statuses,
            'providers' => $providers,
            'directions' => $directions,
            'clients' => $clients,
        ]);
    }
}
