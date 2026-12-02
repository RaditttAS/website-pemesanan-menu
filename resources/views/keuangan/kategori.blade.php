@extends('layouts.staf')

@section('title', 'Kategori Menu')
@section('heading', 'Kategori Menu')
@section('subtitle', 'Admin Keuangan · Kelola kategori')
@section('back', route('keuangan.menu'))

@section('content')
    <nav class="staff-tabs" aria-label="Pengelolaan menu">
        <a class="staff-tab" href="{{ route('keuangan.menu') }}">Kelola Menu</a>
        <a class="staff-tab" href="{{ route('keuangan.kategori') }}" aria-current="page">Kategori</a>
    </nav>

    <details class="staff-sticky-create" @if (old('nama_kategori') !== null) open @endif>
        <summary class="staff-primary-button">Tambah Kategori</summary>
        <form class="staff-form" method="POST" action="{{ route('keuangan.kategori.store') }}">
            @csrf
            <label for="nama-kategori">Nama kategori</label>
            <input id="nama-kategori" name="nama_kategori" maxlength="50" value="{{ old('nama_kategori') }}" required>
            <button class="staff-primary-button" type="submit">Simpan Kategori</button>
        </form>
    </details>

    @forelse ($kategori as $item)
        <article class="staff-card management-card">
            <div class="report-row">
                <h2>{{ $item->nama_kategori }}</h2>
                <span class="session-status {{ (int) $item->status_aktif === 1 ? '' : 'session-status--closed' }}">{{ (int) $item->status_aktif === 1 ? 'Aktif' : 'Nonaktif' }}</span>
            </div>
            <p class="staff-muted">{{ $item->menus_count }} menu</p>
            <details>
                <summary class="staff-secondary-button">Ubah Kategori</summary>
                <form class="staff-form" method="POST" action="{{ route('keuangan.kategori.update', ['id_kategori' => $item->id_kategori]) }}">
                    @csrf
                    @method('PATCH')
                    <label for="kategori-{{ $item->id_kategori }}">Nama kategori</label>
                    <input id="kategori-{{ $item->id_kategori }}" name="nama_kategori" maxlength="50" value="{{ $item->nama_kategori }}" required>
                    <label for="status-kategori-{{ $item->id_kategori }}">Status</label>
                    <select id="status-kategori-{{ $item->id_kategori }}" name="status_aktif">
                        <option value="1" @selected((int) $item->status_aktif === 1)>Aktif</option>
                        <option value="0" @selected((int) $item->status_aktif !== 1)>Nonaktif</option>
                    </select>
                    <button class="staff-primary-button" type="submit">Simpan Perubahan</button>
                </form>
            </details>
        </article>
    @empty
        <p class="staff-card staff-muted">Belum ada kategori.</p>
    @endforelse
    <div class="staff-create-spacer" aria-hidden="true"></div>
@endsection

@section('navigation')
    @include('keuangan._navigasi')
@endsection
