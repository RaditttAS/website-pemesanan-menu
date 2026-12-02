@extends('layouts.staf')

@section('title', 'Tagihan Meja '.$sesi->meja?->nomor_meja)
@section('heading', 'Tagihan Meja '.$sesi->meja?->nomor_meja)
@section('subtitle', $sesiAktif ? 'Admin Keuangan · Sesi aktif' : 'Admin Keuangan · Riwayat hanya lihat')
@section('back', route('keuangan.tagihan', ['status' => $sesiAktif ? 'aktif' : 'ditutup']))

@section('content')
    <section class="staff-card">
        <span class="session-status {{ $sesiAktif ? '' : 'session-status--closed' }}">{{ $sesiAktif ? 'Sesi aktif' : 'Sesi ditutup' }}</span>
        <p class="staff-muted">Dibuka {{ \App\Support\Format::tanggalWaktu($sesi->waktu_buka) }}</p>
        @if ($sesi->waktu_tutup)
            <p class="staff-muted">Ditutup {{ \App\Support\Format::tanggalWaktu($sesi->waktu_tutup) }}</p>
        @endif
        <h2>Total tagihan</h2>
        <strong class="bill-total">{{ \App\Support\Format::rupiahDariSen($ringkasan['total_sen']) }}</strong>
        <hr class="report-divider">
        <div class="report-row"><span>Pesanan dihitung</span><strong>{{ $ringkasan['jumlah_pesanan_berlaku'] }} pesanan</strong></div>
        <div class="report-row"><span>Tidak dihitung (Ditolak/Dibatalkan)</span><strong>{{ $ringkasan['pesanan_tidak_berlaku']->count() }} pesanan</strong></div>
    </section>

    <section class="staff-card">
        <h2>Rincian pesanan</h2>
        @forelse ($ringkasan['pesanan'] as $item)
            <div class="bill-order">
                <div class="report-row">
                    <strong>Pesanan #{{ $item->id_pesanan }}</strong>
                    <span class="order-status order-status--{{ $item->status_pesanan }}">{{ ucfirst($item->status_pesanan) }}</span>
                </div>
                @foreach ($item->detailPesanan as $detail)
                    <div class="report-row"><span>{{ $detail->jumlah }}× {{ $detail->menu?->nama_menu ?? 'Menu tidak tersedia' }}</span><span>{{ \App\Support\Format::rupiahDariSen(\App\Support\Format::desimalKeSen($detail->harga_satuan) * $detail->jumlah) }}</span></div>
                @endforeach
                @if (in_array($item->status_pesanan, ['menunggu', 'diproses', 'selesai'], true))
                    <div class="report-row"><strong>Subtotal pesanan</strong><strong>{{ \App\Support\Format::rupiah($item->total_pesanan) }}</strong></div>
                @endif
            </div>
        @empty
            <p class="staff-muted">Belum ada pesanan pada sesi ini.</p>
        @endforelse
    </section>

    @if ($pembayaran)
        <section class="staff-card">
            <h2>Pembayaran tercatat</h2>
            <div class="report-row"><span>Metode</span><strong>{{ $pembayaran->metode_pembayaran }}</strong></div>
            <div class="report-row"><span>Jumlah diterima</span><strong>{{ \App\Support\Format::rupiah($pembayaran->jumlah_diterima) }}</strong></div>
            <div class="report-row"><span>Status pembayaran</span><strong>{{ (int) $pembayaran->status_lunas === 1 ? 'Lunas' : 'Belum lunas' }}</strong></div>
            <p class="staff-muted">Dicatat {{ \App\Support\Format::tanggalWaktu($pembayaran->waktu_bayar) }}</p>
        </section>
    @endif

    @if ($sesiAktif)
        <section class="staff-card">
            <h2>Metode pembayaran</h2>
            <p class="staff-muted">Pembayaran dilakukan di luar sistem. Sistem hanya mencatat pembayaran. Tunai dapat menerima lebih dari tagihan; QRIS harus sama dengan total.</p>
            <form id="payment-form" class="staff-form" method="POST" action="{{ route('keuangan.pembayaran.store', ['id_sesi' => $sesi->id_sesi]) }}">
                @csrf
                <label>Metode pembayaran</label>
                <div class="payment-method-choice">
                    <label><input type="radio" name="metode_pembayaran" value="QRIS" @checked(old('metode_pembayaran', $pembayaran?->metode_pembayaran) === 'QRIS') required> QRIS</label>
                    <label><input type="radio" name="metode_pembayaran" value="Tunai" @checked(old('metode_pembayaran', $pembayaran?->metode_pembayaran) === 'Tunai') required> Tunai</label>
                </div>
                <label for="jumlah_diterima">Jumlah diterima</label>
                <div class="amount-input"><span>Rp</span><input id="jumlah_diterima" name="jumlah_diterima" type="number" min="0.01" step="0.01" max="9999999999.99" value="{{ old('jumlah_diterima', $pembayaran?->jumlah_diterima) }}" placeholder="Masukkan jumlah" required></div>
            </form>
        </section>
        <div class="staff-sticky-actions">
            <button class="staff-primary-button" type="submit" form="payment-form">{{ $pembayaran ? 'Perbarui Pembayaran' : 'Catat Pembayaran' }}</button>
        </div>
    @endif
@endsection
