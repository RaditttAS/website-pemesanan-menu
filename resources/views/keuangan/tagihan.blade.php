@extends('layouts.staf')

@section('title', 'Tagihan Sesi Meja')
@section('heading', 'Tagihan Sesi Meja')
@section('subtitle', 'Admin Keuangan · '.auth()->user()->nama_lengkap)

@section('content')
    <nav class="staff-tabs" aria-label="Status sesi meja">
        <a class="staff-tab" href="{{ route('keuangan.tagihan', ['status' => 'aktif']) }}" @if ($statusAktif === 'aktif') aria-current="page" @endif>Sesi Aktif <span>{{ $jumlahSesi->get('aktif', 0) }}</span></a>
        <a class="staff-tab" href="{{ route('keuangan.tagihan', ['status' => 'ditutup']) }}" @if ($statusAktif === 'ditutup') aria-current="page" @endif>Sesi Ditutup <span>{{ $jumlahSesi->get('ditutup', 0) }}</span></a>
    </nav>
    @forelse ($sesi as $item)
        <article class="staff-card">
            <a class="session-link" href="{{ route('keuangan.tagihan.show', ['id_sesi' => $item->id_sesi]) }}">
                <div class="session-card-heading">
                    <strong>Meja {{ $item->meja?->nomor_meja ?? '—' }}</strong>
                    <span class="session-status {{ $item->status_sesi === 'ditutup' ? 'session-status--closed' : '' }}">{{ $item->status_sesi === 'aktif' ? 'Aktif' : 'Ditutup' }}</span>
                </div>
                <p>Dibuka {{ \App\Support\Format::tanggalWaktu($item->waktu_buka) }}</p>
                <p>{{ $item->pesanan_count }} pesanan</p>
                @if ($item->pembayaran)
                    <p>Pembayaran: {{ (int) $item->pembayaran->status_lunas === 1 ? 'Lunas' : 'Belum lunas' }}</p>
                @endif
            </a>
        </article>
    @empty
        <p class="staff-card staff-muted">Belum ada sesi {{ $statusAktif === 'aktif' ? 'aktif' : 'ditutup' }}.</p>
    @endforelse
    {{ $sesi->links() }}
@endsection

@section('navigation')
    @include('keuangan._navigasi')
@endsection
