@extends('layouts.pelanggan')

@section('body-class', 'customer-menu-page customer-cart-page'.($rincian['items'] === [] ? '' : ' customer-cart-has-items'))
@section('title', 'myResto - Keranjang')

@section('content')
    <div class="customer-menu-overview-panel customer-cart-overview-panel">
        <section class="customer-menu-top-panel customer-cart-top-panel" aria-label="Informasi keranjang dan meja">
            <header class="customer-menu-header customer-cart-header">
                <a
                    class="customer-header-icon-button"
                    href="{{ route('meja.menu.lihat', ['kode_qr' => $kodeQr]) }}"
                    aria-label="Kembali ke menu"
                    title="Kembali ke menu"
                >
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M19 12H5m7 7-7-7 7-7"></path>
                    </svg>
                </a>
                <div class="customer-cart-title">
                    <h1>Keranjang</h1>
                </div>
            </header>

            @if ($sesiDitutup)
                <p class="customer-message customer-message--info" role="status">Sesi meja telah ditutup. Keranjang dikosongkan; pindai ulang QR Code untuk memesan kembali.</p>
            @endif
        </section>

        @unless ($rincian['items'] === [])
            <section class="customer-category-navigation-panel" aria-labelledby="customer-cart-category-navigation-title">
                <h2 class="customer-menu-section-title" id="customer-cart-category-navigation-title">Pesanan per Kategori</h2>
                <nav class="category-navigation" aria-label="Kategori pesanan">
                    @foreach ($kelompokKategori as $idKategori => $items)
                        <a class="category-chip" href="#keranjang-kategori-{{ $idKategori }}">
                            <span class="category-chip-icon customer-cart-category-count" aria-hidden="true">{{ $items->sum('jumlah') }}</span>
                            <span class="category-chip-label">{{ $items->first()['nama_kategori'] }}</span>
                        </a>
                    @endforeach
                </nav>
            </section>
        @endunless
    </div>

    @if ($rincian['items'] === [])
        <section class="customer-cart-empty-state" aria-labelledby="customer-cart-empty-title">
            <div class="customer-cart-empty-content">
                <svg class="customer-cart-empty-icon" aria-hidden="true" viewBox="0 0 160 120" fill="none" stroke-linecap="round" stroke-linejoin="round">
                    <path class="customer-cart-empty-frame" d="M20 17h15l14 58a10 10 0 0 0 10 8h52"></path>
                    <path class="customer-cart-empty-basket" d="M42 31h96l-9 38a8 8 0 0 1-8 6H51"></path>
                    <path class="customer-cart-empty-basket-detail" d="m61 41 5 25m16-25 4 25m16-25 2 25m16-25-1 25"></path>
                    <g class="customer-cart-empty-wheel-group">
                        <circle class="customer-cart-empty-wheel" cx="70" cy="96" r="9"></circle>
                        <path class="customer-cart-empty-wheel-spokes" d="M70 91v10m-5-5h10"></path>
                    </g>
                    <g class="customer-cart-empty-wheel-group">
                        <circle class="customer-cart-empty-wheel" cx="118" cy="96" r="9"></circle>
                        <path class="customer-cart-empty-wheel-spokes" d="M118 91v10m-5-5h10"></path>
                    </g>
                    <path class="customer-cart-empty-ground" d="M34 111h103"></path>
                </svg>
                <h2 id="customer-cart-empty-title">Keranjang Anda masih kosong</h2>
                <p>Yuk, pilih menu favoritmu untuk mulai memesan.</p>
            </div>
        </section>
    @else
        <div class="customer-menu-groups customer-cart-groups">
            @foreach ($kelompokKategori as $idKategori => $items)
                <section class="customer-category customer-cart-category-panel" id="keranjang-kategori-{{ $idKategori }}">
                    <h2>{{ $items->first()['nama_kategori'] }}</h2>
                    <div class="customer-cart-list">
                        @foreach ($items as $item)
                            <article class="customer-cart-card">
                                <div class="menu-image-placeholder customer-cart-image-placeholder" aria-hidden="true">🍲</div>
                                <div class="customer-cart-content">
                                    <div class="customer-cart-heading">
                                        <div class="customer-cart-item-info">
                                            <h3>{{ $item['nama_menu'] }}</h3>
                                            @if (! $item['tersedia'])
                                                <p class="availability-label">Menu tidak tersedia. Hapus item ini untuk melanjutkan.</p>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="customer-cart-summary">
                                        <strong class="customer-subtotal">{{ \App\Support\Format::rupiahDariSen($item['subtotal_sen']) }}</strong>
                                        <div class="customer-cart-controls">
                                            @if ($item['jumlah'] === 1)
                                                <form method="POST" action="{{ route('meja.keranjang.destroy', ['kode_qr' => $kodeQr, 'id_menu' => $item['id_menu']]) }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button class="quantity-button" type="submit" aria-label="Kurangi atau hapus {{ $item['nama_menu'] }}">&minus;</button>
                                                </form>
                                            @else
                                                <form method="POST" action="{{ route('meja.keranjang.update', ['kode_qr' => $kodeQr, 'id_menu' => $item['id_menu']]) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="jumlah" value="{{ $item['jumlah'] - 1 }}">
                                                    <button class="quantity-button" type="submit" aria-label="Kurangi {{ $item['nama_menu'] }}">&minus;</button>
                                                </form>
                                            @endif
                                            <span class="quantity-value">{{ $item['jumlah'] }}</span>
                                            <form method="POST" action="{{ route('meja.keranjang.update', ['kode_qr' => $kodeQr, 'id_menu' => $item['id_menu']]) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="jumlah" value="{{ min(99, $item['jumlah'] + 1) }}">
                                                <button class="quantity-button" type="submit" aria-label="Tambah {{ $item['nama_menu'] }}" @disabled($item['jumlah'] >= 99 || ! $item['tersedia'])>+</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>

    @endif

    <footer class="customer-sticky-actions customer-actions{{ $rincian['items'] === [] ? ' customer-cart-empty-actions' : '' }}">
        @if ($rincian['items'] === [])
            <a class="customer-button customer-cart-empty-cta" href="{{ route('meja.menu.lihat', ['kode_qr' => $kodeQr]) }}">
                <span>Pesan Sekarang</span>
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M5 12h14"></path>
                    <path d="m12 5 7 7-7 7"></path>
                </svg>
            </a>
        @else
            <section class="customer-total customer-cart-total" aria-label="Harga Total">
                <span>Harga Total :</span>
                <strong>{{ \App\Support\Format::rupiahDariSen($rincian['total_sen']) }}</strong>
            </section>
            <form method="POST" action="{{ route('meja.pesanan.store', ['kode_qr' => $kodeQr]) }}">
                @csrf
                <button class="customer-button" type="submit" @disabled($sesiDitutup || collect($rincian['items'])->contains(fn ($item) => ! $item['tersedia']))>Kirim Pesanan</button>
            </form>
            <a class="customer-secondary-button" href="{{ route('meja.menu.lihat', ['kode_qr' => $kodeQr]) }}">Lanjut Memilih Menu</a>
        @endif
    </footer>
@endsection

@section('scripts')
    <script src="{{ asset('js/menu-reveal.js').'?v='.filemtime(public_path('js/menu-reveal.js')) }}" defer></script>
@endsection
