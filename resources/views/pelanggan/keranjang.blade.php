@extends('layouts.pelanggan')

@section('title', '[NAMA RESTORAN] - Keranjang')

@section('content')
    <header class="customer-page-header">
        <a class="back-link" href="{{ route('meja.menu.lihat', ['kode_qr' => $kodeQr]) }}" aria-label="Kembali ke menu">‹</a>
        <div>
            <h1>Keranjang</h1>
            <p>Meja {{ $meja->nomor_meja }}</p>
        </div>
    </header>

    @if ($sesiDitutup)
        <p class="customer-message customer-message--info" role="status">Sesi meja telah ditutup. Keranjang dikosongkan; pindai ulang QR Code untuk memesan kembali.</p>
    @endif

    @if ($rincian['items'] === [])
        <p class="customer-empty customer-cart-empty">Keranjang Anda masih kosong.</p>
    @else
        <div class="customer-cart-list">
            @foreach ($rincian['items'] as $item)
                <article class="customer-cart-card">
                    <div class="customer-cart-heading">
                        <div>
                            <h2>{{ $item['nama_menu'] }}</h2>
                            @if (! $item['tersedia'])
                                <p class="availability-label">Menu tidak tersedia — hapus untuk melanjutkan.</p>
                            @endif
                        </div>
                        <span class="customer-unit-price">{{ \App\Support\Format::rupiahDariSen($item['harga_sen']) }}</span>
                    </div>
                    <div class="customer-cart-controls">
                        @if ($item['jumlah'] === 1)
                            <form method="POST" action="{{ route('meja.keranjang.destroy', ['kode_qr' => $kodeQr, 'id_menu' => $item['id_menu']]) }}">
                                @csrf
                                @method('DELETE')
                                <button class="quantity-button" type="submit" aria-label="Kurangi atau hapus {{ $item['nama_menu'] }}">−</button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('meja.keranjang.update', ['kode_qr' => $kodeQr, 'id_menu' => $item['id_menu']]) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="jumlah" value="{{ $item['jumlah'] - 1 }}">
                                <button class="quantity-button" type="submit" aria-label="Kurangi {{ $item['nama_menu'] }}">−</button>
                            </form>
                        @endif
                        <span class="quantity-value">{{ $item['jumlah'] }}</span>
                        <form method="POST" action="{{ route('meja.keranjang.update', ['kode_qr' => $kodeQr, 'id_menu' => $item['id_menu']]) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="jumlah" value="{{ min(99, $item['jumlah'] + 1) }}">
                            <button class="quantity-button" type="submit" aria-label="Tambah {{ $item['nama_menu'] }}" @disabled($item['jumlah'] >= 99 || ! $item['tersedia'])>+</button>
                        </form>
                        <strong class="customer-subtotal">{{ \App\Support\Format::rupiahDariSen($item['subtotal_sen']) }}</strong>
                    </div>
                </article>
            @endforeach
        </div>
        <section class="customer-total">
            <span>Total pesanan <small>(dihitung otomatis oleh sistem, tidak dapat diubah)</small></span>
            <strong>{{ \App\Support\Format::rupiahDariSen($rincian['total_sen']) }}</strong>
        </section>
    @endif

    <footer class="customer-sticky-actions customer-actions">
        <form method="POST" action="{{ route('meja.pesanan.store', ['kode_qr' => $kodeQr]) }}">
            @csrf
            <button class="customer-button" type="submit" @disabled($sesiDitutup || $rincian['items'] === [] || collect($rincian['items'])->contains(fn ($item) => ! $item['tersedia']))>Kirim Pesanan</button>
        </form>
        <a class="customer-secondary-button" href="{{ route('meja.menu.lihat', ['kode_qr' => $kodeQr]) }}">Lanjut Memilih Menu</a>
    </footer>
@endsection
