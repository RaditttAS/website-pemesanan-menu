<?php

namespace App\Http\Controllers\Dapur;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KetersediaanMenuController extends Controller
{
    public function index(): View
    {
        $menus = Menu::query()
            ->with('kategori')
            ->where('status_aktif', 1)
            ->whereHas('kategori', fn ($query) => $query->where('status_aktif', 1))
            ->orderBy('nama_menu')
            ->get();

        return view('dapur.menu', ['menus' => $menus]);
    }

    public function ubah(int $id_menu, Request $request): RedirectResponse
    {
        $data = $request->validate([
            'status_tersedia' => ['required', 'in:0,1'],
        ]);

        $menu = Menu::query()
            ->where('status_aktif', 1)
            ->findOrFail($id_menu);
        $menu->status_tersedia = (int) $data['status_tersedia'];
        $menu->save();

        return redirect()->route('dapur.menu')->with(
            'status',
            $menu->status_tersedia === 1
                ? sprintf('"%s" ditandai tersedia.', $menu->nama_menu)
                : sprintf('"%s" ditandai habis.', $menu->nama_menu)
        );
    }
}
