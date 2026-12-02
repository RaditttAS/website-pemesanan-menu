@extends('layouts.staf')

@section('title', 'Kelola Menu')
@section('heading', 'Kelola Menu')
@section('subtitle', 'Admin Keuangan · Kelola menu')

@section('content')
    <nav class="staff-tabs" aria-label="Pengelolaan menu">
        <a class="staff-tab" href="{{ route('keuangan.menu') }}" aria-current="page">Kelola Menu</a>
        <a class="staff-tab" href="{{ route('keuangan.kategori') }}">Kategori</a>
    </nav>

    @if ($kategori->isEmpty())
        <section class="staff-card">
            <h2>Tambah menu</h2>
            <p class="staff-muted">Tambahkan kategori terlebih dahulu sebelum membuat menu.</p>
        </section>
    @else
        <details class="staff-sticky-create" @if (old('nama_menu') !== null || old('harga') !== null || $errors->has('id_kategori')) open @endif>
            <summary class="staff-primary-button">Tambah Menu</summary>
            <form class="staff-form" method="POST" action="{{ route('keuangan.menu.store') }}">
                @csrf
                <label for="new-menu-category">Kategori</label>
                <select id="new-menu-category" name="id_kategori" required>
                    <option value="">Pilih kategori</option>
                    @foreach ($kategori as $category)
                        <option value="{{ $category->id_kategori }}" @selected(old('id_kategori') == $category->id_kategori)>{{ $category->nama_kategori }}{{ (int) $category->status_aktif !== 1 ? ' (Nonaktif)' : '' }}</option>
                    @endforeach
                </select>
                <label for="new-menu-name">Nama menu</label>
                <input id="new-menu-name" name="nama_menu" maxlength="100" value="{{ old('nama_menu') }}" required>
                <label for="new-menu-price">Harga</label>
                <div class="amount-input"><span>Rp</span><input id="new-menu-price" name="harga" type="number" min="0.01" step="0.01" max="99999999.99" value="{{ old('harga') }}" required></div>
                <button class="staff-primary-button" type="submit">Simpan Menu</button>
            </form>
        </details>
    @endif

    @forelse ($menus as $menu)
        <article class="staff-card management-card">
            <div class="report-row">
                <div>
                    <h2>{{ $menu->nama_menu }}</h2>
                    <p class="staff-muted">{{ $menu->kategori?->nama_kategori }} · {{ \App\Support\Format::rupiah($menu->harga) }}</p>
                </div>
                <span class="session-status {{ (int) $menu->status_aktif === 1 ? '' : 'session-status--closed' }}">{{ (int) $menu->status_aktif === 1 ? 'Aktif' : 'Nonaktif' }}</span>
            </div>
            <p class="staff-muted">Ketersediaan: {{ (int) $menu->status_tersedia === 1 ? 'Tersedia' : 'Habis' }}</p>
            <details>
                <summary class="staff-secondary-button">Ubah Menu</summary>
                <form class="staff-form" method="POST" action="{{ route('keuangan.menu.update', ['id_menu' => $menu->id_menu]) }}">
                    @csrf
                    @method('PATCH')
                    <label for="category-{{ $menu->id_menu }}">Kategori</label>
                    <select id="category-{{ $menu->id_menu }}" name="id_kategori" required>
                        @foreach ($kategori as $category)
                            <option value="{{ $category->id_kategori }}" @selected((int) $menu->id_kategori === (int) $category->id_kategori)>{{ $category->nama_kategori }}</option>
                        @endforeach
                    </select>
                    <label for="name-{{ $menu->id_menu }}">Nama menu</label>
                    <input id="name-{{ $menu->id_menu }}" name="nama_menu" maxlength="100" value="{{ $menu->nama_menu }}" required>
                    <label for="price-{{ $menu->id_menu }}">Harga</label>
                    <div class="amount-input"><span>Rp</span><input id="price-{{ $menu->id_menu }}" name="harga" type="number" min="0.01" step="0.01" max="99999999.99" value="{{ $menu->harga }}" required></div>
                    <label for="active-{{ $menu->id_menu }}">Status</label>
                    <select id="active-{{ $menu->id_menu }}" name="status_aktif">
                        <option value="1" @selected((int) $menu->status_aktif === 1)>Aktif</option>
                        <option value="0" @selected((int) $menu->status_aktif !== 1)>Nonaktif</option>
                    </select>
                    <button class="staff-primary-button" type="submit">Simpan Perubahan</button>
                </form>
            </details>
        </article>
    @empty
        <p class="staff-card staff-muted">Belum ada menu.</p>
    @endforelse
    <div class="staff-create-spacer" aria-hidden="true"></div>
@endsection

@section('navigation')
    @include('keuangan._navigasi')
@endsection
