<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\OptionChoice;
use App\Models\OptionGroup;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class OptionController extends Controller
{
    public function storeGroup(Request $request, Menu $menu){
        $data = $request->validate(['name' => 'required|string|max:100']);

        $menu->optionGroups()->create($data + [
            'is_required' => false,
            'is_multiple' => $request->boolean('is_multiple')
        ]);

        return back()->with('status', "Grup {$data['name']} ditambahkan. Tambahkan minimal 1 pilihan.");
    }

    public function updateGroup(Request $request, OptionGroup $group){
        $data = $request->validate(['name' => 'required|string|max:100']);

        if ($request->boolean('is_required') && $group->choices()->count() === 0) {
            throw ValidationException::withMessages([
                'choice' => 'Tambahkan minimal 1 pilihan dulu sebelum menjadikan grup ini wajib.'
            ]);
        }
        
        $group->update($data + [
            'is_required' => $request->boolean('is_required'),
            'is_multiple' => $request->boolean('is_multiple')
        ]);

        return back()->with('status', 'Grup pilihan diperbarui.');
    }

    public function destroyGroup (OptionGroup $group){
        $name = $group->name;
        $group->delete();
        return back()->with('status', "Grup {$name} berhasil dihapus.");
    }

    public function storeChoice(Request $request, OptionGroup $group){
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'extra_price' => 'nullable|integer|min:0'
        ]);

        $group->choices()->create([
            'name' => $data['name'],
            'extra_price' => $data['extra_price'] ?? 0
        ]);

        return back()->with('status', "Pilihan {$data['name']} berhasil ditambahkan.");
    }

    public function updateChoice(Request $request, OptionChoice $choice){
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'extra_price' => 'nullable|integer|min:0'
        ]);

        $choice->update([
            'name' => $data['name'],
            'extra_price' => $data['extra_price'] ?? 0
        ]);

        return back()->with('status', 'Pilihan diperbarui.');
    }

    public function destroyChoice(OptionChoice $choice){
        $group = $choice->optionGroup;
        if ($group->is_required && $group->choices()->count() <= 1){
            throw ValidationException::withMessages([
                'choice' => "Grup wajib punya minimal 1 pilihan. Hapus grup bila tidak diperlukan."
            ]);
        }
        $choice->delete();
        return back()->with('status', 'Pilihan dihapus');
    }
}