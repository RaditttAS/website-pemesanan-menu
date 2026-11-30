@php
    $status = (string) $pesanan->status_pesanan;
    $label = $statusLabel[$status] ?? $status;
    $pesanStatus = in_array($status, ['ditolak', 'dibatalkan'], true)
        ? sprintf(
            'Pesanan #%d %s. Alasan: %s.',
            $pesanan->id_pesanan,
            $status,
            $pesanan->alasan_pembatalan
        )
        : null;
@endphp
<article class="customer-order-card" data-order-id="{{ $pesanan->id_pesanan }}">
    <div class="customer-order-heading">
        <h2>Pesanan #{{ $pesanan->id_pesanan }}</h2>
        <span class="order-status order-status--{{ $status }}">{{ $label }}</span>
    </div>
    <p class="customer-order-time">{{ \App\Support\Format::tanggalWaktu($pesanan->waktu_pesan) }}</p>
    <ul class="customer-order-items">
        @foreach ($pesanan->detailPesanan as $detail)
            <li>{{ $detail->menu?->nama_menu ?? 'Menu tidak tersedia' }} <span>× {{ $detail->jumlah }}</span></li>
        @endforeach
    </ul>
    @if ($pesanStatus !== null)
        <p class="customer-order-reason">{{ $pesanStatus }}</p>
    @endif
</article>
