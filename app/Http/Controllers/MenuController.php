<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Menu;
use App\Services\Cart;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function index(Request $request, Cart $cart): View
    {
        $filters = $this->filters($request);
        $categoryId = $filters['category'];
        $search = $filters['q'] ?? '';
        $categories = Category::orderBy('id')->get();
        $menus = Menu::with('category')
            ->when($categoryId !== null, fn ($q) => $q->where('category_id', $categoryId))
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->orderBy('id')
            ->get();

        $cartCounts = collect($cart->items())->groupBy('menu_id')
            ->map(fn ($items) => $items->sum('qty'));
        $cartCount = $cartCounts->sum();

        return view('menu.index', compact('menus', 'categories', 'categoryId', 'search', 'filters', 'cartCounts', 'cartCount'));
    }

    public function show(Request $request, Menu $menu, Cart $cart): View|JsonResponse
    {
        $menu->load('category', 'optionGroups.choices');
        $items = collect($cart->items());
        $available = max(0, $menu->stock - $items->where('menu_id', $menu->id)->sum('qty'));
        $cartCount = $items->sum('qty');
        $filters = $this->filters($request);

        $data = compact('menu', 'available', 'cartCount', 'filters');

        if ($request->expectsJson()) {
            return response()->json([
                'title' => $menu->name,
                'html' => view('menu.item-content', $data + ['heading' => 'h2'])->render(),
            ])->header('Cache-Control', 'private, no-store')->header('Vary', 'Accept');
        }

        return view('menu.show', $data);
    }

    private function filters(Request $request): array
    {
        $category = $request->query('category');
        $query = $request->query('q');
        $search = is_string($query) ? trim($query) : '';

        return [
            'category' => is_string($category) && ctype_digit($category) ? (int) $category : null,
            'q' => $search === '' ? null : $search,
        ];
    }
}
