@extends('layouts.staf')

@php($status = (string) $pesanan->status_pesanan)
@section('title', 'Detail Pesanan #'.$pesanan->id_pesanan)
@section('heading', 'Detail Pesanan')
@section('subtitle', 'Admin Dapur')
@section('back', route('dapur.pesanan'))

@section('content')
    <article class="staff-card">
        <div class="kitchen-card">
            <div class="table-number-tile">
                <span>MEJA</span>
                <strong>{{ $pesanan->sesiMeja?->meja?->nomor_meja ?? '—' }}</strong>
            </div>
            <div>
                <p class="staff-muted">Masuk {{ \Illuminate\Support\Carbon::parse($pesanan->waktu_pesan)->format('H.i') }}</p>
                <span class="order-status order-status--{{ $status }}">{{ $statusLabel[$status] ?? $status }}</span>
            </div>
        </div>

        @if (in_array($status, ['menunggu', 'diproses', 'selesai'], true))
            @php($posisi = ['menunggu' => 1, 'diproses' => 2, 'selesai' => 3][$status])
            <ol class="detail-steps" aria-label="Tahapan pesanan">
                @foreach (['Menunggu', 'Diproses', 'Selesai'] as $index => $label)
                    <li class="{{ $index + 1 < $posisi ? 'is-done' : '' }} {{ $index + 1 === $posisi ? 'is-current' : '' }}">
                        <span>{{ $index + 1 < $posisi ? '✓' : $index + 1 }}</span>
                        <strong>{{ $label }}</strong>
                    </li>
                @endforeach
            </ol>
        @endif

        <hr class="report-divider">
        <h2>Menu dipesan</h2>
        <ul class="kitchen-items">
            @foreach ($pesanan->detailPesanan as $detail)
                <li><strong>{{ $detail->jumlah }}×</strong><span>{{ $detail->menu?->nama_menu ?? 'Menu tidak tersedia' }}</span></li>
            @endforeach
        </ul>
        @if (in_array($status, ['ditolak', 'dibatalkan'], true))
            <p class="staff-message staff-message--error">Alasan: {{ $pesanan->alasan_pembatalan }}</p>
        @endif
    </article>

    @if (in_array($status, ['menunggu', 'diproses'], true))
        <div class="staff-sticky-actions">
            @if ($status === 'menunggu')
                <form method="POST" action="{{ route('dapur.pesanan.status', ['id_pesanan' => $pesanan->id_pesanan]) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status_pesanan" value="diproses">
                    <button class="staff-primary-button" type="submit">Proses Pesanan</button>
                </form>
                <a class="staff-danger-button" href="{{ route('dapur.pesanan.alasan.form', ['id_pesanan' => $pesanan->id_pesanan, 'aksi' => 'ditolak']) }}">Tolak Pesanan</a>
            @else
                <form method="POST" action="{{ route('dapur.pesanan.status', ['id_pesanan' => $pesanan->id_pesanan]) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status_pesanan" value="selesai">
                    <button class="staff-primary-button" type="submit">Tandai Selesai</button>
                </form>
                <a class="staff-danger-button" href="{{ route('dapur.pesanan.alasan.form', ['id_pesanan' => $pesanan->id_pesanan, 'aksi' => 'dibatalkan']) }}">Batalkan Pesanan</a>
            @endif
        </div>
    @endif
@endsection
