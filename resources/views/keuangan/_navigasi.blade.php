<nav aria-label="Navigasi keuangan">
    <a class="staff-nav-link" href="{{ route('keuangan.dashboard') }}" @if (request()->routeIs('keuangan.dashboard')) aria-current="page" @endif><span class="staff-nav-icon" aria-hidden="true">⌂</span>Beranda</a>
    <a class="staff-nav-link" href="{{ route('keuangan.tagihan') }}" @if (request()->routeIs('keuangan.tagihan*')) aria-current="page" @endif><span class="staff-nav-icon" aria-hidden="true">▤</span>Tagihan</a>
    <a class="staff-nav-link" href="{{ route('keuangan.menu') }}" @if (request()->routeIs('keuangan.menu*') || request()->routeIs('keuangan.kategori*')) aria-current="page" @endif><span class="staff-nav-icon" aria-hidden="true">☰</span>Menu</a>
    <a class="staff-nav-link" href="{{ route('keuangan.meja') }}" @if (request()->routeIs('keuangan.meja*')) aria-current="page" @endif><span class="staff-nav-icon" aria-hidden="true">▦</span>Meja</a>
    <a class="staff-nav-link" href="{{ route('keuangan.laporan') }}" @if (request()->routeIs('keuangan.laporan*')) aria-current="page" @endif><span class="staff-nav-icon" aria-hidden="true">▥</span>Laporan</a>
</nav>
