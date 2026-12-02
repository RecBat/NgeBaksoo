<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Menu;
use App\Services\Cart;
use Illuminate\Http\Request;

class MenuController extends Controller
{
    private function filters(Request $request): array
    {
        return array_filter([
            'category' => $request->filled('category') ? (int) $request->query('category') : null,
            'q' => trim((string) $request->query('q', '')) ?: null,
        ], fn ($value) => $value !== null);
    }

    public function index(Request $request, Cart $cart){
        $filters = $this->filters($request);
        $categoryId = $filters['category'] ?? null;
        $search = $filters['q'] ?? '';

        $categories = Category::orderBy('id')->get();

        $menus = Menu::with('category', 'optionGroups.choices')
            ->when($categoryId !== null, fn ($q) => $q->where('category_id', $categoryId))
            ->when($search !== '', fn($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('id')
            ->get();
        
        $items = collect($cart->items());

        return view('menu.index', [
            'menus' => $menus,
            'categories' => $categories,
            'categoryId' => $categoryId,
            'search' => $search,
            'filters' => $filters,
            'cartCounts' => $items->groupBy('menu_id')->map(fn ($rows) => (int) $rows->sum('qty')),
            'cartLines' => $cart->lines(),
            'cartCount' => (int) $items->sum('qty'),
            'cartSubtotal' => $cart->subtotal(),
            'promo' => $cart->promo()
            ]);
    }

    public function show(Request $request, Menu $menu, Cart $cart){
        $menu->load('category', 'optionGroups.choices');

        $inCart = (int) collect($cart->items())->where('menu_id', $menu->id)->sum('qty');
        $data = [
            'menu' => $menu,
            'available' => max(0, $menu->stock - $inCart),
            'filters' => $this->filters($request),
        ];

        if($request->wantsJson()){
            return response()->json([
                'html' => view('menu.item-content', $data + ['heading' => 'h2'])->render(),
            ]);
        }

        return view('menu.show', $data);
    }
}
