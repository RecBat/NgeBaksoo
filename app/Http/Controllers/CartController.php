<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use App\Models\Promo;
use App\Services\Cart;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CartController extends Controller
{
    private function count(Cart $cart): int
    {
        return (int) collect($cart->items())->sum('qty');
    }

    public function show(Cart $cart){
        $subtotal = $cart->subtotal();

        return view('cart.show', [
            'lines' => $cart->lines(),
            'subtotal' => $subtotal,
            'promo' => $cart->promo(),
            'discount' => $cart->discount($subtotal),
            'issues' => $cart->stockIssues(),
        ]);
    }

    public function add(Request $request, Cart $cart){
        $data = $request->validate([
            'menu_id' => 'required|exists:menus,id',
            'qty' => 'required|integer|min:1',
            'choices' => 'nullable|array',
            'choices.*' => 'nullable',
            'note' => 'nullable|string|max:255'
        ]);

        $menu = Menu::with('optionGroups.choices')->findOrFail($data['menu_id']);
        $chosen = collect($data['choices'] ?? [])->flatten()
            ->map(fn ($id) => (int) $id)->filter()->unique();

        $validIds = $menu->optionGroups->flatMap(fn ($g) => $g->choices->pluck('id'));
        if ($chosen->diff($validIds)->isNotEmpty()){
            throw ValidationException::withMessages(['choices' => 'Pilihan tidak valid']);
        }

        foreach ($menu->optionGroups as $group){
            $count = $group->choices->pluck('id')->intersect($chosen)->count();
            if($group->is_required && $count === 0){
                throw ValidationException::withMessages(['choices' => "Pilih {$group->name} dulu"]);
            }

            if(! $group->is_multiple && $count > 1){
                throw ValidationException::withMessages(['choices' => "{$group->name} hanya boleh 1 pilihan"]);
            }
        }

        $inCart = collect($cart->items())->where('menu_id', $menu->id)->sum('qty');

        if($inCart + $data['qty'] > $menu->stock){
            throw ValidationException::withMessages([
                'qty' => "Stok {$menu->name} tersisa {$menu->stock}, di keranjang sudah {$inCart}"
            ]);
        }

        $cart->add($menu, $data['qty'], $chosen->values()->all(), $data['note'] ?? null);

        $message = "{$menu->name} berhasil masuk keranjang";

        if($request->wantsJson()){
            return response()->json([
                'message' => $message,
                'cartCount' => $this->count($cart),
                'remaining' => max(0, $menu->stock - ($inCart + $data['qty'])),
            ]);
        }

        if($request->boolean('buy_now')){
            return redirect()->route('checkout.show');
        }

        if($request->boolean('return_to_menu')){
            return redirect()
                ->route('menu', array_filter($request->only(['category', 'q']), fn ($v) => $v !== null && $v !== ''))
                ->withFragment('menu-'.$menu->id)
                ->with('added_menu_id', $menu->id)
                ->with('status', $message);
        }

        return back()->with('status', $message);
    }

    public function update(Request $request, Cart $cart, $index) {
        $data = $request->validate(['qty' => 'required|integer|min:1']);
        $items = $cart->items();
        abort_unless(isset($items[$index]), 404);

        $menu = Menu::findOrFail($items[$index]['menu_id']);
        $others = collect($items)->except([$index])->where('menu_id', $menu->id)->sum('qty');
        if($others + $data['qty'] > $menu->stock){
            throw ValidationException::withMessages(['qty' => "Stok {$menu->name} tersisa {$menu->stock}"]);
        }

        $cart->update((int) $index, $data['qty']);
        
        if($request->wantsJson()){
            $subtotal = $cart->subtotal();
            $issues = $cart->stockIssues();
            $line = collect($cart->lines())->firstWhere('index', (int) $index);

            return response()->json([
                'qty' => (int) $data['qty'],
                'lineTotal' => $line['subtotal'] ?? 0,
                'cartCount' => $this->count($cart),
                'summary' => view('cart.summary-values', [
                    'subtotal' => $subtotal,
                    'discount' => $cart->discount($subtotal),
                    'promo' => $cart->promo(),
                ])->render(),
                'stock' => view('cart.stock-notice', ['issues' => $issues])->render(),
                'canCheckout' => empty($issues),
            ]);
        }
        
        return back();
    }

    public function remove(Cart $cart, $index){
        $cart->remove((int) $index);
        return back();
    }

    public function promo(Request $request, Cart $cart){
        $request->validate(['code' => 'required|string']);
        $promo = Promo::where('code', strtoupper($request->code))->first();
        if(!$promo){
            throw ValidationException::withMessages(['code' => 'Kode promo tidak valid']);
        }

        if ($cart->subtotal() < $promo->min_spend){
            $min = number_format($promo->min_spend, 0, ',', '.');
            throw ValidationException::withMessages(['code' => "Belanja minimal Rp{$min}"]);
        }
        
        session(['promo_code' => $promo->code]);
        return back()->with('status', 'Promo berhasil dipasang');
    }
}
