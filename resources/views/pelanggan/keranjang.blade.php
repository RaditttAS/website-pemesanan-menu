@extends('layouts.pelanggan')

@section('title', '[NAMA RESTORAN] - Keranjang')

@section('navigation')
    <nav class="customer-navigation" aria-label="Navigasi pelanggan">
        @if (session('konteks.'.$kodeQr.'.sesi_ref'))
            <a class="customer-nav-link" href="{{ route('meja.status', ['kode_qr' => $kodeQr]) }}">Status Pesanan</a>
        @endif
    </nav>
@endsection

@section('content')
    <section class="customer-intro">
        <p class="customer-eyebrow">Meja {{ $meja->nomor_meja }}</p>
        <h1>Keranjang Anda</h1>
    </section>

    @if ($rincian['items'] === [])
        <p class="customer-empty">Keranjang Anda masih kosong.</p>
    @else
        <div class="customer-cart-list">
            @foreach ($rincian['items'] as $item)
                <article class="customer-cart-card">
                    <div class="customer-cart-heading">
                        <div>
                            <h2>{{ $item['nama_menu'] }}</h2>
                            @if (! $item['tersedia'])
                                <p class="availability-label">Menu tidak tersedia</p>
                            @endif
                        </div>
                        <form method="POST" action="{{ route('meja.keranjang.destroy', ['kode_qr' => $kodeQr, 'id_menu' => $item['id_menu']]) }}">
                            @csrf
                            @method('DELETE')
                            <button class="customer-text-button" type="submit">Hapus</button>
                        </form>
                    </div>
                    <p class="customer-price">{{ \App\Support\Format::rupiahDariSen($item['harga_sen']) }}</p>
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
                            <input type="hidden" name="jumlah" value="{{ $item['jumlah'] + 1 }}">
                            <button class="quantity-button" type="submit" aria-label="Tambah {{ $item['nama_menu'] }}" @disabled($item['jumlah'] >= 99 || ! $item['tersedia'])>+</button>
                        </form>
                    </div>
                    <p class="customer-subtotal">Subtotal: {{ \App\Support\Format::rupiahDariSen($item['subtotal_sen']) }}</p>
                </article>
            @endforeach
        </div>
        <section class="customer-total">
            <span>Total pesanan</span>
            <strong>{{ \App\Support\Format::rupiahDariSen($rincian['total_sen']) }}</strong>
        </section>
    @endif

    <div class="customer-actions">
        <a class="customer-secondary-button" href="{{ route('meja.menu.lihat', ['kode_qr' => $kodeQr]) }}">Tambah Menu Lain</a>
        <form method="POST" action="{{ route('meja.pesanan.store', ['kode_qr' => $kodeQr]) }}">
            @csrf
            <button class="customer-button" type="submit" @disabled($rincian['items'] === [])>Kirim Pesanan</button>
        </form>
    </div>
@endsection
