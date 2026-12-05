@php
    $psEmbedded = \App\Support\MitraDisplay::isLoggedIn()
        && in_array(session('supabase.profile.role'), ['pemilik_kucing', 'mitra'], true);
@endphp
@extends($psEmbedded ? 'owner.layout' : 'petshops.layout')
@push('styles')
    @include('petshops._styles')
@endpush
@section('title', 'Cari Petshop')

@section('content')
    @php
        $types = ['' => 'Semua', 'PAW_HEALTH' => 'Klinik', 'PAW_SHOP' => 'Petshop', 'PAW_HOTEL' => 'Hotel', 'PAW_GROOMING' => 'Grooming'];
        $typeUrl = fn ($k) => route('petshops.index', array_filter(['q' => $q, 'jenis' => $k]));
    @endphp

    <section class="ps-page {{ $psEmbedded ? 'ps-embedded' : '' }}">
        <div class="ps-hero-top">
            <span class="paw" aria-hidden="true">🐾</span>
            <h1 class="ps-title">Cari Petshop</h1>
            <p class="ps-sub">Temukan petshop, klinik, grooming, dan hotel kucing terpercaya.</p>

            <form method="GET" action="{{ route('petshops.index') }}" class="ps-search" role="search">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="8" /><path d="m21 21-4.3-4.3" /></svg>
                <input type="search" name="q" value="{{ $q }}" maxlength="100"
                    placeholder="Cari nama atau alamat petshop..." aria-label="Cari petshop">
                @if ($jenis !== '') <input type="hidden" name="jenis" value="{{ $jenis }}"> @endif
                <button type="submit" class="ps-btn ps-btn-primary">Cari</button>
            </form>
            <span class="art" aria-hidden="true">🐱🏪</span>
        </div>

        <nav class="ps-types" aria-label="Filter jenis mitra">
            @foreach ($types as $key => $label)
                <a href="{{ $typeUrl($key) }}" class="ps-type {{ $jenis === $key ? 'on' : '' }}">{{ $label }}</a>
            @endforeach
        </nav>

        <div class="ps-count">
            {{ $shops->total() }} tempat ditemukan
            @if ($q !== '' || $jenis !== '')
                · <a href="{{ route('petshops.index') }}" style="color:var(--ps-primary);">Reset filter</a>
            @endif
        </div>

        @if ($shops->isEmpty())
            <div class="ps-empty">
                <div class="ico">🏪</div>
                <p style="font-weight:800; font-size:18px; margin:0 0 6px;">
                    {{ $q === '' && $jenis === '' ? 'Belum ada petshop terdaftar' : 'Petshop tidak ditemukan' }}
                </p>
                <p class="ps-sub">
                    {{ $q === '' && $jenis === '' ? 'Petshop baru perlu disetujui admin dulu sebelum muncul di sini.' : 'Coba kata kunci atau jenis lain.' }}
                </p>
            </div>
        @else
            <div class="ps-grid">
                @foreach ($shops as $shop)
                    @php
                        $t = $shop->type;
                        $rt = $ratings->get($shop->id);
                    @endphp
                    <a href="{{ route('petshops.show', $shop->id) }}" class="ps-card">
                        <div class="ps-thumb" style="background: {{ $t['soft'] }};">
                            @if ($shop->image)
                                <img src="{{ $shop->image }}" alt="Foto {{ $shop->name }}" loading="lazy">
                            @else
                                {{ $t['icon'] }}
                            @endif
                        </div>
                        <div class="ps-card-body">
                            <div class="ps-card-name">{{ $shop->name }}</div>
                            <span class="ps-pill" style="color: {{ $t['color'] }}; background: {{ $t['soft'] }};">{{ $t['icon'] }}
                                {{ $t['label'] }}</span>
                            @if ($rt)
                                <div class="ps-rate">★ {{ number_format((float) $rt->avg_rating, 1) }} <small>({{ (int) $rt->review_count }} ulasan)</small></div>
                            @endif
                            @if (!empty($shop->address))
                                <div class="ps-addr">📍 {{ $shop->address }}</div>
                            @endif
                        </div>
                        <span class="ps-go" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6" /></svg>
                        </span>
                    </a>
                @endforeach
            </div>

            @if ($shops->hasPages())
                <div class="ps-pager">
                    @if ($shops->previousPageUrl())
                        <a href="{{ $shops->previousPageUrl() }}" class="ps-btn ps-btn-soft">← Sebelumnya</a>
                    @endif
                    <span>Halaman {{ $shops->currentPage() }} dari {{ $shops->lastPage() }}</span>
                    @if ($shops->nextPageUrl())
                        <a href="{{ $shops->nextPageUrl() }}" class="ps-btn ps-btn-soft">Berikutnya →</a>
                    @endif
                </div>
            @endif
        @endif
    </section>
@endsection