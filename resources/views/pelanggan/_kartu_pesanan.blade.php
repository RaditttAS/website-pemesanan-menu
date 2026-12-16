@php
    $status = (string) $pesanan->status_pesanan;
    $label = $statusLabel[$status] ?? $status;
    $statusDalamProses = in_array($status, ['menunggu', 'diproses', 'selesai'], true);
    $waktuPesan = \Illuminate\Support\Carbon::parse($pesanan->waktu_pesan);
    $waktuStatus = [
        'menunggu' => $waktuPesan,
        'diproses' => $pesanan->waktu_diproses === null
            ? null
            : \Illuminate\Support\Carbon::parse($pesanan->waktu_diproses),
        'selesai' => $pesanan->waktu_selesai === null
            ? null
            : \Illuminate\Support\Carbon::parse($pesanan->waktu_selesai),
    ];
    $kelompokKategori = $pesanan->detailPesanan
        ->groupBy(fn ($detail) => $detail->menu?->id_kategori ?? 'tanpa-kategori')
        ->map(fn ($details) => $details
            ->sortBy(fn ($detail) => mb_strtolower($detail->menu?->nama_menu ?? ''))
            ->values())
        ->sortBy(fn ($details) => mb_strtolower(
            $details->first()->menu?->kategori?->nama_kategori ?? 'Kategori lainnya'
        ));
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
    <div class="customer-order-info">
        <div class="customer-order-heading">
            <h2>Pesanan #{{ $pesanan->id_pesanan }}</h2>
            <p class="customer-order-time">{{ $waktuPesan->format('d-m-Y H:i') }}</p>
            @unless ($statusDalamProses)
                <span class="order-status order-status--{{ $status }}">{{ $label }}</span>
            @endunless
        </div>
        @if ($statusDalamProses)
            <ol class="order-progress order-progress--single" aria-label="Progres pesanan">
                @foreach ([
                    'menunggu' => [
                        'label' => 'Menunggu',
                        'description' => 'Pesanan diterima dan menunggu diproses.',
                    ],
                    'diproses' => [
                        'label' => 'Diproses',
                        'description' => 'Pesanan sedang disiapkan oleh dapur.',
                    ],
                    'selesai' => [
                        'label' => 'Selesai',
                        'description' => 'Pesanan selesai disiapkan.',
                    ],
                ] as $langkah => $detailLangkah)
                    @php
                        $progres = ['menunggu' => 1, 'diproses' => 2, 'selesai' => 3];
                        $posisi = $progres[$status];
                        $nomorLangkah = $progres[$langkah];
                        $isDone = $nomorLangkah < $posisi || $status === 'selesai';
                        $isCurrent = $nomorLangkah === $posisi && $status !== 'selesai';
                    @endphp
                    @if ($langkah === $status)
                        <li @class(['is-done' => $isDone, 'is-current' => $isCurrent])>
                            <div class="order-progress-card">
                                <span class="order-progress-icon" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        @if ($langkah === 'menunggu')
                                            <path d="M8 4h8l2 2v14H6V4h2z"></path>
                                            <path d="M9 10h6M9 14h6M9 18h4"></path>
                                        @elseif ($langkah === 'diproses')
                                            <path d="M5 10h14v6a4 4 0 0 1-4 4H9a4 4 0 0 1-4-4z"></path>
                                            <path d="M4 10h16M8 6c0-1 1-1 1-2M12 6c0-1 1-1 1-2M16 6c0-1 1-1 1-2"></path>
                                        @else
                                            <circle cx="12" cy="12" r="9"></circle>
                                            <path d="m8 12 2.5 2.5L16 9"></path>
                                        @endif
                                    </svg>
                                </span>
                                <div class="order-progress-content">
                                    <div class="order-progress-heading">
                                        <strong>{{ $detailLangkah['label'] }}</strong>
                                        @if ($waktuStatus[$langkah] !== null)
                                            <time class="order-progress-time" datetime="{{ $waktuStatus[$langkah]->toIso8601String() }}">{{ $waktuStatus[$langkah]->format('H:i') }}</time>
                                        @endif
                                    </div>
                                    <p class="order-progress-description">{{ $detailLangkah['description'] }}</p>
                                </div>
                            </div>
                        </li>
                    @endif
                @endforeach
            </ol>
        @endif
        @if ($pesanStatus !== null)
            <p class="customer-order-reason">{{ $pesanStatus }}</p>
        @endif
    </div>
    <button
        class="customer-button customer-order-menu-trigger"
        type="button"
        data-order-menu-button
        aria-haspopup="dialog"
        aria-controls="customer-order-menu-dialog"
    >Lihat Menu</button>
    <template data-order-menu-template>
        <div class="customer-order-details">
            <div class="customer-menu-groups customer-cart-groups customer-status-order-groups">
                @foreach ($kelompokKategori as $details)
                    <section class="customer-category customer-cart-category-panel">
                        <h2>{{ $details->first()->menu?->kategori?->nama_kategori ?? 'Kategori lainnya' }}</h2>
                        <div class="customer-cart-list">
                            @foreach ($details as $detail)
                                <article class="customer-cart-card customer-confirmation-item">
                                    <div class="menu-image-placeholder customer-cart-image-placeholder" aria-hidden="true">🍲</div>
                                    <div class="customer-cart-content">
                                        <div class="customer-cart-heading">
                                            <div class="customer-cart-item-info">
                                                <h3>{{ $detail->menu?->nama_menu ?? 'Menu tidak tersedia' }}</h3>
                                            </div>
                                        </div>
                                        <div class="customer-cart-summary">
                                            <strong class="customer-subtotal">{{ \App\Support\Format::rupiahDariSen(\App\Support\Format::desimalKeSen($detail->harga_satuan) * $detail->jumlah) }}</strong>
                                            <span class="customer-confirmation-quantity" aria-label="Jumlah item dipesan: {{ $detail->jumlah }}">x{{ $detail->jumlah }}</span>
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>
            <div class="customer-order-total">
                <strong>Total</strong>
                <strong>{{ \App\Support\Format::rupiah($pesanan->total_pesanan) }}</strong>
            </div>
        </div>
    </template>
</article>
