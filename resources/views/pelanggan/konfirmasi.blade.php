@extends('layouts.pelanggan')

@section('body-class', 'customer-confirmation-page')
@section('title', 'myResto - Rincian Pesanan')

@section('content')
    @include('partials.customer-toast', [
        'message' => session('order_sent', ''),
        'type' => 'success',
        'duration' => 4500,
    ])

    <div class="customer-menu-overview-panel customer-cart-overview-panel customer-confirmation-overview-panel">
        <section class="customer-menu-top-panel customer-cart-top-panel" aria-label="Judul rincian pesanan">
            <header class="customer-menu-header customer-cart-header customer-confirmation-header">
                <div class="customer-cart-title">
                    <h1>Rincian Pesanan:</h1>
                </div>
            </header>
        </section>

        <section class="customer-category-navigation-panel" aria-labelledby="customer-confirmation-category-navigation-title">
            <h2 class="customer-menu-section-title" id="customer-confirmation-category-navigation-title">Pesanan per Kategori</h2>
            <nav class="category-navigation" aria-label="Kategori pesanan">
                @foreach ($kelompokKategori as $idKategori => $details)
                    <a class="category-chip" href="#pesanan-kategori-{{ $idKategori }}">
                        <span class="category-chip-icon customer-cart-category-count" aria-hidden="true">{{ $details->sum('jumlah') }}</span>
                        <span class="category-chip-label">{{ $details->first()->menu?->kategori?->nama_kategori ?? 'Kategori lainnya' }}</span>
                    </a>
                @endforeach
            </nav>
        </section>
    </div>

    <div class="customer-confirmation-order-panel">
        <div class="customer-menu-groups customer-cart-groups customer-confirmation-groups">
            @foreach ($kelompokKategori as $idKategori => $details)
                <section class="customer-category customer-cart-category-panel" id="pesanan-kategori-{{ $idKategori }}">
                    <h2>{{ $details->first()->menu?->kategori?->nama_kategori ?? 'Kategori lainnya' }}</h2>
                    <div class="customer-cart-list">
                        @foreach ($details as $detail)
                            <article class="customer-cart-card customer-confirmation-item">
                                <div class="menu-image-placeholder customer-cart-image-placeholder" aria-hidden="true">🍲</div>
                                <div class="customer-cart-content">
                                    <div class="customer-cart-heading">
                                        <div class="customer-cart-item-info">
                                            <h3>{{ $detail->menu?->nama_menu ?? 'Menu tidak tersedia' }}</h3>
                                        </div>
                                    </div>
                                    <div class="customer-cart-summary">
                                        <strong class="customer-subtotal">{{ \App\Support\Format::rupiahDariSen(\App\Support\Format::desimalKeSen($detail->harga_satuan) * $detail->jumlah) }}</strong>
                                        <span class="customer-confirmation-quantity" aria-label="Jumlah item dipesan: {{ $detail->jumlah }}">x{{ $detail->jumlah }}</span>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>
    </div>

    <footer class="customer-confirmation-actions customer-actions" aria-label="Total dan aksi pesanan">
        <section class="customer-confirmation-total" aria-label="Total harga pesanan">
            <strong>Total Harga:</strong>
            <strong>{{ \App\Support\Format::rupiah($pesanan->total_pesanan) }}</strong>
        </section>
        <div class="customer-confirmation-total-divider" aria-hidden="true"></div>
        <a class="customer-button customer-confirmation-action" href="{{ route('meja.status', ['kode_qr' => $kodeQr]) }}">Lihat Status Pesanan</a>
    </footer>
@endsection

@section('scripts')
    <script src="{{ asset('js/toast-notification.js').'?v='.filemtime(public_path('js/toast-notification.js')) }}" defer></script>
    <script src="{{ asset('js/menu-reveal.js').'?v='.filemtime(public_path('js/menu-reveal.js')) }}" defer></script>
@endsection
