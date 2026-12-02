@php
    $status = (string) $pesanan->status_pesanan;
    $label = $statusLabel[$status] ?? $status;
    $statusDalamProses = in_array($status, ['menunggu', 'diproses', 'selesai'], true);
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
        @unless ($statusDalamProses)
            <span class="order-status order-status--{{ $status }}">{{ $label }}</span>
        @endunless
    </div>
    <p class="customer-order-time">Dikirim pukul {{ \Illuminate\Support\Carbon::parse($pesanan->waktu_pesan)->format('H.i') }}</p>
    @if ($statusDalamProses)
        <ol class="order-progress" aria-label="Progres pesanan">
            @foreach (['menunggu' => 'Menunggu', 'diproses' => 'Diproses', 'selesai' => 'Selesai'] as $langkah => $namaLangkah)
                @php
                    $progres = ['menunggu' => 1, 'diproses' => 2, 'selesai' => 3];
                    $posisi = $progres[$status];
                    $nomorLangkah = $progres[$langkah];
                    $isDone = $nomorLangkah < $posisi || $status === 'selesai';
                    $isCurrent = $nomorLangkah === $posisi && $status !== 'selesai';
                @endphp
                <li @class(['is-done' => $isDone, 'is-current' => $isCurrent])>
                    <span>{{ $isDone ? '✓' : $nomorLangkah }}</span>
                    <strong>{{ $namaLangkah }}</strong>
                </li>
            @endforeach
        </ol>
    @endif
    <ul class="customer-order-items">
        @foreach ($pesanan->detailPesanan as $detail)
            <li><span>{{ $detail->jumlah }}× {{ $detail->menu?->nama_menu ?? 'Menu tidak tersedia' }}</span><span>{{ \App\Support\Format::rupiahDariSen(\App\Support\Format::desimalKeSen($detail->harga_satuan) * $detail->jumlah) }}</span></li>
        @endforeach
        <li class="order-total"><strong>Total</strong><strong>{{ \App\Support\Format::rupiah($pesanan->total_pesanan) }}</strong></li>
    </ul>
    @if ($pesanStatus !== null)
        <p class="customer-order-reason">{{ $pesanStatus }}</p>
    @endif
</article>
