@extends('layouts.pelanggan')

@section('body-class', 'customer-status-page customer-cart-page'.($pesanan->isEmpty() ? '' : ' customer-cart-has-items'))
@section('title', 'myResto - Status Pesanan')

@section('content')
    <div class="customer-menu-overview-panel customer-cart-overview-panel">
        <section class="customer-menu-top-panel customer-cart-top-panel" aria-label="Informasi status pesanan">
            <header
                class="customer-menu-header customer-cart-header"
                data-polling-status
                data-url="{{ route('meja.status.data', ['kode_qr' => $kodeQr]) }}"
                data-interval="5000"
            >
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
                    <h1>Status Pesanan</h1>
                </div>
            </header>
        </section>
    </div>

    <p class="customer-message customer-message--error" data-network-error role="status" hidden></p>
    @if ($sesi !== null && $sesi->status_sesi === 'ditutup')
        <p class="customer-message customer-message--info" data-session-closed role="status">{{ $sesiDitutup }}</p>
    @else
        <p class="customer-message customer-message--info" data-session-closed role="status" hidden>{{ $sesiDitutup }}</p>
    @endif

    <section
        class="customer-cart-empty-state"
        data-empty-orders
        aria-labelledby="customer-status-empty-title"
        @if ($pesanan->isNotEmpty()) hidden @endif
    >
        <div class="customer-cart-empty-content">
            <svg class="customer-cart-empty-icon customer-status-empty-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <rect x="8" y="2" width="8" height="4" rx="1"></rect>
                <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path>
                <path d="M8 11h.01M12 11h4m-8 4h.01M12 15h4"></path>
            </svg>
            <h2 id="customer-status-empty-title">Belum Ada Pesanan</h2>
            <p class="customer-status-message">
                <span>{{ $pesananKosong }}</span>
            </p>
        </div>
    </section>

    <section data-status-content @if ($pesanan->isEmpty()) hidden @endif>
        <section class="customer-total customer-status-total">
            <span>Total pesanan berlaku</span>
            <strong data-valid-total>{{ \App\Support\Format::rupiahDariSen($totalValidSen) }}</strong>
        </section>

        <section class="customer-order-list" data-orders aria-live="polite">
            @foreach ($pesanan as $item)
                @include('pelanggan._kartu_pesanan', ['pesanan' => $item, 'statusLabel' => $statusLabel])
            @endforeach
        </section>
    </section>

    <dialog
        class="customer-order-dialog customer-order-menu-dialog"
        id="customer-order-menu-dialog"
        data-order-menu-dialog
        aria-modal="true"
        aria-labelledby="customer-order-menu-dialog-title"
    >
        <section class="customer-order-modal-panel">
            <header class="customer-order-dialog-header">
                <div class="customer-order-dialog-heading">
                    <span class="customer-order-dialog-info" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M5 4h14v16H5z"></path>
                            <path d="M8 8h8M8 12h8M8 16h5"></path>
                        </svg>
                    </span>
                    <div class="customer-order-dialog-copy">
                        <h2 id="customer-order-menu-dialog-title" data-order-menu-dialog-title tabindex="-1">Menu Pesanan</h2>
                    </div>
                </div>
            </header>
            <div class="customer-order-menu-content" data-order-menu-content></div>
            <footer class="customer-order-menu-footer">
                <div class="customer-order-total" data-order-menu-total></div>
                <button class="customer-button customer-order-dialog-acknowledge" type="button" data-order-menu-close>Kembali</button>
            </footer>
        </section>
    </dialog>

    <footer
        class="customer-sticky-actions customer-actions customer-cart-empty-actions"
        data-empty-actions
        @if ($pesanan->isNotEmpty()) hidden @endif
    >
        <a class="customer-button customer-cart-empty-cta" href="{{ route('meja.menu.lihat', ['kode_qr' => $kodeQr]) }}">
            <span>Pesan Sekarang</span>
            <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M5 12h14"></path>
                <path d="m12 5 7 7-7 7"></path>
            </svg>
        </a>
    </footer>

    <footer
        class="customer-sticky-actions customer-order-again-wrap"
        data-order-actions
        @if ($pesanan->isEmpty()) hidden @endif
    >
        @if ($sesi !== null && $sesi->status_sesi === 'ditutup')
            <button class="customer-button customer-order-again" data-order-again type="button" disabled aria-disabled="true">Tambah Pesanan</button>
            <p>Pindai ulang QR Code untuk memulai sesi baru.</p>
        @else
            <a class="customer-button customer-order-again" data-order-again href="{{ route('meja.menu.lihat', ['kode_qr' => $kodeQr]) }}">Tambah Pesanan</a>
            <p class="customer-order-session-note">
                <svg class="customer-order-session-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="9"></circle>
                    <path d="M12 11v5"></path>
                    <path d="M12 7h.01"></path>
                </svg>
                <span>Tersedia selama sesi meja masih aktif</span>
            </p>
        @endif
    </footer>
@endsection

@section('scripts')
    <script src="{{ asset('js/menu-reveal.js').'?v='.filemtime(public_path('js/menu-reveal.js')) }}" defer></script>
    <script src="{{ asset('js/polling-status.js') }}" defer></script>
@endsection
