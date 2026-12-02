@extends('layouts.pelanggan')

@section('title', '[NAMA RESTORAN] - Status Pesanan')

@section('content')
    <header
        class="customer-page-header customer-page-header--center"
        data-polling-status
        data-url="{{ route('meja.status.data', ['kode_qr' => $kodeQr]) }}"
        data-interval="5000"
    >
        <h1>Status Pesanan</h1>
    </header>

    <p class="customer-message customer-message--error" data-network-error role="status" hidden></p>
    @if ($sesi !== null && $sesi->status_sesi === 'ditutup')
        <p class="customer-message customer-message--info" data-session-closed role="status">{{ $sesiDitutup }}</p>
    @else
        <p class="customer-message customer-message--info" data-session-closed role="status" hidden>{{ $sesiDitutup }}</p>
    @endif

    <p class="customer-status-message">
        <span>Meja {{ $meja->nomor_meja }}</span>
        <span data-empty-orders @if ($pesanan->isNotEmpty()) hidden @endif>{{ $pesananKosong }}</span>
    </p>

    <section class="customer-total customer-status-total">
        <span>Total pesanan berlaku</span>
        <strong data-valid-total>{{ \App\Support\Format::rupiahDariSen($totalValidSen) }}</strong>
    </section>

    <section class="customer-order-list" data-orders aria-live="polite">
        @foreach ($pesanan as $item)
            @include('pelanggan._kartu_pesanan', ['pesanan' => $item, 'statusLabel' => $statusLabel])
        @endforeach
    </section>

    @if ($sesi !== null && $sesi->status_sesi === 'aktif')
        <footer class="customer-sticky-actions customer-order-again-wrap">
            <a class="customer-button customer-order-again" data-order-again href="{{ route('meja.menu.lihat', ['kode_qr' => $kodeQr]) }}">Tambah Pesanan</a>
            <p>Tersedia selama sesi meja masih aktif</p>
        </footer>
    @elseif ($sesi !== null && $sesi->status_sesi === 'ditutup')
        <footer class="customer-sticky-actions customer-order-again-wrap">
            <button class="customer-button customer-order-again" data-order-again type="button" disabled aria-disabled="true">Tambah Pesanan</button>
            <p>Pindai ulang QR Code untuk memulai sesi baru.</p>
        </footer>
    @endif
@endsection

@section('scripts')
    <script src="{{ asset('js/polling-status.js') }}" defer></script>
@endsection
