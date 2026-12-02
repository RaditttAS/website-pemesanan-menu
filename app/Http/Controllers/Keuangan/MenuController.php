<?php

namespace App\Http\Controllers\Keuangan;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use App\Models\Menu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MenuController extends Controller
{
    public function index(): View
    {
        return view('keuangan.menu', [
            'menus' => Menu::query()->with('kategori')->orderBy('nama_menu')->get(),
            'kategori' => Kategori::query()->orderBy('nama_kategori')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'id_kategori' => ['required', 'integer', 'exists:kategori,id_kategori'],
            'nama_menu' => ['required', 'string', 'max:100'],
            'harga' => ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:99999999.99'],
        ], [
            'id_kategori.required' => 'Pilih kategori menu.',
            'id_kategori.exists' => 'Kategori menu tidak valid.',
            'nama_menu.required' => 'Nama menu wajib diisi.',
            'nama_menu.max' => 'Nama menu maksimal 100 karakter.',
            'harga.required' => 'Harga wajib diisi.',
            'harga.numeric' => 'Harga harus berupa angka.',
            'harga.gt' => 'Harga harus lebih dari Rp 0.',
            'harga.decimal' => 'Harga maksimal memiliki dua angka desimal.',
        ]);

        validator($data, [
            'nama_menu' => [Rule::unique('menu', 'nama_menu')->where('id_kategori', $data['id_kategori'])],
        ], [
            'nama_menu.unique' => 'Nama menu sudah digunakan dalam kategori tersebut.',
        ])->validate();

        $menu = new Menu();
        $menu->id_kategori = $data['id_kategori'];
        $menu->nama_menu = trim($data['nama_menu']);
        $menu->harga = $data['harga'];
        $menu->status_aktif = 1;
        $menu->status_tersedia = 1;
        $menu->save();

        return redirect()->route('keuangan.menu')->with('status', 'Menu berhasil ditambahkan.');
    }

    public function update(int $id_menu, Request $request): RedirectResponse
    {
        $menu = Menu::query()->findOrFail($id_menu);
        $data = $request->validate([
            'id_kategori' => ['required', 'integer', 'exists:kategori,id_kategori'],
            'nama_menu' => ['required', 'string', 'max:100'],
            'harga' => ['required', 'numeric', 'gt:0', 'decimal:0,2', 'max:99999999.99'],
            'status_aktif' => ['required', 'in:0,1'],
        ], [
            'id_kategori.required' => 'Pilih kategori menu.',
            'id_kategori.exists' => 'Kategori menu tidak valid.',
            'nama_menu.required' => 'Nama menu wajib diisi.',
            'nama_menu.max' => 'Nama menu maksimal 100 karakter.',
            'harga.required' => 'Harga wajib diisi.',
            'harga.numeric' => 'Harga harus berupa angka.',
            'harga.gt' => 'Harga harus lebih dari Rp 0.',
            'harga.decimal' => 'Harga maksimal memiliki dua angka desimal.',
        ]);

        validator($data, [
            'nama_menu' => [
                Rule::unique('menu', 'nama_menu')
                    ->where('id_kategori', $data['id_kategori'])
                    ->ignore($menu->id_menu, 'id_menu'),
            ],
        ], [
            'nama_menu.unique' => 'Nama menu sudah digunakan dalam kategori tersebut.',
        ])->validate();

        $menu->id_kategori = $data['id_kategori'];
        $menu->nama_menu = trim($data['nama_menu']);
        $menu->harga = $data['harga'];
        $menu->status_aktif = (int) $data['status_aktif'];
        $menu->save();

        return redirect()->route('keuangan.menu')->with('status', 'Menu berhasil diperbarui.');
    }
}
