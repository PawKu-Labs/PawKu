@extends('owner.layout')
@section('title', 'Katalog Dokter')

@push('styles')
    <style>
        :root { --vet-orange: #F59E3D; --vet-orange-d: #F28C1B; --vet-soft: #FFF1DE; --vet-green: #16A34A; }

        /* HERO */
        .vet-hero {
            position: relative; overflow: hidden; border-radius: 24px; padding: 34px 36px 28px;
            background: linear-gradient(120deg, #FFF3E3 0%, #FFE4C2 100%);
            border: 1px solid #FBE3C4;
        }
        .vet-hero h1 { margin: 0; font-size: clamp(26px, 4vw, 40px); line-height: 1.1; font-weight: 800; color: var(--heading); max-width: 440px; }
        .vet-hero p { margin: 12px 0 22px; color: #6b5a47; max-width: 420px; font-size: 14.5px; }
        .vet-hero .art { position: absolute; right: 28px; bottom: -10px; font-size: clamp(90px, 14vw, 170px); line-height: 1; filter: drop-shadow(0 10px 18px rgba(0,0,0,.12)); }
        .vet-hero .paw { position: absolute; opacity: .18; font-size: 44px; }
        .vet-hero .paw.p1 { right: 26%; top: 18px; transform: rotate(-15deg); }
        .vet-hero .paw.p2 { right: 8%; top: 34px; transform: rotate(20deg); font-size: 34px; }

        .vet-search {
            display: flex; align-items: center; gap: 10px; background: #fff; border-radius: 16px;
            padding: 6px 6px 6px 16px; box-shadow: 0 8px 22px rgba(245,158,61,.18); max-width: 620px; position: relative; z-index: 2;
        }
        .vet-search svg { width: 20px; height: 20px; color: #94a3b8; flex: none; }
        .vet-search input { flex: 1; min-width: 0; border: 0; outline: 0; font: inherit; font-size: 14.5px; padding: 10px 0; background: transparent; }
        .vet-search select { border: 0; border-left: 1px solid #eee; padding: 10px 6px 10px 12px; font: inherit; font-size: 13px; color: #475569; background: transparent; max-width: 150px; outline: 0; }
        .vet-search button { border: 0; border-radius: 12px; padding: 11px 20px; font-weight: 700; color: #fff; cursor: pointer; background: linear-gradient(135deg, var(--vet-orange), var(--vet-orange-d)); }

        /* CHIPS */
        .vet-chips { display: flex; gap: 10px; overflow-x: auto; padding: 18px 2px 6px; scrollbar-width: none; }
        .vet-chips::-webkit-scrollbar { display: none; }
        .vet-chip {
            flex: none; padding: 9px 22px; border-radius: 999px; background: #fff; border: 1px solid #eadfce;
            color: #475569; font-size: 14px; font-weight: 500; text-decoration: none; transition: .2s;
        }
        .vet-chip:hover { border-color: var(--vet-orange); color: var(--vet-orange-d); }
        .vet-chip.on { background: linear-gradient(135deg, var(--vet-orange), var(--vet-orange-d)); color: #fff; border-color: transparent; font-weight: 700; box-shadow: 0 6px 14px rgba(245,158,61,.35); }

        .vet-count { margin: 14px 2px 12px; font-size: 13.5px; color: var(--muted); }

        /* LIST */
        .vet-list { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 440px), 1fr)); gap: 16px; }
        .vet-item {
            display: flex; align-items: center; gap: 16px; padding: 14px; background: #fff; border-radius: 20px;
            border: 1px solid #f1e7d8; text-decoration: none; color: inherit; transition: transform .2s, box-shadow .2s, border-color .2s;
        }
        .vet-item:hover { transform: translateY(-3px); box-shadow: 0 12px 28px rgba(245,158,61,.18); border-color: var(--vet-orange); }
        .vet-photo {
            width: 104px; height: 124px; border-radius: 16px; flex: none; overflow: hidden;
            background: linear-gradient(160deg, #FFD9A8, #F59E3D); color: #fff; display: flex; align-items: center; justify-content: center;
            font-size: 40px; font-weight: 800;
        }
        .vet-photo img { width: 100%; height: 100%; object-fit: cover; }
        .vet-body { flex: 1; min-width: 0; }
        .vet-name { display: flex; align-items: center; gap: 6px; font-weight: 800; font-size: 17px; color: var(--heading); }
        .vet-name span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .vet-name .ok { flex: none; width: 18px; height: 18px; color: var(--vet-green); }
        .vet-spec { font-size: 14px; color: #475569; margin-top: 2px; }
        .vet-row { display: flex; align-items: center; gap: 6px; font-size: 13px; color: #64748b; margin-top: 8px; }
        .vet-row svg { width: 15px; height: 15px; flex: none; }
        .vet-row.clip span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .vet-avail { display: inline-flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 600; margin-top: 8px; }
        .vet-avail i { width: 8px; height: 8px; border-radius: 50%; background: var(--vet-green); }
        .vet-avail.off { color: #94a3b8; font-weight: 500; }
        .vet-avail.off i { background: #cbd5e1; }
        .vet-avail.on { color: var(--vet-green); }
        .vet-star { color: #b45309; font-weight: 700; margin-left: 6px; font-size: 13px; }
        .vet-go {
            flex: none; width: 40px; height: 40px; border-radius: 50%; background: var(--vet-soft); color: var(--vet-orange-d);
            display: flex; align-items: center; justify-content: center;
        }
        .vet-go svg { width: 18px; height: 18px; }
        .vet-item:hover .vet-go { background: var(--vet-orange); color: #fff; }

        .vet-empty { text-align: center; padding: 56px 16px; background: #fff; border-radius: 20px; border: 1px dashed #eadfce; color: var(--muted); }
        .vet-empty .e { font-size: 44px; }
        .pager { margin-top: 24px; }

        @media (max-width: 640px) {
            .vet-hero { padding: 24px 20px 22px; }
            .vet-hero .art { opacity: .25; right: 8px; }
            .vet-search select { display: none; }
            .vet-photo { width: 84px; height: 104px; font-size: 32px; }
        }
    </style>
@endpush

@section('content')
    @php
        $fmt = function ($d) {
            $prefix = $d->title_name ?: (preg_match('/^drh\.?\s/i', (string) $d->name) ? '' : 'drh.');
            return trim($prefix.' '.$d->name);
        };
        $chipUrl = fn ($s) => route('owner.dokter.index', array_filter(['q' => $q, 'klinik' => $klinik, 'spesialisasi' => $s]));
    @endphp

    <section class="vet-hero">
        <span class="paw p1">🐾</span><span class="paw p2">🐾</span>
        <h1>Temukan Dokter Hewan</h1>
        <p>Temukan dokter terbaik untuk kesehatan anabul kesayanganmu.</p>

        <form method="GET" action="{{ route('owner.dokter.index') }}" class="vet-search" role="search">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="8" /><path d="m21 21-4.3-4.3" /></svg>
            <input type="search" name="q" value="{{ $q }}" placeholder="Cari nama dokter atau spesialisasi..." maxlength="100" aria-label="Cari dokter">
            @if ($spec !== '') <input type="hidden" name="spesialisasi" value="{{ $spec }}"> @endif
            <select name="klinik" aria-label="Klinik" onchange="this.form.submit()">
                <option value="">Semua klinik</option>
                @foreach ($klinikOptions as $k)
                    <option value="{{ $k->id }}" @selected($klinik === $k->id)>{{ $k->name }}</option>
                @endforeach
            </select>
            <button type="submit">Cari</button>
        </form>
        <span class="art" aria-hidden="true">🐱🩺</span>
    </section>

    @if (count($specOptions))
        <nav class="vet-chips" aria-label="Filter spesialisasi">
            <a class="vet-chip {{ $spec === '' ? 'on' : '' }}" href="{{ $chipUrl('') }}">Semua</a>
            @foreach ($specOptions as $s)
                <a class="vet-chip {{ strcasecmp($spec, $s) === 0 ? 'on' : '' }}" href="{{ $chipUrl($s) }}">{{ $s }}</a>
            @endforeach
        </nav>
    @endif

    <div class="vet-count">
        {{ $doctors->total() }} dokter ditemukan
        @if ($q !== '' || $spec !== '' || $klinik !== '')
            · <a href="{{ route('owner.dokter.index') }}" style="color:var(--vet-orange-d);">Reset filter</a>
        @endif
    </div>

    @if ($doctors->count())
        <div class="vet-list">
            @foreach ($doctors as $d)
                <a href="{{ route('owner.dokter.show', $d->id) }}" class="vet-item">
                    <div class="vet-photo">
                        @if ($d->avatar_url)
                            <img src="{{ $d->avatar_url }}" alt="{{ $d->name }}" loading="lazy">
                        @else
                            {{ mb_strtoupper(mb_substr($d->name ?? '?', 0, 1)) }}
                        @endif
                    </div>

                    <div class="vet-body">
                        <div class="vet-name">
                            <span>{{ $fmt($d) }}</span>
                            <svg class="ok" viewBox="0 0 24 24" fill="currentColor" aria-label="Terverifikasi"><path d="M12 2l2.4 1.9 3-.2 1 2.8 2.6 1.6-.8 2.9.8 2.9-2.6 1.6-1 2.8-3-.2L12 22l-2.4-1.9-3 .2-1-2.8-2.6-1.6.8-2.9-.8-2.9 2.6-1.6 1-2.8 3 .2z" /><path d="m8.5 12.3 2.3 2.3 4.7-4.9" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        </div>
                        <div class="vet-spec">
                            {{ $d->specialization ?: 'Dokter Hewan Umum' }}
                            @if ($d->avg_rating !== null)<span class="vet-star">★ {{ number_format($d->avg_rating, 1) }}</span>@endif
                        </div>

                        @if ($d->clinics->isNotEmpty())
                            <div class="vet-row clip">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z" /><circle cx="12" cy="10" r="3" /></svg>
                                <span>{{ $d->clinics->pluck('name')->take(2)->join(', ') }}@if ($d->clinics->count() > 2) +{{ $d->clinics->count() - 2 }}@endif</span>
                            </div>
                        @endif

                        @if ($d->has_schedule)
                            <div class="vet-avail on"><i></i> Jadwal tersedia</div>
                        @else
                            <div class="vet-avail off"><i></i> Jadwal belum diatur</div>
                        @endif
                    </div>

                    <span class="vet-go" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6" /></svg>
                    </span>
                </a>
            @endforeach
        </div>

        <div class="pager">{{ $doctors->links() }}</div>
    @else
        <div class="vet-empty">
            <div class="e">🔍</div>
            <p>Tidak ada dokter yang cocok. Coba ubah kata kunci atau filter.</p>
        </div>
    @endif
@endsection