<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        Gate::authorize('viewAny', Order::class);

        $filters = [
            'active' => 'Aktif',
            'new' => 'Baru',
            'processing' => 'Disiapkan',
            'ready' => 'Siap',
            'done' => 'Selesai',
            'unpaid' => 'Belum dibayar',
        ];
        $selected = $request->query('filter');
        $filter = is_string($selected) && isset($filters[$selected]) ? $selected : 'active';

        $query = Order::query()
            ->select(['id', 'order_code', 'type', 'status', 'total', 'created_at'])
            ->with('payment:id,order_id,method,status')
            ->withCount('details')
            ->orderByDesc('id');

        match ($filter) {
            'active' => $query->whereIn('status', array_keys(Order::NEXT_STATUS)),
            'unpaid' => $query->whereHas('payment', fn ($payment) => $payment->where('status', 'pending')),
            default => $query->where('status', $filter),
        };

        $orders = $query->simplePaginate(20)->appends(['filter' => $filter]);

        return view('admin.dashboard', compact('orders', 'filter', 'filters'));
    }
}
