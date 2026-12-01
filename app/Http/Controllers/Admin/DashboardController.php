<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\SalesChannel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    const LOW_STOCK = 5;

    public function index(Request $request) {
        $range = in_array($request->query('range'), ['today', '7d', '30d'], true) ?
            $request->query('range') : 'today';

        $start = match ($range) {
            '7d' => today()->subDays(6),
            '30d' => today()->subDays(29),
            default => today()
        };

        $notCancelled = fn ($q) => $q->where('created_at', '>=', $start)->where('status', '!=', 'cancelled');
        $revenue = (int) Order::where($notCancelled)->sum('total');
        $orderCount = Order::where($notCancelled)->count();

        $byChannel = SalesChannel::withCount(['orders as orders_count' => $notCancelled])
            ->withSum(['orders as revenue' => $notCancelled], 'total')
            ->get()
            ->each(fn ($channel) => $channel->revenue = (int) $channel->revenue);

        $statusCounts = Order::where('created_at', '>=', $start)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $topMenus = OrderDetail::select('menu_id', DB::raw('SUM(qty) as total_qty'))
            ->whereHas('order', $notCancelled)
            ->groupBy('menu_id')
            ->orderByDesc('total_qty')
            ->with('menu')
            ->limit(5)
            ->get();

        return view('admin.dashboard', [
            'range' => $range,
            'revenue' => $revenue,
            'orderCount' => $orderCount,
            'byChannel' => $byChannel,
            'statusCounts' => $statusCounts,
            'topMenus' => $topMenus,
            'recentOrders' => Order::with('salesChannel', 'payment')->latest()->limit(10)->get(),
            'lowStock' => Menu::where('stock', '<=', self::LOW_STOCK)->orderBy('stock')->get(),
            'lowStockLimit' => self::LOW_STOCK
        ]);
    }
}
