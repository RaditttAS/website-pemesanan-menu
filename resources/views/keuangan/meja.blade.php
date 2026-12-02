@extends('layouts.staf')

@section('title', 'Meja dan QR Code')
@section('heading', 'Meja dan QR Code')
@section('subtitle', 'Admin Keuangan · Kelola meja')

@section('content')
    <details class="staff-sticky-create" @if (old('nomor_meja') !== null) open @endif>
        <summary class="staff-primary-button">Tambah Meja</summary>
        <form class="staff-form" method="POST" action="{{ route('keuangan.meja.store') }}">
            @csrf
            <label for="nomor-meja">Nomor meja</label>
            <input id="nomor-meja" name="nomor_meja" maxlength="10" value="{{ old('nomor_meja') }}" required>
            <button class="staff-primary-button" type="submit">Buat Meja dan QR Code</button>
        </form>
    </details>

    @if ($mejaQr && $qrSvg)
        <section class="staff-card" id="qr-meja">
            <div class="report-row">
                <h2>QR Code · Meja {{ $mejaQr->nomor_meja }}</h2>
                <span class="session-status">{{ (int) $mejaQr->status_aktif === 1 ? 'Aktif' : 'Nonaktif' }}</span>
            </div>
            <div class="qr-code-image">{!! $qrSvg !!}</div>
            <a class="qr-url" href="{{ $qrUrl }}">{{ $qrUrl }}</a>
            <p class="staff-muted">Pindai QR Code ini untuk membuka halaman sambutan meja.</p>
        </section>
    @endif

    @forelse ($meja as $item)
        <article class="staff-card table-management-card">
            <div class="table-card-heading">
                <div>
                    <h2>Meja {{ $item->nomor_meja }}</h2>
                    <p class="staff-muted">Kode QR: {{ $item->kode_qr }}</p>
                </div>
                <span class="session-status {{ (int) $item->status_aktif === 1 ? '' : 'session-status--closed' }}">{{ (int) $item->status_aktif === 1 ? 'Aktif' : 'Nonaktif' }}</span>
            </div>
            @if ($item->sesi_aktif_count > 0)
                <p class="staff-message staff-message--info">Meja memiliki sesi aktif dan tidak dapat dinonaktifkan.</p>
            @endif
            <div class="management-actions">
                <a class="staff-secondary-button" href="{{ route('keuangan.meja', ['id_meja' => $item->id_meja]) }}#qr-meja">Lihat QR Code</a>
                <details>
                    <summary class="staff-secondary-button">Ubah Meja</summary>
                    <form class="staff-form" method="POST" action="{{ route('keuangan.meja.update', ['id_meja' => $item->id_meja]) }}">
                        @csrf
                        @method('PATCH')
                        <label for="table-number-{{ $item->id_meja }}">Nomor meja</label>
                        <input id="table-number-{{ $item->id_meja }}" name="nomor_meja" maxlength="10" value="{{ $item->nomor_meja }}" required>
                        <label for="table-status-{{ $item->id_meja }}">Status meja</label>
                        <select id="table-status-{{ $item->id_meja }}" name="status_aktif">
                            <option value="1" @selected((int) $item->status_aktif === 1)>Aktif</option>
                            <option value="0" @selected((int) $item->status_aktif !== 1)>Nonaktif</option>
                        </select>
                        <button class="staff-primary-button" type="submit" @disabled($item->sesi_aktif_count > 0 && (int) $item->status_aktif === 1)>Simpan Perubahan</button>
                    </form>
                </details>
            </div>
        </article>
    @empty
        <p class="staff-card staff-muted">Belum ada meja.</p>
    @endforelse
    <div class="staff-create-spacer" aria-hidden="true"></div>
@endsection

@section('navigation')
    @include('keuangan._navigasi')
@endsection
