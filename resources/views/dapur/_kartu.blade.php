@php($status = (string) $pesanan->status_pesanan)
<article class="staff-card kitchen-card" data-order-id="{{ $pesanan->id_pesanan }}">
    <div class="table-number-tile">
        <span>MEJA</span>
        <strong>{{ $pesanan->sesiMeja?->meja?->nomor_meja ?? '—' }}</strong>
    </div>
    <div class="kitchen-card-main">
        <div class="kitchen-card-heading">
            <span class="order-status order-status--{{ $status }}">{{ $statusLabel[$status] ?? $status }}</span>
            <time class="staff-muted">{{ \Illuminate\Support\Carbon::parse($pesanan->waktu_pesan)->format('H.i') }}</time>
        </div>
        <ul class="kitchen-items">
            @foreach ($pesanan->detailPesanan as $detail)
                <li><strong>{{ $detail->jumlah }}×</strong><span>{{ $detail->menu?->nama_menu ?? 'Menu tidak tersedia' }}</span></li>
            @endforeach
        </ul>
    </div>
    <a class="staff-secondary-button kitchen-detail-link" href="{{ route('dapur.pesanan.show', ['id_pesanan' => $pesanan->id_pesanan]) }}">Lihat Detail</a>
</article>
