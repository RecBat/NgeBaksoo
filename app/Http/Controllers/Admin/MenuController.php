<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Menu;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class MenuController extends Controller
{
    private function rules(){
        return [
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'price' => 'required|integer|min:0',
            'stock' => 'required|integer|min:0',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048'
        ];
    }

    public function index(Request $request){
        $search = $request->query('q');
        $categoryId = $request->query('category');

        return view('admin.menus.index', [
            'menus' => Menu::with('category')
                ->when($categoryId, fn($q) => $q->where('category_id', $categoryId))
                ->when($search, fn($q) => $q->where('name', 'like', "%{$search}%"))
                ->orderBy('id')
                ->paginate(20)
                ->withQueryString(),
            'categories' => Category::orderBy('id')->get(),
            'categoryId' => $categoryId,
            'search' => $search
        ]);
    }

    public function create(){
        return view('admin.menus.form', [
            'menu' => new Menu(),
            'categories' => Category::orderBy('id')->get()
        ]);
    }

    public function store(Request $request){
        $data = $request->validate($this->rules());

        if($request->hasFile('image')){
            $data['image'] = $request->file('image')->store('menus', 'public');
        }

        $menu = Menu::create($data);
        return redirect()->route('admin.menus.edit', $menu)->with('status', 'Menu berhasil ditambahkan');
    }

    public function edit(Menu $menu){
        $menu->load('optionGroups.choices');

        return view('admin.menus.form', [
            'menu' => $menu,
            'categories' => Category::orderBy('id')->get()
        ]);
    }

    public function update(Request $request, Menu $menu){
        $data = $request->validate($this->rules());

        if($request->hasFile('image')){
            if($menu->image){
                Storage::disk('public')->delete($menu->image);
            }
            $data['image'] = $request->file('image')->store('menus', 'public');
        }else{
            unset($data['image']);
        }

        $menu->update($data);
        return redirect()->route('admin.menus.index')->with('status', 'Menu berhasil diperbarui');
    }

    public function updateStock(Request $request, Menu $menu){
        $data = $request->validate(['stock' => 'required|integer|min:0']);
        $menu->update($data);
        return back()->with('status', "Stok {$menu->name} diperbarui");
    }

    public function destroy (Menu $menu){
        if($menu->orderDetails()->exists()){
            throw ValidationException::withMessages([
                'menu' => "{$menu->name} sudah pernah dipesan dan tidak bisa dihapus. Set stok = 0"
            ]);
        }

        if($menu->image){
            Storage::disk('public')->delete($menu->image);
        }
        $menu->delete();
        return redirect()->route('admin.menus.index')->with('status', 'Menu berhasil dihapus');
    }
}
