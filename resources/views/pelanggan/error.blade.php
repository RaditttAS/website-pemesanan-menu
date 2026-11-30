@extends('layouts.pelanggan')

@section('title', '[NAMA RESTORAN] - QR Meja')

@section('content')
    <section class="customer-error-card">
        <h1>Informasi Meja</h1>
        <p role="alert">{{ $message }}</p>
    </section>
@endsection
