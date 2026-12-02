@extends('layouts.pelanggan')

@section('body-class', 'customer-menu-page')
@section('title', 'myResto - Menu')

@section('content')
    <div
        class="customer-toast customer-toast--success{{ session('menu_added') ? ' is-visible' : '' }}"
        data-toast
        role="status"
        aria-live="polite"
        @if (! session('menu_added')) hidden @endif
    >
        <svg class="customer-toast-icon customer-toast-success-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="9"></circle>
            <path d="m8 12 2.5 2.5L16 9"></path>
        </svg>
        <svg class="customer-toast-icon customer-toast-warning-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="9"></circle>
            <path d="M12 8v4m0 4h.01"></path>
        </svg>
        <p data-toast-message>{{ session('menu_added', '') }}</p>
    </div>

    <div class="customer-menu-overview-panel">
        <section class="customer-restaurant-brand-panel" aria-label="Informasi restoran">
            <div class="customer-menu-brand">
                <div class="customer-logo" aria-hidden="true">🍽</div>
                <p class="customer-brand">myResto</p>
            </div>
            <p class="customer-restaurant-description">Pilih menu, pesan dari meja.</p>
        </section>

        <section class="customer-menu-top-panel" aria-label="Informasi meja dan pesanan">
            <header class="customer-menu-header">
                <div class="customer-table-info">
                    <span class="customer-table-info-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 9h18M5 9v10m14-10v10M8 9l1-4h6l1 4"></path>
                        </svg>
                    </span>
                    <div class="customer-table-info-copy">
                        <h1>Meja {{ $meja->nomor_meja }}</h1>
                    </div>
                </div>
                <div class="customer-menu-header-actions">
                    @if ($sesi !== null && $sesi->status_sesi === 'aktif')
                        <a
                            class="customer-header-icon-button customer-status-button"
                            href="{{ route('meja.status', ['kode_qr' => $kodeQr]) }}"
                            aria-label="Lihat status pesanan, {{ $jumlahPesananSesi }} pesanan"
                            title="Status pesanan"
                        >
                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="8" y="2" width="8" height="4" rx="1"></rect>
                                <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path>
                                <path d="M8 11h.01M12 11h4m-8 4h.01M12 15h4"></path>
                            </svg>
                            <span class="customer-header-count" data-order-count aria-hidden="true">{{ $jumlahPesananSesi }}</span>
                        </a>
                    @endif
                    <a
                        class="customer-header-icon-button customer-cart-link"
                        href="{{ route('meja.keranjang.index', ['kode_qr' => $kodeQr]) }}"
                        aria-label="Buka keranjang, {{ $rincianKeranjang['jumlah_item'] }} item"
                    >
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 4h2l2.2 10.1a2 2 0 0 0 2 1.6h8.6a2 2 0 0 0 1.9-1.4L22 8H6"></path>
                            <circle cx="10" cy="19" r="1.2"></circle>
                            <circle cx="18" cy="19" r="1.2"></circle>
                        </svg>
                        <span class="customer-header-count" data-cart-count aria-hidden="true">{{ $rincianKeranjang['jumlah_item'] }}</span>
                    </a>
                </div>
            </header>

            @if ($sesiDitutup)
                <p class="customer-message customer-message--info" role="status">Sesi meja telah ditutup. Pindai ulang QR Code untuk memulai pesanan baru.</p>
            @endif
        </section>
    </div>

    @if ($categories->isNotEmpty())
        <section class="customer-category-navigation-panel" aria-labelledby="customer-category-navigation-title">
            <div class="customer-menu-search-box">
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="11" cy="11" r="7"></circle>
                    <path d="m20 20-4-4"></path>
                </svg>
                <input
                    class="customer-menu-search"
                    type="search"
                    placeholder="Cari menu atau kategori..."
                    aria-label="Cari menu atau kategori"
                    autocomplete="off"
                    data-menu-search
                >
            </div>
            <h2 class="customer-menu-section-title" id="customer-category-navigation-title">Kategori Menu</h2>
            <nav class="category-navigation" aria-label="Kategori menu">
                @foreach ($categories as $category)
                    @php
                        $categoryName = strtolower($category->nama_kategori);
                        $categoryIcon = str_contains($categoryName, 'minum') || str_contains($categoryName, 'drink')
                            ? 'drink'
                            : (str_contains($categoryName, 'snack')
                                || str_contains($categoryName, 'camilan')
                                || str_contains($categoryName, 'cemilan')
                                ? 'snack'
                                : 'meal');
                    @endphp
                    <a
                        class="category-chip"
                        href="#kategori-{{ $category->id_kategori }}"
                    >
                        <span class="category-chip-icon" aria-hidden="true">
                            @if ($categoryIcon === 'drink')
                                <svg viewBox="0 0 40 40" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 12h16l-2 22H14l-2-22Z"></path>
                                    <path d="M17 7v5m4-9 5 9m-9 8h7"></path>
                                </svg>
                            @elseif ($categoryIcon === 'snack')
                                <svg viewBox="0 0 40 40" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M7 16a13 13 0 0 1 26 0H7Z"></path>
                                    <path d="M6 18h28v4H6zm2 7h24l-2 8H10l-2-8Z"></path>
                                    <path d="M13 21h.01m7 0h.01m7 0h.01m-12 8h.01m7 0h.01"></path>
                                </svg>
                            @else
                                <svg viewBox="0 0 40 40" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M8 23h24a12 12 0 0 1-24 0Zm-2 0h28"></path>
                                    <path d="M12 5v10m4-10v10m-6-10v6m4 4v5m16-20v17"></path>
                                </svg>
                            @endif
                        </span>
                        <span class="category-chip-label">{{ $category->nama_kategori }}</span>
                    </a>
                @endforeach
            </nav>
        </section>
    @endif

    <p class="customer-empty customer-menu-search-empty" data-menu-search-empty role="status" aria-live="polite" hidden>
        Menu tidak ditemukan. Coba kata kunci lain.
    </p>

    <div class="customer-menu-groups">
        @forelse ($categories as $category)
            <section class="customer-category customer-category-panel" id="kategori-{{ $category->id_kategori }}">
                <h2>{{ $category->nama_kategori }}</h2>
                <div class="customer-menu-list">
                    @foreach ($category->menus as $menu)
                        @php
                            $menuAktif = (int) $menu->status_aktif === 1;
                            $menuTersedia = (int) $menu->status_tersedia === 1;
                            $menuDapatDipesan = $menuAktif && $menuTersedia && ! $sesiDitutup;
                            $pesanMenuTidakDapatDipesan = ! $menuAktif
                                ? $menu->nama_menu.' sedang dinonaktifkan.'
                                : (! $menuTersedia
                                    ? $menu->nama_menu.' sedang habis.'
                                    : 'Sesi meja telah ditutup. Pindai ulang QR Code untuk memesan kembali.');
                        @endphp
                        <article class="customer-menu-card {{ ! $menuAktif || ! $menuTersedia ? 'is-unavailable' : '' }}" id="menu-{{ $menu->id_menu }}">
                            <div class="menu-image-placeholder" aria-hidden="true">🍲</div>
                            <div class="customer-menu-info">
                                <h3>{{ $menu->nama_menu }}</h3>
                            </div>
                            <div class="customer-menu-action-row">
                                <p class="customer-price">{{ \App\Support\Format::rupiah($menu->harga) }}</p>
                                @if ($menuDapatDipesan)
                                    <form class="menu-add-form" method="POST" action="{{ route('meja.keranjang.store', ['kode_qr' => $kodeQr]) }}" data-menu-add-form>
                                        @csrf
                                        <input type="hidden" name="id_menu" value="{{ $menu->id_menu }}">
                                        <button
                                            class="customer-button customer-menu-add-button"
                                            type="submit"
                                            aria-label="Tambah {{ $menu->nama_menu }} ke keranjang"
                                            title="Tambah ke keranjang"
                                        >
                                            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
                                                <path d="M12 5v14M5 12h14"></path>
                                            </svg>
                                        </button>
                                    </form>
                                @else
                                    <button
                                        class="customer-button customer-menu-add-button is-unavailable"
                                        type="button"
                                        data-unavailable-message="{{ $pesanMenuTidakDapatDipesan }}"
                                        aria-label="{{ $pesanMenuTidakDapatDipesan }}"
                                        title="{{ $pesanMenuTidakDapatDipesan }}"
                                    >
                                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
                                            <path d="M12 5v14M5 12h14"></path>
                                        </svg>
                                    </button>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @empty
            <p class="customer-empty">Belum tersedia menu pada kategori ini.</p>
        @endforelse
    </div>

@endsection

@section('scripts')
    <script src="{{ asset('js/toast-notification.js').'?v='.filemtime(public_path('js/toast-notification.js')) }}" defer></script>
    <script src="{{ asset('js/menu-reveal.js').'?v='.filemtime(public_path('js/menu-reveal.js')) }}" defer></script>
    <script src="{{ asset('js/menu-search.js').'?v='.filemtime(public_path('js/menu-search.js')) }}" defer></script>
@endsection
