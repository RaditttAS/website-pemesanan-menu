@extends('layouts.staf')

@section('title', $judul)
@section('heading', $judul)
@section('subtitle', 'Admin Dapur · Pesanan #'.$pesanan->id_pesanan)
@section('back', route('dapur.pesanan.show', ['id_pesanan' => $pesanan->id_pesanan]))

@section('content')
    <section class="staff-card">
        <div class="session-card-heading">
            <h2>Meja {{ $pesanan->sesiMeja?->meja?->nomor_meja ?? '—' }}</h2>
            <span class="order-status order-status--{{ $pesanan->status_pesanan }}">{{ ucfirst($pesanan->status_pesanan) }}</span>
        </div>
        <p class="staff-muted">Pesanan #{{ $pesanan->id_pesanan }}</p>
        <ul class="kitchen-items">
            @foreach ($pesanan->detailPesanan as $detail)
                <li><strong>{{ $detail->jumlah }}×</strong><span>{{ $detail->menu?->nama_menu ?? 'Menu tidak tersedia' }}</span></li>
            @endforeach
        </ul>
    </section>

    <section class="staff-card">
        <h2>Catatan {{ $aksi === 'ditolak' ? 'penolakan' : 'pembatalan' }}</h2>
        <form class="staff-form" method="POST" action="{{ route('dapur.pesanan.alasan', ['id_pesanan' => $pesanan->id_pesanan]) }}" onsubmit="return confirm('{{ $judul }} ini?')">
            @csrf
            <input type="hidden" name="aksi" value="{{ $aksi }}">
            <label for="alasan">Alasan {{ $aksi === 'ditolak' ? 'penolakan' : 'pembatalan' }}</label>
            <textarea id="alasan" name="alasan" maxlength="255" required data-character-count>{{ old('alasan') }}</textarea>
            <small><span data-character-count-value>0</span>/255 karakter · Wajib diisi</small>
            <button class="staff-danger-button" type="submit">Konfirmasi {{ $aksi === 'ditolak' ? 'Tolak' : 'Batalkan' }}</button>
        </form>
    </section>
@endsection

@section('scripts')
    <script src="{{ asset('js/character-count.js') }}" defer></script>
@endsection
