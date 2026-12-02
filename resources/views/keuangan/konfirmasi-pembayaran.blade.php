@extends('layouts.staf')

@section('title', 'Konfirmasi Pembayaran')
@section('heading', 'Konfirmasi Pembayaran')
@section('subtitle', 'Admin Keuangan · Meja '.$sesi->meja?->nomor_meja)
@section('back', route('keuangan.tagihan.show', ['id_sesi' => $sesi->id_sesi]))

@section('content')
    <section class="staff-card">
        <div class="report-row">
            <h2>Pembayaran berhasil dicatat</h2>
            <span class="session-status {{ $pembayaranLunas ? '' : 'session-status--closed' }}">{{ $pembayaranLunas ? 'Lunas' : 'Belum lunas' }}</span>
        </div>
        <div class="report-row"><span>Metode pembayaran</span><strong>{{ $pembayaran->metode_pembayaran }}</strong></div>
        <div class="report-row"><span>Total tagihan</span><strong>{{ \App\Support\Format::rupiahDariSen($ringkasan['total_sen']) }}</strong></div>
        <div class="report-row"><span>Jumlah diterima</span><strong>{{ \App\Support\Format::rupiah($pembayaran->jumlah_diterima) }}</strong></div>
        @if ($pembayaran->metode_pembayaran === 'Tunai')
            <div class="report-row"><span>Kembalian</span><strong>{{ \App\Support\Format::rupiahDariSen($kembalianSen) }}</strong></div>
        @endif
    </section>

    <section class="staff-card">
        <div class="report-row"><span>Meja</span><strong>Meja {{ $sesi->meja?->nomor_meja }}</strong></div>
        <div class="report-row"><span>Status sesi</span><strong class="session-status {{ $sesi->status_sesi === 'ditutup' ? 'session-status--closed' : '' }}">{{ $sesi->status_sesi === 'aktif' ? 'Aktif' : 'Ditutup' }}</strong></div>
    </section>

    <section class="staff-card">
        <h2>Syarat penutupan sesi</h2>
        <ul class="closure-checklist">
            <li class="{{ $semuaSelesai ? 'is-ready' : '' }}">Seluruh pesanan berlaku berstatus Selesai</li>
            <li class="{{ $pembayaranLunas ? 'is-ready' : '' }}">Pembayaran tercatat Lunas</li>
            <li class="is-ready">Seluruh pesanan berlaku sudah masuk tagihan</li>
        </ul>
        @if (! $semuaSelesai)
            <p class="staff-message staff-message--error">Masih ada pesanan berlaku yang Menunggu atau Diproses.</p>
        @elseif (! $pembayaranLunas)
            <p class="staff-message staff-message--error">Ada pesanan baru setelah pembayaran dicatat. Perbarui pembayaran sebelum menutup sesi.</p>
        @endif
    </section>

    @if ($sesi->status_sesi === 'aktif')
        <div class="staff-sticky-actions">
            <form method="POST" action="{{ route('keuangan.tagihan.tutup', ['id_sesi' => $sesi->id_sesi]) }}" onsubmit="return confirm('Tutup sesi meja ini? Pelanggan tidak dapat memesan lagi setelah sesi ditutup.')">
                @csrf
                @method('PATCH')
                <button class="staff-primary-button" type="submit" @disabled(! $semuaSelesai || ! $pembayaranLunas)>Tutup Sesi Meja</button>
            </form>
        </div>
    @endif
@endsection
