<?php

namespace App\Http\Controllers;

use App\Actions\ReviewOrderAction;
use App\Http\Requests\UpdateOrderReviewRequest;
use App\Models\Client;
use App\Models\Order;
use App\Models\User;
use App\Support\Days;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->input('status', 'pending_review');
        $search = $request->input('search');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $clientId = $request->input('client_id');
        $reviewedBy = $request->input('reviewed_by');
        $source = $request->input('source');

        $orders = Order::query()
            ->with(['client', 'reviewer', 'aiInterpretations' => fn ($query) => $query->latest()])
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->when($search, function ($query, string $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('original_message', 'like', "%{$search}%")
                        ->orWhere('ai_summary', 'like', "%{$search}%")
                        ->orWhereHas('client', function ($query) use ($search) {
                            $query->where('name', 'like', "%{$search}%")
                                ->orWhere('phone', 'like', "%{$search}%");
                        });
                });
            })
            ->when($dateFrom, fn ($query, $v) => $query->whereDate('created_at', '>=', $v))
            ->when($dateTo, fn ($query, $v) => $query->whereDate('created_at', '<=', $v))
            ->when($clientId, fn ($query, $v) => $query->where('client_id', $v))
            ->when($reviewedBy, fn ($query, $v) => $query->where('reviewed_by', $v))
            ->when($source, fn ($query, $v) => $query->where('source', $v))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $statusLabels = $this->statusLabels();
        $sourceLabels = [
            'whatsapp' => 'WhatsApp',
            'telegram' => 'Telegram',
            'manual' => 'Manual',
        ];
        $clients = Client::query()->orderBy('name')->get(['id', 'name']);
        $reviewers = User::query()
            ->whereHas('reviewedOrders')
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('admin.orders.index', compact(
            'orders',
            'statusLabels',
            'sourceLabels',
            'clients',
            'reviewers'
        ));
    }

    public function show(Order $order): View
    {
        $order->load([
            'client',
            'reviewer',
            'aiInterpretations' => fn ($query) => $query->latest(),
        ]);

        $days = Days::map();
        $statusLabels = $this->statusLabels();
        $suggestedFinalOrder = $this->suggestedFinalOrder($order);

        return view('admin.orders.show', compact('order', 'days', 'statusLabels', 'suggestedFinalOrder'));
    }

    public function update(UpdateOrderReviewRequest $request, Order $order): RedirectResponse
    {
        $order->update($request->validated());

        return redirect()->route('orders.show', $order)
            ->with('status', 'Pedido actualizado correctamente.');
    }

    public function approve(UpdateOrderReviewRequest $request, Order $order, ReviewOrderAction $reviewOrder): RedirectResponse
    {
        $data = $request->validated();
        $data['final_order'] = ($data['final_order'] ?? '') ?: $this->suggestedFinalOrder($order);

        $reviewOrder->execute($order, $request->user(), 'approved', $data);

        return redirect()->route('orders.show', $order)
            ->with('status', 'Pedido aprobado para gestion manual.');
    }

    public function markDoubtful(UpdateOrderReviewRequest $request, Order $order, ReviewOrderAction $reviewOrder): RedirectResponse
    {
        $reviewOrder->execute($order, $request->user(), 'doubtful', $request->validated());

        return redirect()->route('orders.show', $order)
            ->with('status', 'Pedido marcado como dudoso.');
    }

    public function discard(UpdateOrderReviewRequest $request, Order $order, ReviewOrderAction $reviewOrder): RedirectResponse
    {
        $reviewOrder->execute($order, $request->user(), 'discarded', $request->validated());

        return redirect()->route('orders.show', $order)
            ->with('status', 'Pedido descartado.');
    }

    private function statusLabels(): array
    {
        return [
            'pending_review' => 'Pendiente revision',
            'approved' => 'Aprobado',
            'doubtful' => 'Dudoso',
            'discarded' => 'Descartado',
            'cancelled' => 'Cancelado',
        ];
    }

    private function suggestedFinalOrder(Order $order): string
    {
        if ($order->final_order) {
            return $order->final_order;
        }

        if (is_array($order->interpreted_order) && count($order->interpreted_order) > 0) {
            return json_encode($order->interpreted_order, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?: '';
        }

        return $order->client?->usual_order ?? '';
    }
}
