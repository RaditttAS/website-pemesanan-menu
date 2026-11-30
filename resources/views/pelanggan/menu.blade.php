@extends('layouts.pelanggan')

@section('title', '[NAMA RESTORAN] - Menu')

@section('navigation')
    <nav class="customer-navigation" aria-label="Navigasi pelanggan">
        <a class="customer-nav-link" href="{{ route('meja.keranjang.index', ['kode_qr' => $kodeQr]) }}">
            <span aria-hidden="true">🛒</span>
            Keranjang <span class="customer-count">{{ $jumlahItem }}</span>
        </a>
        @if ($konteks['sesi_ref'] !== null)
            <a class="customer-nav-link" href="{{ route('meja.status', ['kode_qr' => $kodeQr]) }}">Status Pesanan</a>
        @endif
    </nav>
@endsection

@section('content')
    <section class="customer-intro">
        <p class="customer-eyebrow">Menu restoran</p>
        <h1>Pilih menu favorit Anda</h1>
        <p>Meja {{ $meja->nomor_meja }}</p>
    </section>

    @if ($categories->isNotEmpty())
        <nav class="category-navigation" aria-label="Kategori menu">
            @foreach ($categories as $category)
                <a class="category-chip" href="#kategori-{{ $category->id_kategori }}">
                    {{ $category->nama_kategori }}
                </a>
            @endforeach
        </nav>
    @endif

    @forelse ($categories as $category)
        <section class="customer-category" id="kategori-{{ $category->id_kategori }}">
            <h2>{{ $category->nama_kategori }}</h2>
            <div class="customer-menu-list">
                @foreach ($category->menus as $menu)
                    <article class="customer-menu-card">
                        <div class="menu-image-placeholder" aria-hidden="true">Foto menu</div>
                        <div class="customer-menu-info">
                            <h3>{{ $menu->nama_menu }}</h3>
                            <p class="customer-price">{{ \App\Support\Format::rupiah($menu->harga) }}</p>
                            @if ((int) $menu->status_tersedia !== 1)
                                <span class="availability-label">HABIS</span>
                            @endif
                            @if ((int) $menu->status_tersedia === 1)
                                <form method="POST" action="{{ route('meja.keranjang.store', ['kode_qr' => $kodeQr]) }}">
                                    @csrf
                                    <input type="hidden" name="id_menu" value="{{ $menu->id_menu }}">
                                    <button class="customer-button" type="submit">+ Tambah</button>
                                </form>
                            @else
                                <button class="customer-button" type="button" disabled>+ Tambah</button>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @empty
        <p class="customer-empty">Belum tersedia menu pada kategori ini</p>
    @endforelse
@endsection
