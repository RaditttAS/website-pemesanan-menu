@extends('layouts.staf')

@section('title', 'Ketersediaan Menu')
@section('heading', 'Ketersediaan Menu')
@section('subtitle', 'Admin Dapur · '.auth()->user()->nama_lengkap)

@section('content')
    <p class="staff-muted">Menu habis tidak dapat dipesan pelanggan sampai ditandai Tersedia kembali.</p>
    @forelse ($menus as $menu)
        <article class="staff-card menu-availability-card">
            <div class="menu-card-heading">
                <div>
                    <h2>{{ $menu->nama_menu }}</h2>
                    <p>{{ $menu->kategori?->nama_kategori }}</p>
                </div>
                <span class="availability-label {{ (int) $menu->status_tersedia === 1 ? 'availability-label--available' : '' }}">
                    {{ (int) $menu->status_tersedia === 1 ? 'Tersedia' : 'Habis' }}
                </span>
            </div>
            <form method="POST" action="{{ route('dapur.menu.status', ['id_menu' => $menu->id_menu]) }}" onsubmit="return confirm('Ubah ketersediaan {{ addslashes($menu->nama_menu) }}?')">
                @csrf
                @method('PATCH')
                <input type="hidden" name="status_tersedia" value="{{ (int) $menu->status_tersedia === 1 ? 0 : 1 }}">
                @if ((int) $menu->status_tersedia === 1)
                    <button class="staff-danger-button" type="submit">Tandai Habis</button>
                @else
                    <button class="staff-secondary-button" type="submit">Tandai Tersedia</button>
                @endif
            </form>
        </article>
    @empty
        <p class="staff-card staff-muted">Belum ada menu aktif yang dapat diatur.</p>
    @endforelse
@endsection

@section('navigation')
    <nav aria-label="Navigasi dapur">
        <a class="staff-nav-link" href="{{ route('dapur.pesanan') }}"><span class="staff-nav-icon" aria-hidden="true">☷</span>Pesanan</a>
        <a class="staff-nav-link" href="{{ route('dapur.menu') }}" aria-current="page"><span class="staff-nav-icon" aria-hidden="true">⊘</span>Menu Habis</a>
    </nav>
@endsection
