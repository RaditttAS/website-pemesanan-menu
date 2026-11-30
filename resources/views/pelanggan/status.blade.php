@extends('layouts.pelanggan')

@section('title', '[NAMA RESTORAN] - Status Pesanan')

@section('navigation')
    <nav class="customer-navigation" aria-label="Navigasi pelanggan">
        <a class="customer-nav-link" href="{{ route('meja.menu.lihat', ['kode_qr' => $kodeQr]) }}">Menu</a>
        <a class="customer-nav-link" href="{{ route('meja.keranjang.index', ['kode_qr' => $kodeQr]) }}">Keranjang</a>
    </nav>
@endsection

@section('content')
    <section
        class="customer-intro"
        data-polling-status
        data-url="{{ route('meja.status.data', ['kode_qr' => $kodeQr]) }}"
        data-interval="5000"
    >
        <p class="customer-eyebrow">Meja {{ $meja->nomor_meja }}</p>
        <h1>Status Pesanan</h1>
    </section>

    <p class="customer-message customer-message--error" data-network-error role="status" hidden></p>

    @if ($sesi !== null && $sesi->status_sesi === 'ditutup')
        <p class="customer-message customer-message--info" data-session-closed role="status">{{ $sesiDitutup }}</p>
    @else
        <p class="customer-message customer-message--info" data-session-closed role="status" hidden>{{ $sesiDitutup }}</p>
    @endif

    <section class="customer-total" aria-live="polite">
        <span>Total pesanan aktif</span>
        <strong data-valid-total>{{ \App\Support\Format::rupiahDariSen($totalValidSen) }}</strong>
    </section>

    @if ($pesanan->isEmpty())
        <p class="customer-empty" data-empty-orders>{{ $pesananKosong }}</p>
    @else
        <p class="customer-empty" data-empty-orders hidden>{{ $pesananKosong }}</p>
    @endif

    <section class="customer-order-list" data-orders aria-live="polite">
        @foreach ($pesanan as $item)
            @include('pelanggan._kartu_pesanan', ['pesanan' => $item, 'statusLabel' => $statusLabel])
        @endforeach
    </section>

    @if ($sesi !== null && $sesi->status_sesi === 'aktif')
        <a class="customer-button customer-order-again" data-order-again href="{{ route('meja.menu.lihat', ['kode_qr' => $kodeQr]) }}">Pesan Lagi</a>
    @elseif ($sesi !== null && $sesi->status_sesi === 'ditutup')
        <button class="customer-button customer-order-again" data-order-again type="button" disabled aria-disabled="true">Pesan Lagi</button>
    @endif
@endsection

@section('scripts')
    <script src="{{ asset('js/polling-status.js') }}" defer></script>
@endsection
