<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SearchController extends Controller
{
    public function index(Request $request): View
    {
        $query = trim((string) $request->input('q', ''));

        $clients = collect();
        $orders = collect();

        if ($query !== '') {
            $clients = Client::query()
                ->where(function ($q) use ($query) {
                    $q->where('name', 'like', "%{$query}%")
                        ->orWhere('phone', 'like', "%{$query}%")
                        ->orWhere('provider_chat_id', 'like', "%{$query}%");
                })
                ->where('is_active', true)
                ->orderBy('name')
                ->limit(5)
                ->get();

            $orders = Order::query()
                ->with('client')
                ->where(function ($q) use ($query) {
                    $q->where('original_message', 'like', "%{$query}%")
                        ->orWhere('ai_summary', 'like', "%{$query}%")
                        ->orWhere('final_order', 'like', "%{$query}%")
                        ->orWhereHas('client', function ($q) use ($query) {
                            $q->where('name', 'like', "%{$query}%")
                                ->orWhere('phone', 'like', "%{$query}%");
                        });
                })
                ->latest()
                ->limit(5)
                ->get();
        }

        return view('search.index', [
            'query' => $query,
            'clients' => $clients,
            'orders' => $orders,
        ]);
    }
}
