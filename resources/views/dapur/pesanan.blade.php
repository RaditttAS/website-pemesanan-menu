@extends('layouts.staf')

@section('title', 'Pesanan Masuk')
@section('heading', 'Pesanan Masuk')
@section('subtitle', 'Admin Dapur · '.auth()->user()->nama_lengkap)

@section('content')
    <div
        data-kitchen-polling
        data-url="{{ route('dapur.pesanan.data', ['status' => $statusAktif]) }}"
        data-interval="5000"
    >
        <nav class="kitchen-filter" aria-label="Filter status pesanan">
            @foreach ([
                'semua' => ['Semua', array_sum($jumlah)],
                'menunggu' => ['Menunggu', $jumlah['menunggu']],
                'diproses' => ['Diproses', $jumlah['diproses']],
                'selesai' => ['Selesai', $jumlah['selesai']],
            ] as $status => [$label, $total])
                <a class="filter-tab" href="{{ route('dapur.pesanan', ['status' => $status]) }}" @if ($statusAktif === $status) aria-current="page" @endif>
                    <strong data-count="{{ $status }}">{{ $total }}</strong>
                    <span>{{ $label }}</span>
                </a>
            @endforeach
        </nav>
        <p class="staff-muted">Daftar diperbarui otomatis.</p>
        <section class="kitchen-orders" data-kitchen-orders aria-live="polite">
            @forelse ($pesanan as $item)
                @include('dapur._kartu', ['pesanan' => $item, 'statusLabel' => $statusLabel])
            @empty
                <p class="staff-card staff-muted" data-kitchen-empty>Belum ada pesanan pada filter ini.</p>
            @endforelse
        </section>
    </div>
@endsection

@section('navigation')
    <nav aria-label="Navigasi dapur">
        <a class="staff-nav-link" href="{{ route('dapur.pesanan') }}" aria-current="page"><span class="staff-nav-icon" aria-hidden="true">☷</span>Pesanan</a>
        <a class="staff-nav-link" href="{{ route('dapur.menu') }}"><span class="staff-nav-icon" aria-hidden="true">⊘</span>Menu Habis</a>
    </nav>
@endsection

@section('scripts')
    <script src="{{ asset('js/polling-dapur.js') }}" defer></script>
@endsection
