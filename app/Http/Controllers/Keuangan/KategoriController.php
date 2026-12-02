<?php

namespace App\Http\Controllers\Keuangan;

use App\Http\Controllers\Controller;
use App\Models\Kategori;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KategoriController extends Controller
{
    public function index(): View
    {
        return view('keuangan.kategori', [
            'kategori' => Kategori::query()
                ->withCount('menus')
                ->orderBy('nama_kategori')
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:50', 'unique:kategori,nama_kategori'],
        ], [
            'nama_kategori.required' => 'Nama kategori wajib diisi.',
            'nama_kategori.max' => 'Nama kategori maksimal 50 karakter.',
            'nama_kategori.unique' => 'Nama kategori sudah digunakan.',
        ]);

        $kategori = new Kategori();
        $kategori->nama_kategori = trim($data['nama_kategori']);
        $kategori->status_aktif = 1;
        $kategori->save();

        return redirect()->route('keuangan.kategori')->with('status', 'Kategori berhasil ditambahkan.');
    }

    public function update(int $id_kategori, Request $request): RedirectResponse
    {
        $kategori = Kategori::query()->findOrFail($id_kategori);
        $data = $request->validate([
            'nama_kategori' => ['required', 'string', 'max:50', Rule::unique('kategori', 'nama_kategori')->ignore($kategori->id_kategori, 'id_kategori')],
            'status_aktif' => ['required', 'in:0,1'],
        ], [
            'nama_kategori.required' => 'Nama kategori wajib diisi.',
            'nama_kategori.max' => 'Nama kategori maksimal 50 karakter.',
            'nama_kategori.unique' => 'Nama kategori sudah digunakan.',
        ]);

        $kategori->nama_kategori = trim($data['nama_kategori']);
        $kategori->status_aktif = (int) $data['status_aktif'];
        $kategori->save();

        return redirect()->route('keuangan.kategori')->with('status', 'Kategori berhasil diperbarui.');
    }
}
