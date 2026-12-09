@extends('owner.layout')
@section('title', 'Detail Dokter')

@push('styles')
    <style>
        :root {
            --vet-orange: #F59E3D;
            --vet-orange-d: #F28C1B;
            --vet-soft: #FFF1DE;
            --vet-green: #16A34A;
        }

        .back {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 14px;
            color: var(--muted);
            text-decoration: none;
            font-size: 14px;
        }

        .back:hover {
            color: var(--vet-orange-d);
        }

        .vd-wrap {
            max-width: 880px;
        }

        .vd-head {
            display: flex;
            gap: 24px;
            align-items: center;
            flex-wrap: wrap;
            padding: 22px;
            border-radius: 24px;
            background: linear-gradient(120deg, #FFF7EC 0%, #FFE9CC 100%);
            border: 1px solid #FBE3C4;
        }

        .vd-photo {
            width: 148px;
            height: 176px;
            border-radius: 20px;
            overflow: hidden;
            flex: none;
            background: linear-gradient(160deg, #FFD9A8, #F59E3D);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 56px;
            font-weight: 800;
            box-shadow: 0 10px 24px rgba(245, 158, 61, .3);
        }

        .vd-photo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .vd-info {
            flex: 1;
            min-width: 240px;
        }

        .vd-name {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: clamp(20px, 3vw, 26px);
            font-weight: 800;
            color: var(--heading);
            margin: 0;
        }

        .vd-name svg {
            width: 22px;
            height: 22px;
            color: var(--vet-green);
            flex: none;
        }

        .vd-spec {
            font-size: 16px;
            color: #475569;
            margin-top: 4px;
        }

        .vd-line {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 10px;
            font-size: 14.5px;
            color: #475569;
        }

        .vd-line svg {
            width: 17px;
            height: 17px;
            flex: none;
        }

        .vd-star {
            color: var(--vet-orange-d);
            font-weight: 700;
        }

        .vd-pill {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            margin-top: 14px;
            padding: 7px 16px;
            border-radius: 999px;
            font-size: 14px;
            font-weight: 600;
        }

        .vd-pill i {
            width: 9px;
            height: 9px;
            border-radius: 50%;
        }

        .vd-pill.on {
            background: #E8F8EE;
            color: var(--vet-green);
        }

        .vd-pill.on i {
            background: var(--vet-green);
        }

        .vd-pill.off {
            background: #F1F5F9;
            color: #94a3b8;
        }

        .vd-pill.off i {
            background: #cbd5e1;
        }

        /* TABS */
        .vd-tabs {
            display: flex;
            margin: 22px 0 0;
            border-bottom: 2px solid #eee3d3;
        }

        .vd-tab {
            flex: 1;
            text-align: center;
            padding: 13px 8px;
            border: 0;
            background: none;
            cursor: pointer;
            font: inherit;
            font-size: 15px;
            font-weight: 600;
            color: #64748b;
            position: relative;
        }

        .vd-tab.on {
            color: var(--vet-orange-d);
        }

        .vd-tab.on::after {
            content: '';
            position: absolute;
            left: 0;
            right: 0;
            bottom: -2px;
            height: 3px;
            border-radius: 3px;
            background: var(--vet-orange);
        }

        .vd-panel {
            display: none;
            padding: 22px 2px 4px;
        }

        .vd-panel.on {
            display: block;
        }

        .vd-panel h2 {
            font-size: 18px;
            font-weight: 800;
            color: var(--heading);
            margin: 0 0 8px;
        }

        .vd-panel .about {
            margin: 0 0 18px;
            color: #475569;
            line-height: 1.7;
            white-space: pre-line;
        }

        .vd-fact {
            display: flex;
            gap: 16px;
            align-items: flex-start;
            padding: 14px 0;
        }

        .vd-fact .ic {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            background: var(--vet-soft);
            color: var(--vet-orange-d);
            display: flex;
            align-items: center;
            justify-content: center;
            flex: none;
        }

        .vd-fact .ic svg {
            width: 22px;
            height: 22px;
        }

        .vd-fact b {
            display: block;
            font-size: 15px;
            color: var(--heading);
        }

        .vd-fact span {
            font-size: 14px;
            color: #64748b;
        }

        .vd-hr {
            border: 0;
            border-top: 1px solid #eee3d3;
            margin: 10px 0 18px;
        }

        .chips {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .chip {
            padding: 6px 14px;
            border-radius: 999px;
            background: var(--vet-soft);
            color: #b45309;
            font-size: 13px;
            font-weight: 600;
        }

        /* KLINIK + PETA */
        .klinik {
            background: #fff;
            border: 1px solid #f1e7d8;
            border-radius: 20px;
            overflow: hidden;
            margin-bottom: 14px;
        }

        .klinik-top {
            display: flex;
            gap: 12px;
            align-items: center;
            padding: 14px 16px;
            text-decoration: none;
            color: inherit;
        }

        .klinik-logo {
            width: 46px;
            height: 46px;
            border-radius: 12px;
            object-fit: cover;
            background: var(--vet-soft);
            flex: none;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
        }

        .klinik-name {
            font-weight: 700;
            color: var(--heading);
        }

        .klinik-addr {
            font-size: 13px;
            color: #64748b;
            margin-top: 2px;
        }

        .klinik iframe {
            width: 100%;
            height: 170px;
            border: 0;
            display: block;
            background: #eef2f6;
        }

        .klinik-foot {
            padding: 10px 16px;
            text-align: right;
            border-top: 1px solid #f6efe3;
        }

        .klinik-foot a {
            font-size: 13px;
            font-weight: 600;
            color: var(--vet-orange-d);
            text-decoration: none;
        }

        /* SERVICES + JADWAL */
        .svc {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            padding: 12px 0;
            border-bottom: 1px solid #f3eadb;
            font-size: 14.5px;
        }

        .svc:last-child {
            border-bottom: 0;
        }

        .svc small {
            display: block;
            color: #94a3b8;
            font-size: 12.5px;
        }

        .svc .price {
            font-weight: 700;
            color: var(--vet-orange-d);
            white-space: nowrap;
        }

        .sub-h {
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .04em;
            color: #94a3b8;
            margin: 18px 0 4px;
        }

        .sch {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 14px;
            background: #fff;
            border: 1px solid #f1e7d8;
            border-radius: 14px;
            margin-bottom: 8px;
            font-size: 14.5px;
        }

        .sch .day {
            width: 84px;
            font-weight: 700;
            color: var(--heading);
        }

        .sch .time {
            font-weight: 600;
            color: var(--vet-orange-d);
        }

        .sch .where {
            margin-left: auto;
            color: #94a3b8;
            font-size: 13px;
            text-align: right;
        }

        .muted {
            color: #94a3b8;
            font-size: 14px;
        }

        /* CTA */
        .vd-cta {
            position: sticky;
            bottom: 14px;
            margin-top: 22px;
            z-index: 5;
        }

        .vd-cta button {
            width: 100%;
            border: 0;
            cursor: pointer;
            padding: 16px;
            border-radius: 16px;
            font: inherit;
            font-size: 16px;
            font-weight: 700;
            color: #fff;
            background: linear-gradient(135deg, var(--vet-orange), var(--vet-orange-d));
            box-shadow: 0 10px 24px rgba(245, 158, 61, .4);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .vd-cta button svg {
            width: 20px;
            height: 20px;
        }

        @media (max-width: 560px) {
            .vd-photo {
                width: 100%;
                height: 220px;
            }

            .sch {
                flex-wrap: wrap;
            }

            .sch .where {
                margin-left: 0;
                width: 100%;
                text-align: left;
            }
        }
    </style>
@endpush

@section('content')
    @php
        $prefix = $doctor->title_name ?: (preg_match('/^drh\.?\s/i', (string) $doctor->name) ? '' : 'drh.');
        $fullName = trim($prefix . ' ' . $doctor->name);
        $firstClinic = $clinics->first();
        $hasSchedule = $schedules->isNotEmpty();
        $rp = fn($n) => $n === null ? 'Hubungi klinik' : 'Rp ' . number_format((float) $n, 0, ',', '.');
    @endphp

    <div class="vd-wrap">
        <a class="back" href="{{ route('owner.dokter.index') }}">← Kembali ke katalog</a>

        <section class="vd-head">
            <div class="vd-photo">
                @if ($doctor->avatar_url)
                    <img src="{{ $doctor->avatar_url }}" alt="{{ $doctor->name }}">
                @else
                    {{ mb_strtoupper(mb_substr($doctor->name ?? '?', 0, 1)) }}
                @endif
            </div>
            <div class="vd-info">
                <h1 class="vd-name">
                    <span>{{ $fullName }}</span>
                    <svg viewBox="0 0 24 24" fill="currentColor" aria-label="Terverifikasi">
                        <path
                            d="M12 2l2.4 1.9 3-.2 1 2.8 2.6 1.6-.8 2.9.8 2.9-2.6 1.6-1 2.8-3-.2L12 22l-2.4-1.9-3 .2-1-2.8-2.6-1.6.8-2.9-.8-2.9 2.6-1.6 1-2.8 3 .2z" />
                        <path d="m8.5 12.3 2.3 2.3 4.7-4.9" fill="none" stroke="#fff" stroke-width="2"
                            stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </h1>
                <div class="vd-spec">{{ $doctor->specialization ?: 'Dokter Hewan Umum' }}</div>

                @if ($avg !== null)
                    <div class="vd-line"><span class="vd-star">★ {{ number_format($avg, 1) }}</span> ({{ $reviewCount }} ulasan)
                    </div>
                @endif
                @if ($firstClinic)
                    <div class="vd-line">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                            stroke-linejoin="round">
                            <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z" />
                            <circle cx="12" cy="10" r="3" />
                        </svg>
                        {{ $firstClinic->name }}@if ($clinics->count() > 1) +{{ $clinics->count() - 1 }} klinik @endif
                    </div>
                @endif

                <div class="vd-pill {{ $hasSchedule ? 'on' : 'off' }}"><i></i>
                    {{ $hasSchedule ? 'Jadwal Tersedia' : 'Jadwal belum diatur' }}</div>
            </div>
        </section>

        <div class="vd-tabs" role="tablist">
            <button class="vd-tab on" role="tab" data-tab="profil" type="button">Profil</button>
            <button class="vd-tab" role="tab" data-tab="layanan" type="button">Layanan</button>
            <button class="vd-tab" role="tab" data-tab="jadwal" type="button">Jadwal</button>
        </div>

        {{-- PROFIL --}}
        <section class="vd-panel on" id="tab-profil">
            <h2>Tentang Dokter</h2>
            <p class="about">{{ filled($doctor->bio) ? $doctor->bio : 'Dokter ini belum menambahkan deskripsi.' }}</p>

            @if ($doctor->university || $doctor->graduation_year)
                <div class="vd-fact">
                    <div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                            stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 10 12 5 2 10l10 5 10-5Z" />
                            <path d="M6 12v5c3 3 9 3 12 0v-5" />
                        </svg></div>
                    <div>
                        <b>Pendidikan</b><span>{{ $doctor->university }}{{ $doctor->university && $doctor->graduation_year ? ', ' : '' }}{{ $doctor->graduation_year ? 'Lulus ' . $doctor->graduation_year : '' }}</span>
                    </div>
                </div>
            @endif
            @if ($doctor->experience_years)
                <div class="vd-fact">
                    <div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                            stroke-linecap="round" stroke-linejoin="round">
                            <rect x="2" y="7" width="20" height="14" rx="2" />
                            <path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16" />
                        </svg></div>
                    <div><b>Pengalaman</b><span>{{ $doctor->experience_years }} tahun</span></div>
                </div>
            @endif
            <div class="vd-fact">
                <div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" stroke-linejoin="round">
                        <path d="M11 2v2" />
                        <path d="M5 2v2" />
                        <path d="M5 3H4a2 2 0 0 0-2 2v4a6 6 0 0 0 12 0V5a2 2 0 0 0-2-2h-1" />
                        <path d="M8 15a6 6 0 0 0 12 0v-3" />
                        <circle cx="20" cy="10" r="2" />
                    </svg></div>
                <div><b>Spesialisasi</b><span>{{ $doctor->specialization ?: 'Dokter Hewan Umum' }}</span></div>
            </div>
            @if (count($doctor->languages))
                <div class="vd-fact">
                    <div class="ic"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                            stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10" />
                            <path d="M2 12h20" />
                            <path d="M12 2a15 15 0 0 1 0 20 15 15 0 0 1 0-20Z" />
                        </svg></div>
                    <div><b>Bahasa</b><span>{{ implode(', ', $doctor->languages) }}</span></div>
                </div>
            @endif

            <hr class="vd-hr">
            <h2>Lokasi Praktik</h2>
            @forelse ($clinics as $c)
                @php
                    $lat = $c->latitude !== null ? (float) $c->latitude : null;
                    $lng = $c->longitude !== null ? (float) $c->longitude : null;
                    $hasMap = $lat !== null && $lng !== null && abs($lat) <= 90 && abs($lng) <= 180 && ($lat != 0 || $lng != 0);
                @endphp
                <div class="klinik">
                    <a class="klinik-top" href="{{ route('petshops.show', $c->id) }}">
                        @if ($c->logo_url)
                            <img class="klinik-logo" src="{{ $c->logo_url }}" alt="" loading="lazy">
                        @else
                            <div class="klinik-logo">🏥</div>
                        @endif
                        <div style="min-width:0;">
                            <div class="klinik-name">{{ $c->name }}</div>
                            @if ($c->address)
                            <div class="klinik-addr">{{ $c->address }}</div>@endif
                        </div>
                    </a>
                    @if ($hasMap)
                        <iframe loading="lazy" title="Peta {{ $c->name }}"
                            src="https://www.openstreetmap.org/export/embed.html?bbox={{ $lng - 0.006 }}%2C{{ $lat - 0.004 }}%2C{{ $lng + 0.006 }}%2C{{ $lat + 0.004 }}&layer=mapnik&marker={{ $lat }}%2C{{ $lng }}"></iframe>
                        <div class="klinik-foot"><a href="https://www.google.com/maps/dir/?api=1&destination={{ $lat }},{{ $lng }}"
                                target="_blank" rel="noopener">Petunjuk arah →</a></div>
                    @endif
                </div>
            @empty
                <p class="muted">Belum terhubung dengan klinik.</p>
            @endforelse
        </section>

        {{-- LAYANAN --}}
        <section class="vd-panel" id="tab-layanan">
            @if (count($doctor->service_types))
                <h2>Jenis Layanan Dokter</h2>
                <div class="chips">@foreach ($doctor->service_types as $t)<span class="chip">{{ $t }}</span>@endforeach</div>
            @endif

            @forelse ($clinics as $c)
                @php $list = $services->get($c->id, collect()); @endphp
                @if ($list->isNotEmpty())
                    <div class="sub-h">Layanan di {{ $c->name }}</div>
                    @foreach ($list as $sv)
                        <div class="svc">
                            <div>{{ $sv->name }}@if ($sv->duration_minutes)<small>± {{ $sv->duration_minutes }} menit</small>@endif
                            </div>
                            <div class="price">{{ $rp($sv->price) }}</div>
                        </div>
                    @endforeach
                @endif
            @empty
            @endforelse

            @if (!count($doctor->service_types) && $services->isEmpty())
                <p class="muted">Belum ada data layanan.</p>
            @endif
        </section>

        {{-- JADWAL --}}
        <section class="vd-panel" id="tab-jadwal">
            @forelse ($schedules as $s)
                <div class="sch">
                    <span class="day">{{ $s->day }}</span>
                    <span class="time">{{ $s->start }} – {{ $s->end }}</span>
                    <span class="where">{{ $s->mitra_name }}</span>
                </div>
            @empty
                <p class="muted">Jadwal praktik belum diatur.</p>
            @endforelse
        </section>

        <div class="vd-cta">
            <button type="button" id="btnBooking">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                    stroke-linejoin="round">
                    <rect x="3" y="4" width="18" height="18" rx="2" />
                    <path d="M16 2v4M8 2v4M3 10h18" />
                </svg>
                Booking Konsultasi
            </button>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            const tabs = document.querySelectorAll('.vd-tab');
            const panels = document.querySelectorAll('.vd-panel');
            function show(name) {
                tabs.forEach(t => t.classList.toggle('on', t.dataset.tab === name));
                panels.forEach(p => p.classList.toggle('on', p.id === 'tab-' + name));
            }
            tabs.forEach(t => t.addEventListener('click', () => show(t.dataset.tab)));

            document.getElementById('btnBooking').addEventListener('click', function () {
                @if ($hasSchedule)
                    window.location.href = @json(route('owner.konsultasi.create', $doctor->id));
                @else
                    Swal.fire({
                        icon: 'info',
                        title: 'Jadwal belum diatur',
                        text: 'Dokter ini belum punya jadwal praktik, jadi belum bisa dibooking.',
                        confirmButtonColor: '#F59E3D',
                    });
                @endif
    });
        })();
    </script>
@endpush