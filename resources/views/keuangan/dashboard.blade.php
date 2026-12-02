@extends('layouts.staf')

@section('title', 'Dashboard Keuangan')
@section('heading', 'Dashboard Keuangan')
@section('subtitle', 'Admin Keuangan · '.auth()->user()->nama_lengkap)

@section('content')
    <nav class="period-tabs" aria-label="Periode dashboard">
        @foreach (['harian' => 'Harian', 'mingguan' => 'Mingguan', 'bulanan' => 'Bulanan'] as $periode => $label)
            <a class="period-tab" href="{{ route('keuangan.dashboard', ['periode' => $periode]) }}" @if ($ringkasan['periode'] === $periode) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
    <div class="metric-grid">
        <article class="metric-card">
            <span>Pendapatan · {{ $ringkasan['periode_label'] }}</span>
            <strong>{{ \App\Support\Format::rupiahDariSen($ringkasan['pendapatan_sen']) }}</strong>
        </article>
        <article class="metric-card">
            <span>Total pesanan · {{ $ringkasan['periode_label'] }}</span>
            <strong>{{ $ringkasan['jumlah_pesanan'] }}</strong>
        </article>
    </div>
    <section class="staff-card">
        <h2>Transaksi dan pembayaran</h2>
        <div class="report-row"><span>Total transaksi</span><strong>{{ \App\Support\Format::rupiahDariSen($ringkasan['total_transaksi_sen']) }}</strong></div>
        <div class="report-row"><span>Pembayaran diterima (Lunas)</span><strong>{{ \App\Support\Format::rupiahDariSen($ringkasan['pendapatan_sen']) }}</strong></div>
        <hr class="report-divider">
        <div class="report-row"><span>Selisih (belum dibayar)</span><strong>{{ \App\Support\Format::rupiahDariSen($ringkasan['selisih_sen']) }}</strong></div>
    </section>
    <section class="staff-card">
        <div class="report-row"><h2>Pembayaran tercatat</h2><strong>{{ $ringkasan['jumlah_pembayaran'] }}</strong></div>
    </section>
    <section class="staff-card">
        <h2>Pembayaran per metode</h2>
        @foreach ($ringkasan['per_metode'] as $metode => $nilai)
            @php($persentase = $ringkasan['pendapatan_sen'] > 0 ? (int) round($nilai / $ringkasan['pendapatan_sen'] * 100) : 0)
            <div class="payment-method-row">
                <div class="report-row"><span>{{ $metode }}</span><strong>{{ \App\Support\Format::rupiahDariSen($nilai) }} · {{ $persentase }}%</strong></div>
                <div class="method-meter" role="progressbar" aria-label="Pembayaran {{ $metode }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $persentase }}"><span style="width: {{ $persentase }}%"></span></div>
            </div>
        @endforeach
    </section>
@endsection

@section('navigation')
    @include('keuangan._navigasi')
@endsection
