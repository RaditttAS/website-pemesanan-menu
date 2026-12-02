@extends('layouts.staf')

@section('title', 'QR Code Meja')
@section('heading', 'QR Code Meja')
@section('subtitle', 'Admin Keuangan')
@section('back', route('keuangan.meja'))

@section('content')
    <section class="staff-card">
        <h2>{{ $meja->nomor_meja }}</h2>
        <div class="qr-code-image">{!! $qrSvg !!}</div>
        <a class="qr-url" href="{{ $qrUrl }}">{{ $qrUrl }}</a>
    </section>
@endsection
