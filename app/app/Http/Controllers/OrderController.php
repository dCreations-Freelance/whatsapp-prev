<?php

namespace App\Http\Controllers;

use App\Actions\ReviewOrderAction;
use App\Http\Requests\UpdateOrderReviewRequest;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->input('status', 'pending_review');
        $search = $request->input('search');

        $orders = Order::query()
            ->with(['client', 'aiInterpretations' => fn ($query) => $query->latest()])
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
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $statusLabels = $this->statusLabels();

        return view('admin.orders.index', compact('orders', 'statusLabels'));
    }

    public function show(Order $order): View
    {
        $order->load([
            'client',
            'reviewer',
            'aiInterpretations' => fn ($query) => $query->latest(),
        ]);

        $days = [
            'monday' => 'Lunes',
            'tuesday' => 'Martes',
            'wednesday' => 'Miercoles',
            'thursday' => 'Jueves',
            'friday' => 'Viernes',
            'saturday' => 'Sabado',
            'sunday' => 'Domingo',
        ];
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
