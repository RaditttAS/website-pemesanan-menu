@extends('layouts.pelanggan')

@section('title', '[NAMA RESTORAN] - Pesanan Dikirim')

@section('content')
    <header class="customer-page-header">
        <h1>Pesanan Berhasil Dikirim</h1>
    </header>

    <section class="customer-welcome-card">
        <span class="customer-eyebrow">Meja {{ $meja->nomor_meja }}</span>
        <h2>Pesanan #{{ $pesanan->id_pesanan }} diteruskan ke dapur</h2>
        <p>Pesanan Anda sudah tercatat. Pantau statusnya melalui halaman status pesanan.</p>
        <ul class="customer-order-items">
            @foreach ($pesanan->detailPesanan as $detail)
                <li>
                    <span>{{ $detail->jumlah }}× {{ $detail->menu?->nama_menu ?? 'Menu tidak tersedia' }}</span>
                    <span>{{ \App\Support\Format::rupiahDariSen(\App\Support\Format::desimalKeSen($detail->harga_satuan) * $detail->jumlah) }}</span>
                </li>
            @endforeach
            <li class="order-total">
                <strong>Total</strong>
                <strong>{{ \App\Support\Format::rupiah($pesanan->total_pesanan) }}</strong>
            </li>
        </ul>
    </section>

    <footer class="customer-sticky-actions">
        <a class="customer-button" href="{{ route('meja.status', ['kode_qr' => $kodeQr]) }}">Lihat Status Pesanan</a>
    </footer>
@endsection
