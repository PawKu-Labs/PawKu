@extends('owner.layout')
@section('title', 'Dashboard Kelola Mitra')

@section('content')
<style>
    .mitra-context-bar {
        background: #fff;
        border: 1px solid var(--border);
        border-radius: var(--rl);
        padding: 14px 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        box-shadow: var(--shadow);
    }

    .mitra-info-cluster { display: flex; align-items: center; gap: 12px; min-width: 0; }

    .mitra-dot {
        width: 12px; height: 12px; border-radius: 50%; flex-shrink: 0;
        box-shadow: 0 0 0 3px rgba(46, 158, 107, 0.2);
    }

    .mitra-name {
        font-size: 16px; font-weight: 700; color: var(--heading);
        white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    }

    .mitra-type-badge {
        font-size: 11px; font-weight: 700; letter-spacing: 0.3px; padding: 3px 9px;
        border-radius: 6px; display: inline-flex; align-items: center; gap: 5px;
    }

    .type-paw-health { background: #e0f2fe; color: #0369a1; }
    .type-paw-grooming { background: #f3e8ff; color: #7e22ce; }
    .type-paw-hotel { background: #fef3c7; color: #b45309; }
    .type-paw-shop { background: #dcfce7; color: #15803d; }

    .pill.p-serving { background: #dbeafe; color: #1d4ed8; }
    .pill.p-expired { background: #f1f5f9; color: #64748b; }

    .flash {
        padding: 12px 16px; border-radius: var(--r); font-size: 13.5px; font-weight: 600; margin-top: 14px;
    }
    .flash-ok { background: #ecfdf5; border: 1px solid #a7f3d0; color: #047857; }

    .btn-switch-mitra {
        display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px;
        background: #f8fafc; border: 1px solid var(--border); color: var(--primary);
        font-size: 12.5px; font-weight: 600; border-radius: var(--r); cursor: pointer; transition: .2s;
    }
    .btn-switch-mitra:hover { background: var(--primary-light); border-color: var(--primary); }

    .floating-nav-wrapper { position: sticky; top: calc(var(--header) + 12px); z-index: 40; margin: 6px 0 16px; }

    .mitra-floating-nav {
        background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(10px);
        border: 1px solid rgba(226, 232, 240, 0.9); border-radius: 28px; padding: 6px;
        display: flex; gap: 6px; box-shadow: 0 8px 24px -4px rgba(0, 0, 0, 0.08); max-width: 760px;
    }

    .nav-tab-btn {
        flex: 1; display: flex; align-items: center; justify-content: center; gap: 8px;
        height: 44px; padding: 0 16px; border: none; background: transparent; color: var(--muted);
        font-size: 13px; font-weight: 600; border-radius: 22px; cursor: pointer;
        transition: all 0.24s cubic-bezier(0.2, 0, 0, 1); user-select: none;
    }
    .nav-tab-btn:hover { color: var(--heading); background: #f1f5f9; }
    .nav-tab-btn.active { background: var(--primary); color: #fff; box-shadow: 0 4px 12px rgba(46, 158, 107, 0.28); }
    .nav-tab-btn svg { width: 18px; height: 18px; flex-shrink: 0; }
    .nav-tab-btn .tab-badge { font-size: 10px; font-weight: 700; padding: 2px 6px; border-radius: 10px; background: rgba(0, 0, 0, 0.06); }
    .nav-tab-btn.active .tab-badge { background: rgba(255, 255, 255, 0.25); color: #fff; }

    .tab-panel { display: none; animation: fadeInTab .25s ease-out; }
    .tab-panel.active { display: flex; flex-direction: column; gap: 24px; }

    @keyframes fadeInTab {
        from { opacity: 0; transform: translateY(6px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .action-card {
        background: #fff; border: 1px solid var(--border); border-radius: var(--rl); padding: 20px;
        cursor: pointer; transition: all .2s ease; display: flex; align-items: center; gap: 16px; text-align: left;
    }
    .action-card:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(0, 0, 0, 0.06); border-color: #cbd5e1; }

    .action-icon {
        width: 48px; height: 48px; border-radius: 14px; display: flex; align-items: center;
        justify-content: center; font-size: 22px; flex-shrink: 0;
    }

    .booking-card {
        background: #fff; border: 1px solid var(--border); border-radius: var(--rl); padding: 18px 20px;
        display: flex; flex-direction: column; gap: 14px; transition: .2s;
    }
    .booking-card:hover { border-color: #cbd5e1; }

    .booking-header {
        display: flex; align-items: center; justify-content: space-between; gap: 12px;
        border-bottom: 1px solid #f1f5f9; padding-bottom: 12px;
    }

    .queue-pill {
        background: var(--primary-light); color: var(--primary); font-weight: 700; font-size: 13px;
        padding: 4px 10px; border-radius: 8px; letter-spacing: 0.5px;
    }

    .booking-body { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; }

    .booking-meta-label {
        font-size: 11px; color: var(--muted); text-transform: uppercase; font-weight: 700;
        letter-spacing: 0.5px; margin-bottom: 3px;
    }
    .booking-meta-val { font-size: 13.5px; font-weight: 600; color: var(--heading); }
    .booking-meta-sub { font-size: 12px; color: var(--muted); margin-top: 2px; font-weight: 400; }
    .booking-meta-none { font-size: 13.5px; color: var(--muted); font-weight: 500; }

    .booking-actions {
        display: flex; align-items: center; gap: 8px; flex-wrap: wrap;
        border-top: 1px solid #f1f5f9; padding-top: 12px;
    }

    .btn-action-sm {
        padding: 6px 12px; font-size: 12px; font-weight: 600; border-radius: 6px;
        border: 1px solid transparent; cursor: pointer; transition: .15s; text-decoration: none;
        display: inline-flex; align-items: center; gap: 5px;
    }
    .btn-confirm { background: #ecfdf5; color: #047857; border-color: #a7f3d0; }
    .btn-confirm:hover { background: #d1fae5; }
    .btn-serve { background: #eff6ff; color: #1d4ed8; border-color: #bfdbfe; }
    .btn-serve:hover { background: #dbeafe; }
    .btn-finish { background: #f5f3ff; color: #6d28d9; border-color: #ddd6fe; }
    .btn-finish:hover { background: #ede9fe; }
    .btn-reject { background: #fff1f2; color: #be123c; border-color: #fecdd3; }
    .btn-reject:hover { background: #ffe4e6; }

    .filter-group { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 14px; }
    .filter-btn {
        padding: 6px 14px; font-size: 12.5px; font-weight: 600; border-radius: 20px;
        border: 1px solid var(--border); background: #fff; color: var(--body); cursor: pointer; transition: .2s;
        text-decoration: none; display: inline-block;
    }
    .filter-btn.active { background: var(--heading); color: #fff; border-color: var(--heading); }

    /* Pendapatan */
    .rev-card { display: flex; flex-direction: column; gap: 4px; border-left: 4px solid #2E9E6B; }
    .rev-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; }
    .rev-value { font-size: 34px; font-weight: 800; color: var(--heading); margin-top: 10px; line-height: 1.1; }
    .rev-sub { font-size: 13px; color: var(--muted); margin-top: 6px; }
    .rev-note { font-size: 11.5px; color: var(--muted); margin-top: 10px; line-height: 1.4; }

    .modal-overlay {
        position: fixed; inset: 0; background: rgba(15, 23, 42, 0.45); backdrop-filter: blur(4px);
        z-index: 999; display: none; align-items: center; justify-content: center; padding: 20px;
    }
    .modal-overlay.open { display: flex; }
    .modal-box {
        background: #fff; border-radius: var(--rl); width: 100%; max-width: 480px; max-height: 85vh;
        overflow-y: auto; padding: 24px; box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
    }
</style>

@if (!$activeMitra)
    <div class="card" style="text-align: center; padding: 60px 24px; max-width: 680px; margin: 40px auto;">
        <div style="width: 72px; height: 72px; margin: 0 auto 20px; border-radius: 20px; background: #f1f5f9; display: flex; align-items: center; justify-content: center; font-size: 36px;">
            🏪
        </div>
        <h2 style="font-size: 22px; font-weight: 700; color: var(--heading); margin-bottom: 8px;">
            Fitur Kemitraan PawKu
        </h2>
        <p style="font-size: 14px; color: var(--body); line-height: 1.6; margin-bottom: 24px;">
            Akun Anda saat ini belum memiliki unit mitra yang terdaftar. Fitur dashboard mitra diperuntukkan bagi pemilik kucing yang memiliki unit usaha petshop, klinik hewan, hotel kucing, atau salon grooming yang telah diverifikasi oleh admin.
        </p>

        <div style="background: var(--bg); border: 1px solid var(--border); border-radius: var(--r); padding: 16px 20px; text-align: left; margin-bottom: 24px;">
            <div style="font-weight: 700; font-size: 13px; color: var(--heading); margin-bottom: 6px;">Cara Menjadi Mitra PawKu:</div>
            <ul style="font-size: 13px; color: var(--body); padding-left: 20px; line-height: 1.6;">
                <li>Ajukan permohonan pendaftaran mitra kepada administrator PawKu.</li>
                <li>Admin akan meninjau kelayakan dan menerbitkan persetujuan.</li>
                <li>Setelah disetujui, dashboard mitra akan otomatis aktif dan dapat dikelola langsung dari menu ini.</li>
            </ul>
        </div>

        <a href="{{ route('owner.dashboard') }}" class="btn-logout" style="background: var(--primary); color: #fff; border: none; text-decoration: none; padding: 10px 24px; border-radius: var(--r); display: inline-block;">
            Kembali ke Dashboard Utama
        </a>
    </div>
@else
@php
    $typeMeta = [
        'PAW_HEALTH' => ['label' => 'Paw Health (Klinik Hewan)', 'class' => 'type-paw-health', 'dot' => '#0284c7', 'icon' => '🏥'],
        'PAW_GROOMING' => ['label' => 'Paw Grooming (Salon Kucing)', 'class' => 'type-paw-grooming', 'dot' => '#9333ea', 'icon' => '✂️'],
        'PAW_HOTEL' => ['label' => 'Paw Hotel (Penitipan)', 'class' => 'type-paw-hotel', 'dot' => '#d97706', 'icon' => '🏨'],
        'PAW_SHOP' => ['label' => 'Paw Shop (Toko Petshop)', 'class' => 'type-paw-shop', 'dot' => '#16a34a', 'icon' => '🏪'],
    ];
    $metaOf = fn($m) => $typeMeta[strtoupper($m->mitra_type ?? 'PAW_SHOP')] ?? $typeMeta['PAW_SHOP'];
    $currentType = $metaOf($activeMitra);

    $statusLabel = ['approved' => 'Disetujui', 'pending' => 'Menunggu', 'rejected' => 'Ditolak'];
    $statusClass = ['approved' => 'p-approved', 'pending' => 'p-pending', 'rejected' => 'p-rejected'];

    $bStatusMap = [
        'menunggu' => ['Menunggu', 'p-pending'],
        'dikonfirmasi' => ['Dikonfirmasi', 'p-approved'],
        'dilayani' => ['Sedang Dilayani', 'p-serving'],
        'selesai' => ['Selesai', 'p-approved'],
        'ditolak' => ['Ditolak', 'p-rejected'],
        'dibatalkan' => ['Dibatalkan', 'p-rejected'],
        'kedaluwarsa' => ['Kedaluwarsa', 'p-expired'],
    ];

    // [status tujuan, class tombol, label, teks konfirmasi]
    // Sama dengan aturan database: dikonfirmasi harus lewat "dilayani" dulu sebelum selesai.
    $actionMap = [
        'menunggu' => [
            ['dikonfirmasi', 'btn-confirm', '✓ Konfirmasi', null],
            ['ditolak', 'btn-reject', '✕ Tolak', 'Tolak booking ini?'],
        ],
        'dikonfirmasi' => [
            ['dilayani', 'btn-serve', '🐾 Mulai Layani', null],
            ['ditolak', 'btn-reject', '✕ Tolak', 'Tolak booking ini?'],
        ],
        'dilayani' => [
            ['selesai', 'btn-finish', '✓ Selesaikan Layanan', null],
        ],
    ];

    $bkDate = fn($bk) => $bk->slot_date
        ?? \Carbon\Carbon::parse($bk->created_at)->timezone('Asia/Jakarta')->toDateString();

    // Nomor lokal 08xx -> format internasional 628xx untuk wa.me
    $waNumber = function (?string $phone) {
        $d = preg_replace('/\D/', '', (string) $phone);
        if ($d !== '' && str_starts_with($d, '0')) {
            $d = '62' . substr($d, 1);
        }

        return $d;
    };

    $rupiah = fn($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');

    // Nama tampil: nama lengkap, bila kosong pakai username, bila kosong null
    $personName = function (?string $name, ?string $username): ?string {
        $n = trim((string) $name);
        if ($n !== '') {
            return $n;
        }
        $u = trim((string) $username);

        return $u !== '' ? $u : null;
    };

    // "Diterima oleh" hanya relevan setelah booking diterima
    $acceptedStatuses = ['dikonfirmasi', 'dilayani', 'selesai'];

    $tabs = ['beranda', 'booking', 'layanan', 'member', 'profil'];

    // ===== Tim klinik (khusus PAW_HEALTH) =====
    $isHealthMitra = strtoupper($activeMitra->mitra_type ?? '') === 'PAW_HEALTH';
    $members = $members ?? collect();
    $memberRoleLabel = ['admin_klinik' => 'Admin Klinik', 'dokter' => 'Dokter Hewan'];
    $verifLabel = [
        'pending'  => ['Menunggu Verifikasi', 'p-pending'],
        'verified' => ['Terverifikasi', 'p-approved'],
        'rejected' => ['Ditolak', 'p-rejected'],
    ];
    // Error pembuatan member (dibedakan dari error profil lewat old('member_role'))
    $memberFormFailed = $isHealthMitra && $errors->any() && old('member_role');
@endphp

@if (session('success'))
    <div class="flash flash-ok">✅ {{ session('success') }}</div>
@endif
@if (session('error'))
    <div class="alert alert-err" style="margin-top: 14px;">⚠️ {{ session('error') }}</div>
@endif

{{-- Context Bar --}}
<div class="mitra-context-bar" style="margin-top: 14px;">
    <div class="mitra-info-cluster">
        <div class="mitra-dot" style="background-color: {{ $currentType['dot'] }};"></div>
        <div>
            <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                <span class="mitra-name">{{ $activeMitra->name }}</span>
                <span class="mitra-type-badge {{ $currentType['class'] }}">
                    {{ $currentType['icon'] }} {{ $currentType['label'] }}
                </span>
                <span class="pill p-approved" style="font-size: 10.5px;">Disetujui</span>
            </div>
            @if (!empty($activeMitra->address))
                <div style="font-size: 12px; color: var(--muted); margin-top: 2px;">📍 {{ $activeMitra->address }}</div>
            @endif
        </div>
    </div>

    @if ($userMitras->count() > 1)
        <button type="button" class="btn-switch-mitra" onclick="openMitraSwitcher()">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width: 16px; height: 16px;">
                <path d="m16 3 4 4-4 4" /><path d="M20 7H4" /><path d="m8 21-4-4 4-4" /><path d="M4 17h16" />
            </svg>
            <span>Ganti Mitra ({{ $userMitras->count() }})</span>
        </button>
    @endif
</div>

{{-- Floating Nav --}}
<div class="floating-nav-wrapper">
    <div class="mitra-floating-nav">
        <button type="button" data-tab="beranda" class="nav-tab-btn {{ $currentTab === 'beranda' ? 'active' : '' }}" onclick="switchMitraTab('beranda')">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <rect x="3" y="3" width="7" height="7" /><rect x="14" y="3" width="7" height="7" />
                <rect x="14" y="14" width="7" height="7" /><rect x="3" y="14" width="7" height="7" />
            </svg>
            <span>Beranda</span>
        </button>
        <button type="button" data-tab="booking" class="nav-tab-btn {{ $currentTab === 'booking' ? 'active' : '' }}" onclick="switchMitraTab('booking')">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <polyline points="22 12 16 12 14 15 10 15 8 12 2 12" />
                <path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z" />
            </svg>
            <span>Booking</span>
            @if ($stats['pending_bookings'] > 0)
                <span class="tab-badge">{{ $stats['pending_bookings'] }}</span>
            @endif
        </button>
        <button type="button" data-tab="layanan" class="nav-tab-btn {{ $currentTab === 'layanan' ? 'active' : '' }}" onclick="switchMitraTab('layanan')">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="6" cy="6" r="3" /><circle cx="6" cy="18" r="3" />
                <line x1="20" y1="4" x2="8.12" y2="15.88" /><line x1="14.47" y1="14.48" x2="20" y2="20" />
                <line x1="8.12" y1="8.12" x2="12" y2="12" />
            </svg>
            <span>Layanan</span>
            <span class="tab-badge">{{ $stats['services_count'] }}</span>
        </button>
        @if ($isHealthMitra)
            <button type="button" data-tab="member" class="nav-tab-btn {{ $currentTab === 'member' ? 'active' : '' }}" onclick="switchMitraTab('member')">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" /><circle cx="9" cy="7" r="4" />
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87" /><path d="M16 3.13a4 4 0 0 1 0 7.75" />
                </svg>
                <span>Tim</span>
                <span class="tab-badge">{{ $members->count() }}</span>
            </button>
        @endif
        <button type="button" data-tab="profil" class="nav-tab-btn {{ $currentTab === 'profil' ? 'active' : '' }}" onclick="switchMitraTab('profil')">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2" /><circle cx="12" cy="7" r="4" />
            </svg>
            <span>Profil</span>
        </button>
    </div>
</div>

{{-- TAB 1: BERANDA --}}
<div id="panel-beranda" class="tab-panel {{ $currentTab === 'beranda' ? 'active' : '' }}">
    {{-- Pendapatan + filter periode --}}
    <section>
        <div class="group-title">Pendapatan</div>
        <div class="card rev-card">
            <div class="rev-head">
                <div>
                    <div class="stat-label">Total Pendapatan · {{ $stats['revenue']['label'] }}</div>
                    <div class="rev-value">{{ $rupiah($stats['revenue']['total']) }}</div>
                    <div class="rev-sub">dari {{ number_format($stats['revenue']['count']) }} booking selesai</div>
                </div>
                <div class="stat-icon i-green">💰</div>
            </div>

            <div class="filter-group" style="margin: 14px 0 0;">
                @foreach ($periods as $pKey => $pLabel)
                    <a href="{{ route('owner.mitra.dashboard.unit', ['mitra' => $mitraId, 'tab' => 'beranda', 'periode' => $pKey]) }}"
                        class="filter-btn {{ $stats['revenue']['key'] === $pKey ? 'active' : '' }}">{{ $pLabel }}</a>
                @endforeach
            </div>

            <div class="rev-note">
                Hanya booking berstatus selesai, dihitung dari harga saat booking dibuat dan tanggal booking selesai.
                @if (strtoupper($activeMitra->mitra_type ?? '') === 'PAW_HOTEL')
                    Hotel dihitung harga per malam × jumlah malam.
                @endif
            </div>
        </div>
    </section>

    <section>
        <div class="group-title">Ringkasan Operasional</div>
        <div class="grid g4">
            <div class="card stat">
                <div class="stat-top"><span class="stat-label">Total Booking Masuk</span><div class="stat-icon i-blue">📅</div></div>
                <div class="stat-value">{{ number_format($stats['total_bookings']) }}</div>
            </div>
            <div class="card stat">
                <div class="stat-top"><span class="stat-label">Booking Hari Ini</span><div class="stat-icon i-gold">📋</div></div>
                <div class="stat-value">{{ number_format($stats['today_bookings']) }}</div>
            </div>
            <div class="card stat">
                <div class="stat-top"><span class="stat-label">Katalog Layanan Aktif</span><div class="stat-icon i-green">🛁</div></div>
                <div class="stat-value">{{ number_format($stats['services_count']) }}</div>
            </div>
            <div class="card stat">
                <div class="stat-top"><span class="stat-label">Rating &amp; Ulasan</span><div class="stat-icon i-gold">⭐</div></div>
                <div class="stat-value" style="font-size: 24px;">
                    @if ($stats['total_reviews'] > 0)
                        {{ $stats['avg_rating'] }}
                        <span style="font-size: 13px; font-weight: 500; color: var(--muted);">({{ $stats['total_reviews'] }} ulasan)</span>
                    @else
                        <span style="font-size: 16px; font-weight: 600; color: var(--muted);">-</span>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <section>
        <div class="group-title">Aksi Cepat</div>
        <div class="grid g3">
            <div class="action-card" onclick="switchMitraTab('booking')">
                <div class="action-icon" style="background: #e0f2fe; color: #0284c7;">📥</div>
                <div>
                    <div style="font-weight: 700; color: var(--heading); font-size: 14.5px;">Buka Booking Masuk</div>
                    <div style="font-size: 12px; color: var(--muted); margin-top: 3px;">Lihat antrean dan respon reservasi pelanggan</div>
                </div>
            </div>
            <div class="action-card" onclick="switchMitraTab('layanan')">
                <div class="action-icon" style="background: #dcfce7; color: #16a34a;">✂️</div>
                <div>
                    <div style="font-weight: 700; color: var(--heading); font-size: 14.5px;">Kelola Layanan</div>
                    <div style="font-size: 12px; color: var(--muted); margin-top: 3px;">Periksa daftar layanan, tarif harga &amp; kuota</div>
                </div>
            </div>
            @if ($isHealthMitra)
                <div class="action-card" onclick="switchMitraTab('member')">
                    <div class="action-icon" style="background: #e0f2fe; color: #0284c7;">👥</div>
                    <div>
                        <div style="font-weight: 700; color: var(--heading); font-size: 14.5px;">Kelola Tim Klinik</div>
                        <div style="font-size: 12px; color: var(--muted); margin-top: 3px;">Buat akun admin klinik &amp; dokter hewan</div>
                    </div>
                </div>
            @endif
            <div class="action-card" onclick="switchMitraTab('profil')">
                <div class="action-icon" style="background: #f3e8ff; color: #9333ea;">🏪</div>
                <div>
                    <div style="font-weight: 700; color: var(--heading); font-size: 14.5px;">Profil &amp; Jam Buka</div>
                    <div style="font-size: 12px; color: var(--muted); margin-top: 3px;">Lihat jam operasional dan ketentuan petshop</div>
                </div>
            </div>
        </div>
    </section>

    <section>
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;">
            <div class="group-title" style="margin-bottom: 0;">Booking Terbaru</div>
            <button type="button" onclick="switchMitraTab('booking')" style="background: none; border: none; color: var(--primary); font-size: 12.5px; font-weight: 600; cursor: pointer;">
                Lihat Semua ({{ $bookings->count() }}) &rarr;
            </button>
        </div>

        @if ($bookings->isEmpty())
            <div class="card" style="text-align: center; padding: 36px 20px; color: var(--muted);">
                <div style="font-size: 32px; margin-bottom: 8px;">📭</div>
                <p style="font-weight: 600;">Belum ada booking masuk untuk unit mitra ini.</p>
            </div>
        @else
            <div style="display: flex; flex-direction: column; gap: 12px;">
                @foreach ($bookings->take(3) as $bk)
                    @php
                        [$bsLabel, $bsClass] = $bStatusMap[$bk->status] ?? [ucfirst((string) $bk->status), 'p-expired'];
                        $doctorName = $personName($bk->doctor_name ?? null, $bk->doctor_username ?? null);
                        $acceptedBy = $personName($bk->confirmed_by_name ?? null, $bk->confirmed_by_username ?? null);
                    @endphp
                    <div class="booking-card">
                        <div class="booking-header">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <span class="queue-pill">#{{ str_pad($bk->queue_number ?? $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                <div>
                                    <div style="font-weight: 700; font-size: 14px; color: var(--heading);">{{ $bk->cat_name ?? 'Kucing Pelanggan' }}</div>
                                    <div style="font-size: 12px; color: var(--muted);">Pemilik: {{ $bk->customer_name ?? $bk->customer_username ?? 'Pelanggan' }}</div>
                                </div>
                            </div>
                            <span class="pill {{ $bsClass }}">{{ $bsLabel }}</span>
                        </div>
                        <div class="booking-body">
                            <div>
                                <div class="booking-meta-label">Layanan</div>
                                <div class="booking-meta-val">{{ $bk->service_name ?? 'Layanan Mitra' }}</div>
                            </div>
                            <div>
                                <div class="booking-meta-label">Jadwal / Waktu</div>
                                <div class="booking-meta-val">
                                    {{ $bkDate($bk) }}
                                    @if (!empty($bk->slot_start_time))
                                        • {{ substr($bk->slot_start_time, 0, 5) }}
                                    @endif
                                </div>
                            </div>
                            <div>
                                <div class="booking-meta-label">Total Biaya</div>
                                <div class="booking-meta-val" style="color: var(--primary);">
                                    {{ $rupiah($bk->total_price ?? 0) }}
                                </div>
                                @if ((int) ($bk->nights ?? 1) > 1)
                                    <div class="booking-meta-sub">{{ (int) $bk->nights }} malam × {{ $rupiah($bk->service_price ?? 0) }}</div>
                                @endif
                            </div>
                            @if ($isHealthMitra)
                                <div>
                                    <div class="booking-meta-label">Dokter</div>
                                    @if ($doctorName)
                                        <div class="booking-meta-val">🩺 {{ $doctorName }}</div>
                                    @else
                                        <div class="booking-meta-none">Belum dipilih</div>
                                    @endif
                                </div>
                            @endif
                            @if (in_array($bk->status, $acceptedStatuses, true))
                                <div>
                                    <div class="booking-meta-label">Diterima oleh</div>
                                    @if ($acceptedBy)
                                        <div class="booking-meta-val">{{ $acceptedBy }}</div>
                                        @if (!empty($bk->confirmed_at))
                                            <div class="booking-meta-sub">{{ \Carbon\Carbon::parse($bk->confirmed_at)->timezone('Asia/Jakarta')->format('d M Y H:i') }}</div>
                                        @endif
                                    @else
                                        <div class="booking-meta-none">-</div>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</div>

{{-- TAB 2: BOOKING --}}
<div id="panel-booking" class="tab-panel {{ $currentTab === 'booking' ? 'active' : '' }}">
    <section>
        <div style="margin-bottom: 14px;">
            <h2 style="font-size: 18px; font-weight: 700; color: var(--heading);">Kelola Reservasi &amp; Antrean Booking</h2>
            <p style="font-size: 13px; color: var(--muted);">
                @if ($isHealthMitra)
                    Daftar seluruh pesanan klinik. Booking diproses oleh admin klinik, Anda memantau di sini.
                @else
                    Daftar seluruh pesanan dan antrean masuk dari pemilik kucing.
                @endif
            </p>
        </div>

        <div class="filter-group">
            <button type="button" class="filter-btn active" onclick="filterBookings('all', this)">Semua ({{ $bookings->count() }})</button>
            <button type="button" class="filter-btn" onclick="filterBookings('menunggu', this)">Menunggu ({{ $bookings->where('status', 'menunggu')->count() }})</button>
            <button type="button" class="filter-btn" onclick="filterBookings('dikonfirmasi', this)">Dikonfirmasi ({{ $bookings->where('status', 'dikonfirmasi')->count() }})</button>
            <button type="button" class="filter-btn" onclick="filterBookings('dilayani', this)">Sedang Dilayani ({{ $bookings->where('status', 'dilayani')->count() }})</button>
            <button type="button" class="filter-btn" onclick="filterBookings('selesai', this)">Selesai ({{ $bookings->where('status', 'selesai')->count() }})</button>
            <button type="button" class="filter-btn" onclick="filterBookings('batal_tolak', this)">Ditolak / Batal ({{ $bookings->whereIn('status', ['ditolak', 'dibatalkan'])->count() }})</button>
            <button type="button" class="filter-btn" onclick="filterBookings('kedaluwarsa', this)">Kedaluwarsa ({{ $bookings->where('status', 'kedaluwarsa')->count() }})</button>
        </div>

        @if ($bookings->isEmpty())
            <div class="card" style="text-align: center; padding: 48px 20px; color: var(--muted);">
                <div style="font-size: 40px; margin-bottom: 10px;">📭</div>
                <h3 style="font-size: 16px; font-weight: 700; color: var(--heading); margin-bottom: 4px;">Belum Ada Booking</h3>
                <p style="font-size: 13px;">Belum ada pesanan masuk untuk petshop ini.</p>
            </div>
        @else
            <div id="booking-items-container" style="display: flex; flex-direction: column; gap: 14px;">
                @foreach ($bookings as $bk)
                    @php
                        [$bsLabel, $bsClass] = $bStatusMap[$bk->status] ?? [ucfirst((string) $bk->status), 'p-expired'];
                        $wa = $waNumber($bk->customer_phone ?? null);
                        $doctorName = $personName($bk->doctor_name ?? null, $bk->doctor_username ?? null);
                        $acceptedBy = $personName($bk->confirmed_by_name ?? null, $bk->confirmed_by_username ?? null);
                    @endphp
                    <div class="booking-card booking-item-row" data-status="{{ $bk->status }}">
                        <div class="booking-header">
                            <div style="display: flex; align-items: center; gap: 12px;">
                                <span class="queue-pill">#{{ str_pad($bk->queue_number ?? $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                                <div>
                                    <div style="font-weight: 700; font-size: 15px; color: var(--heading);">
                                        {{ $bk->cat_name ?? 'Kucing Pelanggan' }}
                                        @if (!empty($bk->cat_breed))
                                            <span style="font-size: 12px; font-weight: 500; color: var(--muted);">({{ $bk->cat_breed }})</span>
                                        @endif
                                    </div>
                                    <div style="font-size: 12.5px; color: var(--body); margin-top: 2px;">
                                        Pemilik: <strong>{{ $bk->customer_name ?? $bk->customer_username ?? 'Pelanggan' }}</strong>
                                        @if ($wa !== '')
                                            • <a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener" style="color: var(--primary); text-decoration: none;">📱 {{ $bk->customer_phone }}</a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <span class="pill {{ $bsClass }}">{{ $bsLabel }}</span>
                        </div>

                        <div class="booking-body">
                            <div>
                                <div class="booking-meta-label">Layanan Dipesan</div>
                                <div class="booking-meta-val">{{ $bk->service_name ?? 'Layanan' }}</div>
                                <div style="font-size: 12px; color: var(--primary); font-weight: 700; margin-top: 2px;">
                                    {{ $rupiah($bk->total_price ?? 0) }}
                                </div>
                                @if ((int) ($bk->nights ?? 1) > 1)
                                    <div class="booking-meta-sub">{{ (int) $bk->nights }} malam × {{ $rupiah($bk->service_price ?? 0) }}</div>
                                @endif
                            </div>
                            <div>
                                <div class="booking-meta-label">Waktu Booking / Slot</div>
                                <div class="booking-meta-val">{{ $bkDate($bk) }}</div>
                                @if (!empty($bk->slot_start_time))
                                    <div style="font-size: 12px; color: var(--muted); margin-top: 2px;">
                                        ⏰ {{ substr($bk->slot_start_time, 0, 5) }} - {{ substr($bk->slot_end_time ?? '', 0, 5) }}
                                    </div>
                                @elseif (!empty($bk->check_in_at))
                                    <div style="font-size: 12px; color: var(--muted); margin-top: 2px;">
                                        Check-in: {{ \Carbon\Carbon::parse($bk->check_in_at)->timezone('Asia/Jakarta')->format('d M H:i') }}
                                    </div>
                                @endif
                            </div>
                            @if ($isHealthMitra)
                                <div>
                                    <div class="booking-meta-label">Dokter yang Melayani</div>
                                    @if ($doctorName)
                                        <div class="booking-meta-val">🩺 {{ $doctorName }}</div>
                                    @else
                                        <div class="booking-meta-none">Belum dipilih</div>
                                    @endif
                                </div>
                            @endif
                            @if (in_array($bk->status, $acceptedStatuses, true))
                                <div>
                                    <div class="booking-meta-label">Diterima oleh</div>
                                    @if ($acceptedBy)
                                        <div class="booking-meta-val">{{ $acceptedBy }}</div>
                                        @if (!empty($bk->confirmed_at))
                                            <div class="booking-meta-sub">{{ \Carbon\Carbon::parse($bk->confirmed_at)->timezone('Asia/Jakarta')->format('d M Y H:i') }}</div>
                                        @endif
                                    @else
                                        <div class="booking-meta-none">-</div>
                                    @endif
                                </div>
                            @endif
                            @if (!empty($bk->notes))
                                <div style="grid-column: 1 / -1;">
                                    <div class="booking-meta-label">Catatan Pelanggan</div>
                                    <div style="font-size: 13px; color: var(--body); background: var(--bg); padding: 8px 12px; border-radius: 6px;">
                                        "{{ $bk->notes }}"
                                    </div>
                                </div>
                            @endif
                        </div>

                        <div class="booking-actions">
                            @if ($isHealthMitra)
                                <span style="font-size: 12px; color: var(--muted); font-style: italic;">Booking klinik diproses oleh admin klinik. Anda memantau di sini.</span>
                            @elseif (isset($actionMap[$bk->status]))
                                <span style="font-size: 12px; color: var(--muted); font-weight: 600; margin-right: 4px;">Ubah Status:</span>
                                @foreach ($actionMap[$bk->status] as [$toStatus, $btnClass, $btnLabel, $confirmText])
                                    <form action="{{ route('owner.mitra.booking.status', ['mitra' => $mitraId, 'booking' => $bk->id]) }}" method="POST" style="display:inline;">
                                        @csrf
                                        <input type="hidden" name="status" value="{{ $toStatus }}">
                                        <button type="submit" class="btn-action-sm {{ $btnClass }}"
                                            @if ($confirmText) onclick="return confirm('{{ e($confirmText) }}')" @endif>
                                            {{ $btnLabel }}
                                        </button>
                                    </form>
                                @endforeach
                            @else
                                <span style="font-size: 12px; color: var(--muted); font-style: italic;">Booking telah {{ strtolower($bsLabel) }}.</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</div>

{{-- TAB 3: LAYANAN --}}
<div id="panel-layanan" class="tab-panel {{ $currentTab === 'layanan' ? 'active' : '' }}">
    <section>
        @php
            $mitraType = strtoupper($activeMitra->mitra_type ?? 'PAW_SHOP');
            $isHotel   = $mitraType === 'PAW_HOTEL';

            $typeAccent = [
                'PAW_HEALTH'   => ['color' => '#0284c7', 'soft' => '#e0f2fe', 'icon' => '🏥', 'label' => 'Klinik Hewan'],
                'PAW_GROOMING' => ['color' => '#9333ea', 'soft' => '#f3e8ff', 'icon' => '✂️', 'label' => 'Grooming'],
                'PAW_HOTEL'    => ['color' => '#d97706', 'soft' => '#fef3c7', 'icon' => '🏨', 'label' => 'Hotel'],
                'PAW_SHOP'     => ['color' => '#16a34a', 'soft' => '#dcfce7', 'icon' => '🏪', 'label' => 'Shop'],
            ];
            $accent = $typeAccent[$mitraType] ?? $typeAccent['PAW_SHOP'];

            $servicePresets = [
                'PAW_HEALTH'   => ['Konsultasi Umum', 'Vaksinasi', 'Sterilisasi', 'Pemeriksaan Gigi', 'Pemeriksaan Mata & Telinga', 'Rawat Inap', 'Operasi Minor', 'Cek Darah & Lab'],
                'PAW_GROOMING' => ['Grooming Basic', 'Grooming Full', 'Mandi + Blow', 'Potong Kuku', 'Bersihkan Telinga', 'Potong Bulu Wajah', 'Spa Kucing'],
                'PAW_HOTEL'    => ['Kamar Standard', 'Kamar Deluxe', 'Kamar VIP', 'Suite'],
                'PAW_SHOP'     => ['Konsultasi Nutrisi', 'Jasa Pengiriman', 'Paket Makanan Bulanan', 'Aksesoris Custom'],
            ];
            $presets = $servicePresets[$mitraType] ?? [];

            $roomClasses   = ['Standard', 'Deluxe', 'VIP', 'Executive', 'Suite'];
            $facilityPresets = ['AC', 'WiFi', 'CCTV', 'Tempat Tidur Khusus', 'Mainan', 'Litter Box Pribadi', 'Webcam Live', 'Makan 2x/hari', 'Makan 3x/hari', 'Vitamin Harian', 'Laporan Harian', 'Kipas Angin'];

            // Parse PostgreSQL array literal "{a,b}" → PHP array
            $parseFacilities = function ($raw): array {
                if (! $raw || $raw === '{}') {
                    return [];
                }
                $str = trim($raw, '{}');
                if ($str === '') {
                    return [];
                }
                // Handle quoted items
                preg_match_all('/"([^"\\\\]*(?:\\\\.[^"\\\\]*)*)"|([^,]+)/', $str, $m);
                $items = [];
                foreach ($m[0] as $i => $full) {
                    $items[] = $m[1][$i] !== '' ? $m[1][$i] : trim($m[2][$i] ?? $full);
                }

                return array_filter(array_map('trim', $items), fn ($v) => $v !== '');
            };
        @endphp

        {{-- Header row --}}
        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:20px;">
            <div>
                <h2 style="font-size:18px;font-weight:700;color:var(--heading);">
                    {{ $isHotel ? 'Tipe Kamar' : 'Katalog Layanan' }}
                </h2>
                <p style="font-size:13px;color:var(--muted);margin-top:2px;">
                    Tambah, edit, atau nonaktifkan layanan {{ $activeMitra->name }}.
                </p>
            </div>
            <button type="button" id="btn-add-service" onclick="openServiceModal()" style="display:inline-flex;align-items:center;gap:8px;padding:10px 18px;background:{{ $accent['color'] }};color:#fff;border:none;border-radius:10px;font-size:13.5px;font-weight:700;cursor:pointer;transition:.2s;box-shadow:0 4px 12px {{ $accent['color'] }}44;">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="width:16px;height:16px;"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Tambah {{ $isHotel ? 'Tipe Kamar' : 'Layanan' }}
            </button>
        </div>

        {{-- Service cards --}}
        @if ($services->isEmpty())
            <div class="card" style="text-align:center;padding:56px 20px;color:var(--muted);">
                <div style="font-size:44px;margin-bottom:12px;">{{ $accent['icon'] }}</div>
                <h3 style="font-size:16px;font-weight:700;color:var(--heading);margin-bottom:6px;">
                    Belum Ada {{ $isHotel ? 'Tipe Kamar' : 'Layanan' }} Terdaftar
                </h3>
                <p style="font-size:13px;margin-bottom:20px;">Klik tombol di atas untuk menambahkan layanan pertama.</p>
                <button type="button" onclick="openServiceModal()" style="padding:10px 22px;background:{{ $accent['color'] }};color:#fff;border:none;border-radius:10px;font-size:13.5px;font-weight:700;cursor:pointer;">
                    + Tambah Sekarang
                </button>
            </div>
        @else
            <div class="grid g3">
                @foreach ($services as $svc)
                    @php
                        $active = (bool) ($svc->is_active ?? true);
                        $svFacilities = $parseFacilities($svc->facilities ?? '{}');
                    @endphp
                    <div class="card" id="svc-card-{{ $svc->id }}" style="display:flex;flex-direction:column;justify-content:space-between;gap:14px;opacity:{{ $active ? '1' : '0.65' }};transition:.2s;">
                        <div>
                            <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:8px;margin-bottom:4px;">
                                <h3 style="font-size:15px;font-weight:700;color:var(--heading);">{{ $svc->name }}</h3>
                                <span class="pill {{ $active ? 'p-approved' : 'p-rejected' }}" style="font-size:10px;flex-shrink:0;">
                                    {{ $active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </div>

                            {{-- Room class badge --}}
                            @if (!empty($svc->room_class))
                                <div style="margin-bottom:6px;">
                                    <span style="font-size:11px;font-weight:700;padding:2px 8px;border-radius:6px;background:{{ $accent['soft'] }};color:{{ $accent['color'] }};">
                                        {{ $svc->room_class }}
                                    </span>
                                </div>
                            @endif

                            <div style="font-size:20px;font-weight:800;color:{{ $accent['color'] }};margin:8px 0 6px;">
                                Rp {{ number_format((float) ($svc->price ?? 0), 0, ',', '.') }}
                            </div>

                            @if (!empty($svc->duration_minutes))
                                <div style="font-size:12.5px;color:var(--muted);margin-bottom:3px;">⏱️ Durasi: <strong>{{ $svc->duration_minutes }} menit</strong></div>
                            @endif
                            @if (!empty($svc->capacity))
                                <div style="font-size:12.5px;color:var(--muted);margin-bottom:3px;">🏠 Kamar: <strong>{{ $svc->capacity }}</strong> × <strong>{{ $svc->cats_per_room ?? 1 }} kucing</strong></div>
                            @endif
                            @if (!empty($svc->checkin_time))
                                <div style="font-size:12.5px;color:var(--muted);margin-bottom:3px;">
                                    🕐 Check-in: <strong>{{ substr($svc->checkin_time, 0, 5) }}</strong>
                                    &nbsp;|&nbsp; Check-out: <strong>{{ substr($svc->checkout_time ?? '', 0, 5) }}</strong>
                                </div>
                            @endif
                            @if (!empty($svFacilities))
                                <div style="margin-top:8px;display:flex;flex-wrap:wrap;gap:4px;">
                                    @foreach (array_slice($svFacilities, 0, 5) as $fac)
                                        <span style="font-size:11px;padding:2px 7px;background:#f1f5f9;border-radius:5px;color:var(--body);">{{ $fac }}</span>
                                    @endforeach
                                    @if (count($svFacilities) > 5)
                                        <span style="font-size:11px;padding:2px 7px;background:#f1f5f9;border-radius:5px;color:var(--muted);">+{{ count($svFacilities) - 5 }} lagi</span>
                                    @endif
                                </div>
                            @endif
                        </div>

                        {{-- Actions --}}
                        <div style="display:flex;gap:6px;flex-wrap:wrap;border-top:1px solid #f1f5f9;padding-top:10px;">
                            <button type="button"
                                onclick="openServiceModal({{ json_encode(['id'=>$svc->id,'name'=>$svc->name,'price'=>(int)$svc->price,'duration_minutes'=>$svc->duration_minutes,'capacity'=>$svc->capacity,'cats_per_room'=>$svc->cats_per_room,'room_class'=>$svc->room_class,'facilities'=>$svFacilities,'checkin_time'=>substr((string)($svc->checkin_time??''),0,5),'checkout_time'=>substr((string)($svc->checkout_time??''),0,5)]) }})"
                                class="btn-action-sm btn-serve">✏️ Edit</button>

                            <form action="{{ route('owner.mitra.service.toggle', ['mitra' => $mitraId, 'service' => $svc->id]) }}" method="POST" style="display:inline;">
                                @csrf @method('PATCH')
                                <button type="submit" class="btn-action-sm {{ $active ? 'btn-finish' : 'btn-confirm' }}">
                                    {{ $active ? '⏸ Nonaktifkan' : '▶ Aktifkan' }}
                                </button>
                            </form>

                            <form action="{{ route('owner.mitra.service.destroy', ['mitra' => $mitraId, 'service' => $svc->id]) }}" method="POST" style="display:inline;" onsubmit="return confirm('Hapus layanan \"{{ addslashes($svc->name) }}\"? Tindakan ini tidak dapat dibatalkan.')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn-action-sm btn-reject">🗑 Hapus</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</div>

{{-- ====== MODAL TAMBAH / EDIT LAYANAN ====== --}}
<div id="service-modal" class="modal-overlay" onclick="closeServiceModal()">
    <div class="modal-box" style="max-width:560px;max-height:92vh;" onclick="event.stopPropagation()">

        {{-- Modal header --}}
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;">
            <div style="display:flex;align-items:center;gap:12px;">
                <div id="svc-modal-icon" style="width:44px;height:44px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:20px;background:{{ $accent['soft'] }};flex-shrink:0;">
                    {{ $accent['icon'] }}
                </div>
                <div>
                    <h3 id="svc-modal-title" style="font-size:16px;font-weight:700;color:var(--heading);">Tambah Layanan</h3>
                    <p style="font-size:12px;color:var(--muted);">Isi detail layanan di bawah ini</p>
                </div>
            </div>
            <button type="button" onclick="closeServiceModal()" style="background:none;border:none;font-size:20px;color:var(--muted);cursor:pointer;line-height:1;">✕</button>
        </div>

        {{-- Form --}}
        <form id="svc-modal-form" method="POST" action="{{ route('owner.mitra.service.store', $mitraId) }}">
            @csrf
            <input type="hidden" id="svc-form-method" name="_method" value="">

            <div style="display:flex;flex-direction:column;gap:16px;">

                {{-- Nama layanan --}}
                <div>
                    <label class="svc-label">{{ $isHotel ? 'Tipe Kamar' : 'Nama Layanan' }}</label>
                    <select id="svc-preset-select" name="_preset" onchange="handlePresetChange(this.value)" style="width:100%;padding:10px 12px;border:1px solid var(--border);border-radius:8px;font-size:13.5px;color:var(--heading);background:#fff;margin-bottom:8px;">
                        <option value="">— Pilih {{ $isHotel ? 'tipe' : 'jenis' }} layanan —</option>
                        @foreach ($presets as $p)
                            <option value="{{ $p }}">{{ $p }}</option>
                        @endforeach
                        <option value="__manual__">Lainnya (isi manual)</option>
                    </select>
                    <input type="text" id="svc-name-manual" name="name" placeholder="{{ $isHotel ? 'Misal: Suite Premium' : 'Nama layanan lainnya...' }}"
                        style="width:100%;padding:10px 12px;border:1px solid var(--border);border-radius:8px;font-size:13.5px;display:none;box-sizing:border-box;">
                </div>

                {{-- Harga --}}
                <div>
                    <label class="svc-label">{{ $isHotel ? 'Harga per Kucing per Malam (Rp)' : 'Harga per Kucing (Rp)' }}</label>
                    <input type="number" id="svc-price" name="price" min="1" placeholder="Misal: 80000" required
                        style="width:100%;padding:10px 12px;border:1px solid var(--border);border-radius:8px;font-size:13.5px;box-sizing:border-box;">
                </div>

                @if (!$isHotel)
                    {{-- Durasi --}}
                    <div>
                        <label class="svc-label">Durasi Layanan (menit, opsional)</label>
                        <input type="number" id="svc-duration" name="duration_minutes" min="1" max="1440" placeholder="Misal: 60"
                            style="width:100%;padding:10px 12px;border:1px solid var(--border);border-radius:8px;font-size:13.5px;box-sizing:border-box;">
                    </div>
                @endif

                @if ($isHotel)
                    {{-- Kapasitas kamar --}}
                    <div>
                        <label class="svc-label">Kapasitas Kamar</label>
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                            <div>
                                <div style="font-size:11.5px;color:var(--muted);margin-bottom:4px;">Jumlah kamar</div>
                                <div style="display:flex;align-items:center;gap:4px;">
                                    <button type="button" onclick="stepField('svc-capacity', -1, 1)" class="svc-step-btn">−</button>
                                    <input type="number" id="svc-capacity" name="capacity" value="1" min="1" max="50" style="width:52px;text-align:center;padding:8px 4px;border:1px solid var(--border);border-radius:8px;font-weight:700;font-size:14px;">
                                    <button type="button" onclick="stepField('svc-capacity', 1, 50)" class="svc-step-btn">+</button>
                                </div>
                            </div>
                            <div>
                                <div style="font-size:11.5px;color:var(--muted);margin-bottom:4px;">Kucing per kamar</div>
                                <div style="display:flex;align-items:center;gap:4px;">
                                    <button type="button" onclick="stepField('svc-cats-per-room', -1, 1)" class="svc-step-btn">−</button>
                                    <input type="number" id="svc-cats-per-room" name="cats_per_room" value="1" min="1" max="10" style="width:52px;text-align:center;padding:8px 4px;border:1px solid var(--border);border-radius:8px;font-weight:700;font-size:14px;">
                                    <button type="button" onclick="stepField('svc-cats-per-room', 1, 10)" class="svc-step-btn">+</button>
                                </div>
                            </div>
                        </div>
                        <div id="svc-capacity-summary" style="margin-top:8px;padding:10px 12px;background:{{ $accent['soft'] }};border-radius:8px;font-size:12.5px;font-weight:700;color:{{ $accent['color'] }};"></div>
                    </div>

                    {{-- Kelas kamar --}}
                    <div>
                        <label class="svc-label">Kelas Kamar (opsional)</label>
                        <div style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:8px;" id="room-class-chips">
                            @foreach ($roomClasses as $rc)
                                <button type="button" class="svc-chip" data-val="{{ $rc }}" onclick="toggleRoomClass('{{ $rc }}')">{{ $rc }}</button>
                            @endforeach
                            <button type="button" class="svc-chip" data-val="__manual__" onclick="toggleRoomClass('__manual__')">Lainnya</button>
                        </div>
                        <input type="hidden" id="svc-room-class" name="room_class" value="">
                        <input type="text" id="svc-room-class-manual" placeholder="Nama kelas kamar (maks 60 karakter)" maxlength="60"
                            style="width:100%;padding:10px 12px;border:1px solid var(--border);border-radius:8px;font-size:13.5px;display:none;box-sizing:border-box;">
                    </div>

                    {{-- Fasilitas --}}
                    <div>
                        <label class="svc-label">Fasilitas Kamar</label>
                        <div style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:10px;" id="facility-chips">
                            @foreach ($facilityPresets as $fac)
                                <button type="button" class="svc-chip" data-fac="{{ $fac }}" onclick="toggleFacility('{{ $fac }}')">{{ $fac }}</button>
                            @endforeach
                        </div>
                        <div id="custom-facility-tags" style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:8px;"></div>
                        <div style="display:flex;gap:8px;">
                            <input type="text" id="custom-facility-input" maxlength="40" placeholder="Fasilitas lain, maks 40 karakter"
                                style="flex:1;padding:8px 12px;border:1px solid var(--border);border-radius:8px;font-size:13px;" onkeydown="if(event.key==='Enter'){event.preventDefault();addCustomFacility();}">
                            <button type="button" onclick="addCustomFacility()" style="padding:8px 14px;background:{{ $accent['color'] }};color:#fff;border:none;border-radius:8px;font-weight:700;cursor:pointer;">+</button>
                        </div>
                        <div id="facility-hidden-inputs"></div>
                    </div>

                    {{-- Jam check-in / check-out --}}
                    <div>
                        <label class="svc-label">Jam Check-in & Check-out</label>
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                            <div>
                                <div style="font-size:11.5px;color:var(--muted);margin-bottom:4px;">Check-in</div>
                                <input type="time" id="svc-checkin" name="checkin_time" value="14:00"
                                    style="width:100%;padding:10px 12px;border:1px solid var(--border);border-radius:8px;font-size:14px;font-weight:700;box-sizing:border-box;">
                            </div>
                            <div>
                                <div style="font-size:11.5px;color:var(--muted);margin-bottom:4px;">Check-out</div>
                                <input type="time" id="svc-checkout" name="checkout_time" value="12:00"
                                    style="width:100%;padding:10px 12px;border:1px solid var(--border);border-radius:8px;font-size:14px;font-weight:700;box-sizing:border-box;">
                            </div>
                        </div>
                    </div>
                @endif

            </div>{{-- end fields --}}

            <div style="display:flex;gap:10px;margin-top:22px;">
                <button type="button" onclick="closeServiceModal()" style="flex:1;padding:11px;background:#f1f5f9;border:none;border-radius:10px;font-size:13.5px;font-weight:600;color:var(--body);cursor:pointer;">Batal</button>
                <button type="submit" id="svc-submit-btn" style="flex:2;padding:11px;background:{{ $accent['color'] }};color:#fff;border:none;border-radius:10px;font-size:13.5px;font-weight:700;cursor:pointer;transition:.2s;">
                    Simpan Layanan
                </button>
            </div>
        </form>
    </div>
</div>

<style>
    .svc-label { display:block; font-size:12px; font-weight:700; color:var(--muted); text-transform:uppercase; letter-spacing:.4px; margin-bottom:6px; }
    .svc-chip {
        padding:5px 12px; font-size:12.5px; font-weight:600; border-radius:20px; border:1.5px solid var(--border);
        background:#fff; color:var(--body); cursor:pointer; transition:.15s;
    }
    .svc-chip.active { background:{{ $accent['color'] }}; color:#fff; border-color:{{ $accent['color'] }}; }
    .svc-chip:hover:not(.active) { border-color:{{ $accent['color'] }}; color:{{ $accent['color'] }}; }

    .svc-step-btn {
        width:32px; height:32px; border-radius:8px; border:1px solid var(--border); background:#f8fafc;
        font-size:16px; font-weight:700; cursor:pointer; color:{{ $accent['color'] }}; line-height:1; flex-shrink:0;
        display:flex; align-items:center; justify-content:center; transition:.15s;
    }
    .svc-step-btn:hover { background:{{ $accent['soft'] }}; border-color:{{ $accent['color'] }}; }

    .custom-fac-tag {
        display:inline-flex; align-items:center; gap:5px; padding:3px 10px; background:{{ $accent['soft'] }};
        color:{{ $accent['color'] }}; border-radius:20px; font-size:12px; font-weight:700;
    }
    .custom-fac-tag button { background:none; border:none; cursor:pointer; color:{{ $accent['color'] }}; font-size:13px; line-height:1; padding:0; }
</style>

{{-- ============================================================= --}}
{{-- TAB: TIM KLINIK (khusus PAW_HEALTH)                           --}}
{{-- ============================================================= --}}
@if ($isHealthMitra)
<style>
    .mb-input { width:100%; padding:10px 12px; border:1px solid var(--border); border-radius:8px; font-size:13.5px; box-sizing:border-box; }
    .mb-input:focus { border-color:#0284c7; outline:none; }
    .mb-primary { padding:11px; background:#0284c7; color:#fff; border:none; border-radius:10px; font-size:13.5px; font-weight:700; cursor:pointer; }
    .mb-primary:hover { filter:brightness(.93); }
    .mb-cancel { padding:11px; background:#f1f5f9; border:none; border-radius:10px; font-size:13.5px; font-weight:600; color:var(--body); cursor:pointer; }

    .role-choice { display:grid; grid-template-columns:1fr 1fr; gap:10px; }
    .role-card {
        text-align:left; padding:12px 14px; border:2px solid var(--border); border-radius:12px;
        background:#fff; cursor:pointer; transition:.15s; font-family:inherit;
    }
    .role-card:hover { border-color:#7dd3fc; }
    .role-card.active { border-color:#0284c7; background:#f0f9ff; }
    .role-card .rc-title { font-size:14px; font-weight:700; color:var(--heading); }
    .role-card .rc-desc { font-size:11.5px; color:var(--muted); margin-top:3px; line-height:1.4; }
</style>

<div id="panel-member" class="tab-panel {{ $currentTab === 'member' ? 'active' : '' }}">
    @php
        $doctorRelations = $doctorRelations ?? collect();
        $verifiedDoctors = $verifiedDoctors ?? collect();
        $doctorQ = $doctorQ ?? '';
        $pendingApplications = $doctorRelations->where('membership_status', 'pending');
        $sentInvitations = $doctorRelations->where('membership_status', 'invited');
        $activeDoctors = $doctorRelations->where('membership_status', 'active');
    @endphp

    {{-- KEMITRAAN DOKTER HEWAN (Pengajuan Masuk, Undang Dokter Terverifikasi, Relasi Aktif) --}}
    <section style="margin-bottom:28px;">
        <div style="margin-bottom:14px;">
            <h2 style="font-size:18px;font-weight:700;color:var(--heading);">Kemitraan Dokter Hewan</h2>
            <p style="font-size:13px;color:var(--muted);margin-top:2px;">
                Kelola pengajuan bergabung dari dokter hewan, undang dokter terverifikasi PawKu, dan pantau status relasi dokter di {{ $activeMitra->name }}.
            </p>
        </div>

        {{-- Pengajuan Masuk dari Dokter --}}
        @if ($pendingApplications->isNotEmpty())
            <div class="card" style="padding:18px; margin-bottom:16px; border:1px solid #fde68a; background:#fffbeb;">
                <h3 style="font-size:15px; font-weight:700; color:#92400e; margin-bottom:12px;">
                    📥 Pengajuan Bergabung Masuk ({{ $pendingApplications->count() }})
                </h3>
                <div style="display:grid; gap:10px;">
                    @foreach ($pendingApplications as $app)
                        <div style="background:#fff; border:1px solid var(--border); border-radius:12px; padding:12px 14px; display:flex; justify-content:space-between; gap:12px; flex-wrap:wrap; align-items:center;">
                            <div>
                                <div style="font-weight:700; color:var(--heading);">{{ $app->display_name }}</div>
                                <div style="font-size:12.5px; color:var(--muted);">
                                    {{ $app->specialization ?: 'Dokter Hewan' }}
                                    @if ($app->str_number) · STR: {{ $app->str_number }} @endif
                                    @if ($app->sip_number) · SIP: {{ $app->sip_number }} @endif
                                </div>
                                @if ($app->request_message)
                                    <div style="font-size:12.5px; color:#334155; margin-top:4px; font-style:italic;">“{{ $app->request_message }}”</div>
                                @endif
                            </div>
                            <div style="display:flex; gap:8px;">
                                <form method="POST" action="{{ route('owner.mitra.doctor.respond', ['mitra' => $mitraId, 'member' => $app->id]) }}">
                                    @csrf
                                    <input type="hidden" name="action" value="accept">
                                    <button type="submit" class="mb-primary" style="padding:7px 14px;">✓ Terima</button>
                                </form>
                                <form method="POST" action="{{ route('owner.mitra.doctor.respond', ['mitra' => $mitraId, 'member' => $app->id]) }}"
                                    onsubmit="return confirm('Tolak pengajuan dari {{ addslashes($app->display_name) }}?')">
                                    @csrf
                                    <input type="hidden" name="action" value="reject">
                                    <button type="submit" class="mb-cancel" style="padding:7px 14px; color:#b91c1c;">✕ Tolak</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Cari & Undang Dokter Terverifikasi --}}
        <div class="card" style="padding:18px; margin-bottom:16px;">
            <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; margin-bottom:12px;">
                <div>
                    <h3 style="font-size:15px; font-weight:700; color:var(--heading);">🔍 Undang Dokter Terverifikasi</h3>
                    <p style="font-size:12.5px; color:var(--muted);">Cari dokter yang sudah disetujui admin PawKu untuk diundang ke klinik Anda.</p>
                </div>
                <form method="GET" action="{{ route('owner.mitra.dashboard.unit', ['mitra' => $mitraId]) }}" style="display:flex; gap:8px;">
                    <input type="hidden" name="tab" value="member">
                    <input type="text" name="doctor_q" value="{{ $doctorQ }}" class="mb-input" style="min-width:220px;" placeholder="Nama, spesialisasi, STR...">
                    <button type="submit" class="mb-cancel">Cari</button>
                </form>
            </div>

            @if ($verifiedDoctors->isEmpty())
                <div style="font-size:13px; color:var(--muted); padding:10px 0;">Tidak ada dokter terverifikasi yang cocok.</div>
            @else
                <div class="grid g3">
                    @foreach ($verifiedDoctors as $vd)
                        <div style="border:1px solid var(--border); border-radius:12px; padding:14px; display:flex; flex-direction:column; gap:8px;">
                            <div style="font-weight:700; color:var(--heading);">{{ $vd->display_name }}</div>
                            <div style="font-size:12.5px; color:var(--muted);">
                                {{ $vd->specialization ?: 'Dokter Hewan Umum' }}
                                @if ($vd->experience_years !== null) · {{ $vd->experience_years }} thn @endif
                            </div>
                            @if ($vd->str_number)
                                <div style="font-size:11.5px; color:var(--muted);">STR: {{ $vd->str_number }}</div>
                            @endif

                            <div style="margin-top:auto; padding-top:6px;">
                                @if ($vd->membership_status === 'active')
                                    <span class="mitra-type-badge" style="background:#dcfce7; color:#166534;">Sudah Aktif</span>
                                @elseif ($vd->membership_status === 'invited')
                                    <span class="mitra-type-badge" style="background:#dbeafe; color:#1d4ed8;">Undangan Terkirim</span>
                                @elseif ($vd->membership_status === 'pending')
                                    <span class="mitra-type-badge" style="background:#fef3c7; color:#92400e;">Mengajukan Diri</span>
                                @else
                                    <form method="POST" action="{{ route('owner.mitra.doctor.invite', $mitraId) }}" style="display:flex; flex-direction:column; gap:6px;">
                                        @csrf
                                        <input type="hidden" name="doctor_id" value="{{ $vd->user_id }}">
                                        <input type="text" name="request_message" class="mb-input" maxlength="300" placeholder="Pesan undangan (opsional)...">
                                        <button type="submit" class="mb-primary" style="width:100%;">+ Undang Bergabung</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Daftar Undangan Terkirim & Dokter Aktif --}}
        @if ($sentInvitations->isNotEmpty() || $activeDoctors->isNotEmpty())
            <div class="card" style="padding:18px;">
                <h3 style="font-size:15px; font-weight:700; color:var(--heading); margin-bottom:12px;">📋 Status Relasi Dokter</h3>
                <div style="display:grid; gap:10px;">
                    @foreach ($doctorRelations->whereIn('membership_status', ['active', 'invited', 'rejected', 'removed']) as $rel)
                        <div style="border:1px solid var(--border); border-radius:10px; padding:10px 14px; display:flex; justify-content:space-between; gap:10px; flex-wrap:wrap; align-items:center;">
                            <div>
                                <div style="font-weight:700; color:var(--heading);">{{ $rel->display_name }}</div>
                                <div style="font-size:12px; color:var(--muted);">
                                    {{ $rel->specialization ?: 'Dokter Hewan' }}
                                    · Inisiatif: {{ $rel->initiated_by === 'dokter' ? 'Pengajuan Dokter' : 'Undangan Klinik' }}
                                </div>
                            </div>
                            <div style="display:flex; align-items:center; gap:8px;">
                                <span class="mitra-type-badge" style="
                                    @if($rel->membership_status === 'active') background:#dcfce7; color:#166534;
                                    @elseif($rel->membership_status === 'invited') background:#dbeafe; color:#1d4ed8;
                                    @elseif($rel->membership_status === 'rejected') background:#fee2e2; color:#b91c1c;
                                    @else background:#f1f5f9; color:#475569; @endif">
                                    {{ ucfirst($rel->membership_status) }}
                                </span>
                                @if (in_array($rel->membership_status, ['active', 'invited'], true))
                                    <form method="POST" action="{{ route('owner.mitra.doctor.remove', ['mitra' => $mitraId, 'member' => $rel->id]) }}"
                                        onsubmit="return confirm('{{ $rel->membership_status === 'invited' ? 'Batalkan undangan' : 'Keluarkan dokter' }} ini?')">
                                        @csrf
                                        <button type="submit" class="mb-cancel" style="padding:5px 10px; font-size:12px; color:#b91c1c;">
                                            {{ $rel->membership_status === 'invited' ? 'Batalkan Undangan' : 'Keluarkan' }}
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </section>

    <section>
        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:20px;">
            <div>
                <h2 style="font-size:18px;font-weight:700;color:var(--heading);">Tim Klinik</h2>
                <p style="font-size:13px;color:var(--muted);margin-top:2px;">
                    Buat akun admin klinik dan dokter hewan untuk {{ $activeMitra->name }}. Mereka login memakai email dan password yang Anda buat.
                </p>
            </div>
            <button type="button" class="mb-primary" style="padding:10px 18px;display:inline-flex;align-items:center;gap:8px;box-shadow:0 4px 12px #0284c744;" onclick="openMemberModal()">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="width:16px;height:16px;"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Tambah Member
            </button>
        </div>

        @if ($members->isEmpty())
            <div class="card" style="text-align:center;padding:56px 20px;color:var(--muted);">
                <div style="font-size:44px;margin-bottom:12px;">👥</div>
                <h3 style="font-size:16px;font-weight:700;color:var(--heading);margin-bottom:6px;">Belum Ada Member</h3>
                <p style="font-size:13px;margin-bottom:20px;">Buat akun admin klinik atau dokter hewan pertama Anda.</p>
                <button type="button" class="mb-primary" style="padding:10px 22px;" onclick="openMemberModal()">+ Tambah Sekarang</button>
            </div>
        @else
            <div class="grid g3">
                @foreach ($members as $mb)
                    @php
                        [$vLabel, $vClass] = $verifLabel[$mb->verification_status] ?? ['Menunggu Verifikasi', 'p-pending'];
                        $mbName = $mb->full_name ?: ($mb->username ?: 'Tanpa Nama');
                        $mbActive = (bool) $mb->is_active;
                    @endphp
                    <div class="card" style="display:flex;flex-direction:column;justify-content:space-between;gap:14px;opacity:{{ $mbActive ? '1' : '0.65' }};">
                        <div>
                            <div style="display:flex;align-items:center;gap:12px;margin-bottom:10px;">
                                <div style="width:44px;height:44px;border-radius:12px;background:#e0f2fe;display:flex;align-items:center;justify-content:center;font-size:20px;overflow:hidden;flex-shrink:0;">
                                    @if (!empty($mb->avatar_url))
                                        <img src="{{ $mb->avatar_url }}" alt="" style="width:100%;height:100%;object-fit:cover;">
                                    @else
                                        {{ $mb->member_role === 'dokter' ? '🩺' : '🗂️' }}
                                    @endif
                                </div>
                                <div style="min-width:0;">
                                    <div style="font-weight:700;font-size:14.5px;color:var(--heading);">{{ $mbName }}</div>
                                    @if (!empty($mb->phone_number))
                                        <div style="font-size:12px;color:var(--muted);">📱 {{ $mb->phone_number }}</div>
                                    @endif
                                </div>
                            </div>

                            <div style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:8px;">
                                <span class="mitra-type-badge type-paw-health">{{ $memberRoleLabel[$mb->member_role] ?? $mb->member_role }}</span>
                                <span class="pill {{ $vClass }}" style="font-size:10.5px;">{{ $vLabel }}</span>
                                @unless ($mbActive)
                                    <span class="pill p-rejected" style="font-size:10.5px;">Nonaktif</span>
                                @endunless
                            </div>

                            @if ($mb->member_role === 'dokter')
                                @if (!empty($mb->specialization))
                                    <div style="font-size:12.5px;color:var(--muted);margin-bottom:3px;">🎓 {{ $mb->specialization }}</div>
                                @endif
                                @if (!empty($mb->str_number))
                                    <div style="font-size:12.5px;color:var(--muted);margin-bottom:3px;">STR: <strong>{{ $mb->str_number }}</strong></div>
                                @endif
                                @if (!empty($mb->sip_number))
                                    <div style="font-size:12.5px;color:var(--muted);margin-bottom:3px;">SIP: <strong>{{ $mb->sip_number }}</strong></div>
                                @endif
                            @endif

                            @if ($mb->verification_status === 'rejected' && !empty($mb->rejection_reason))
                                <div style="font-size:12px;color:#be123c;background:#fff1f2;padding:8px 10px;border-radius:6px;margin-top:6px;">
                                    Alasan ditolak: {{ $mb->rejection_reason }}
                                </div>
                            @endif
                        </div>

                        <div style="display:flex;gap:6px;flex-wrap:wrap;border-top:1px solid #f1f5f9;padding-top:10px;">
                            <button type="button" class="btn-action-sm btn-serve"
                                onclick="openResetModal({{ Js::from($mb->id) }}, {{ Js::from($mbName) }})">🔑 Reset Password</button>

                            <form action="{{ route('owner.mitra.member.toggle', ['mitra' => $mitraId, 'member' => $mb->id]) }}" method="POST" style="display:inline;">
                                @csrf @method('PATCH')
                                <button type="submit" class="btn-action-sm {{ $mbActive ? 'btn-finish' : 'btn-confirm' }}">
                                    {{ $mbActive ? '⏸ Nonaktifkan' : '▶ Aktifkan' }}
                                </button>
                            </form>

                            <form action="{{ route('owner.mitra.member.destroy', ['mitra' => $mitraId, 'member' => $mb->id]) }}" method="POST" style="display:inline;"
                                  onsubmit="return confirm({{ Js::from('Keluarkan ' . $mbName . ' dari tim klinik?') }})">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn-action-sm btn-reject">🗑 Keluarkan</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</div>

{{-- MODAL: BUAT AKUN MEMBER --}}
<div id="member-modal" class="modal-overlay" onclick="closeMemberModal()">
    <div class="modal-box" style="max-width:540px;max-height:92vh;" onclick="event.stopPropagation()">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;">
            <div style="display:flex;align-items:center;gap:12px;">
                <div style="width:44px;height:44px;border-radius:12px;background:#e0f2fe;display:flex;align-items:center;justify-content:center;font-size:20px;">👥</div>
                <div>
                    <h3 style="font-size:16px;font-weight:700;color:var(--heading);">Tambah Member</h3>
                    <p style="font-size:12px;color:var(--muted);">Buat akun login untuk anggota tim klinik</p>
                </div>
            </div>
            <button type="button" onclick="closeMemberModal()" style="background:none;border:none;font-size:20px;color:var(--muted);cursor:pointer;">✕</button>
        </div>

        @if ($memberFormFailed)
            <div class="alert alert-err" style="margin-bottom:14px;">
                @foreach ($errors->all() as $e)<div>⚠️ {{ $e }}</div>@endforeach
            </div>
        @endif

        <form id="member-form" method="POST" action="{{ route('owner.mitra.member.store', $mitraId) }}" autocomplete="off">
            @csrf
            <input type="hidden" id="member-role" name="member_role" value="{{ old('member_role', 'admin_klinik') }}">

            <div style="display:flex;flex-direction:column;gap:16px;">

                {{-- Pilih peran --}}
                <div>
                    <label class="svc-label">Pilih Peran</label>
                    <div class="role-choice">
                        <button type="button" class="role-card active" data-role="admin_klinik" onclick="setMemberRole('admin_klinik')">
                            <div class="rc-title">🗂️ Admin Klinik</div>
                            <div class="rc-desc">Mengelola booking, antrean, dan layanan klinik.</div>
                        </button>
                        <button type="button" class="role-card" data-role="dokter" onclick="setMemberRole('dokter')">
                            <div class="rc-title">🩺 Dokter Hewan</div>
                            <div class="rc-desc">Memeriksa pasien dan mengisi rekam medis.</div>
                        </button>
                    </div>
                </div>

                {{-- Field umum (admin & dokter) --}}
                <div>
                    <label class="svc-label">Nama Lengkap</label>
                    <input class="mb-input" type="text" name="full_name" required maxlength="100"
                        value="{{ old('full_name') }}" placeholder="Misal: Budi Santoso">
                </div>
                <div>
                    <label class="svc-label">Email (untuk login)</label>
                    <input class="mb-input" type="email" name="email" required maxlength="120"
                        value="{{ old('email') }}" placeholder="budi@klinik.com">
                </div>
                <div>
                    <label class="svc-label">Nomor HP (opsional)</label>
                    <input class="mb-input" type="text" name="phone_number" maxlength="20"
                        value="{{ old('phone_number') }}" placeholder="08123456789">
                </div>
                <div>
                    <label class="svc-label">Password Awal</label>
                    <div style="display:flex;gap:8px;">
                        <input class="mb-input" style="flex:1;" type="text" id="member-password" name="password" required
                            minlength="8" maxlength="72" autocomplete="new-password" placeholder="Min. 8 karakter, huruf besar, kecil, angka &amp; simbol">
                        <button type="button" class="pf-btn" onclick="generateMemberPassword()">🎲 Acak</button>
                    </div>
                    <p class="pf-note">Password harus mengandung huruf besar, huruf kecil, angka, dan simbol. Catat lalu berikan email dan password ini ke yang bersangkutan.</p>
                </div>

                {{-- Field khusus dokter hewan --}}
                <div id="member-dokter-fields" style="display:none;flex-direction:column;gap:16px;">
                    <div style="border-top:1px dashed var(--border);padding-top:14px;font-size:12px;font-weight:700;color:#0369a1;text-transform:uppercase;letter-spacing:.4px;">
                        Data Dokter Hewan
                    </div>
                    <div>
                        <label class="svc-label">Nomor STR</label>
                        <input class="mb-input" type="text" id="member-str" name="str_number" maxlength="60"
                            value="{{ old('str_number') }}" placeholder="Surat Tanda Registrasi">
                    </div>
                    <div>
                        <label class="svc-label">Nomor SIP (opsional)</label>
                        <input class="mb-input" type="text" name="sip_number" maxlength="60"
                            value="{{ old('sip_number') }}" placeholder="Surat Izin Praktik">
                    </div>
                    <div>
                        <label class="svc-label">Spesialisasi (opsional)</label>
                        <input class="mb-input" type="text" name="specialization" maxlength="100"
                            value="{{ old('specialization') }}" placeholder="Misal: Bedah, Dermatologi">
                    </div>
                    <div class="pf-note" style="background:#fef3c7;color:#b45309;padding:10px 12px;border-radius:8px;margin:0;">
                        Dokter hewan berstatus <strong>Menunggu Verifikasi</strong> sampai STR/SIP diperiksa admin PawKu.
                    </div>
                </div>
            </div>

            <div style="display:flex;gap:10px;margin-top:22px;">
                <button type="button" class="mb-cancel" style="flex:1;" onclick="closeMemberModal()">Batal</button>
                <button type="submit" class="mb-primary" style="flex:2;">Buat Akun &amp; Tambahkan</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL: RESET PASSWORD --}}
<div id="reset-modal" class="modal-overlay" onclick="closeResetModal()">
    <div class="modal-box" style="max-width:400px;" onclick="event.stopPropagation()">
        <h3 style="font-size:16px;font-weight:700;color:var(--heading);margin-bottom:4px;">Reset Password</h3>
        <p id="reset-name" style="font-size:12.5px;color:var(--muted);margin-bottom:14px;"></p>
        <form id="reset-form" method="POST" autocomplete="off">
            @csrf @method('PATCH')
            <input class="mb-input" type="text" name="password" required minlength="8" maxlength="72"
                autocomplete="new-password" placeholder="Password baru (huruf besar, kecil, angka &amp; simbol)">
            <div style="display:flex;gap:10px;margin-top:16px;">
                <button type="button" class="mb-cancel" style="flex:1;" onclick="closeResetModal()">Batal</button>
                <button type="submit" class="mb-primary" style="flex:2;">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endif

{{-- TAB 4: PROFIL --}}
<div id="panel-profil" class="tab-panel {{ $currentTab === 'profil' ? 'active' : '' }}">
    <style>
        .pf-head { display: flex; align-items: flex-start; gap: 16px; }
        .pf-head-body { min-width: 0; flex: 1; }
        .pf-avatar {
            width: 84px; height: 84px; border-radius: 22px; background: var(--bg); border: 1px solid var(--border);
            overflow: hidden; display: flex; align-items: center; justify-content: center; font-size: 34px; flex-shrink: 0;
        }
        .pf-avatar img { width: 100%; height: 100%; object-fit: cover; }
        .pf-actions { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 12px; }
        .pf-btn {
            font-family: inherit; font-size: 12.5px; font-weight: 600; padding: 8px 14px; border-radius: var(--r);
            border: 1px solid var(--border); background: #fff; color: var(--heading); cursor: pointer; transition: .2s;
        }
        .pf-btn:hover { background: var(--bg); }
        .pf-btn:focus-visible, .pf-input:focus-visible { outline: 2px solid var(--primary); outline-offset: 2px; }
        .pf-btn-primary { background: var(--primary); border-color: var(--primary); color: #fff; }
        .pf-btn-primary:hover { background: var(--primary); filter: brightness(.93); }
        .pf-btn-primary:disabled { opacity: .5; cursor: not-allowed; }
        .pf-btn-danger { color: var(--danger, #ef4444); border-color: #fee2e2; }
        .pf-btn-danger:hover { background: #fef2f2; }
        .pf-note { font-size: 11.5px; color: var(--muted); margin-top: 8px; line-height: 1.4; }
        .pf-note.err { color: var(--danger, #ef4444); }
        .pf-label { display: block; font-size: 11.5px; font-weight: 700; color: var(--muted); text-transform: uppercase; margin-bottom: 6px; }
        .pf-input {
            width: 100%; font-family: inherit; font-size: 14px; color: var(--heading); background: #fff;
            padding: 10px 12px; border: 1px solid var(--border); border-radius: var(--r);
        }
        .pf-input:focus { border-color: var(--primary); outline: none; }
        #pf-info-form:not([hidden]) { display: flex; }
        @media (max-width: 480px) { .pf-head { flex-direction: column; } }
    </style>

    @if ($errors->any() && !$memberFormFailed)
        <div class="alert alert-err" style="margin-bottom: 14px;">
            @foreach ($errors->all() as $pfErr)
                <div>⚠️ {{ $pfErr }}</div>
            @endforeach
        </div>
    @endif

    <form id="pf-logo-form" action="{{ route('owner.mitra.profile.logo.update', $activeMitra->id) }}" method="POST" enctype="multipart/form-data" hidden>
        @csrf
        <input type="file" id="pf-file" name="logo" accept="image/jpeg,image/png,image/webp">
    </form>
    <form id="pf-remove-form" action="{{ route('owner.mitra.profile.logo.destroy', $activeMitra->id) }}" method="POST" hidden>
        @csrf
        @method('DELETE')
    </form>

    <section>
        <div class="grid g2">
            <div class="card" style="display: flex; flex-direction: column; gap: 16px;">
                @php
                    $pfHasLogo = !empty($activeMitra->logo_url);
                    $pfPhoto = $activeMitra->logo_url ?: ($activeMitra->photo_url ?? null);
                @endphp
                <div class="pf-head">
                    <div class="pf-avatar" id="pf-avatar">
                        @if ($pfPhoto)
                            <img src="{{ $pfPhoto }}" alt="{{ $activeMitra->name }}">
                        @else
                            {{ $currentType['icon'] }}
                        @endif
                    </div>
                    <div class="pf-head-body">
                        <h3 style="font-size: 18px; font-weight: 700; color: var(--heading);">{{ $activeMitra->name }}</h3>
                        <span class="mitra-type-badge {{ $currentType['class'] }}" style="margin-top: 4px;">
                            {{ $currentType['icon'] }} {{ $currentType['label'] }}
                        </span>
                        <div class="pf-actions">
                            <button type="button" class="pf-btn" id="pf-pick">📷 {{ $pfHasLogo ? 'Ganti foto' : 'Tambah foto' }}</button>
                            <button type="submit" form="pf-logo-form" class="pf-btn pf-btn-primary" id="pf-save" hidden>Simpan foto</button>
                            <button type="button" class="pf-btn" id="pf-cancel" hidden>Batal</button>
                            @if ($pfHasLogo)
                                <button type="submit" form="pf-remove-form" class="pf-btn pf-btn-danger" id="pf-remove"
                                    onclick="return confirm('Hapus foto profil? Aplikasi akan memakai foto galeri pertama bila ada.')">Hapus</button>
                            @endif
                        </div>
                        <p class="pf-note" id="pf-note">JPG, PNG, atau WebP. Maksimal 3 MB.</p>
                    </div>
                </div>

                <div>
                    <button type="button" class="pf-btn" id="pf-info-toggle">✏️ Ubah nama &amp; deskripsi</button>
                </div>

                <form id="pf-info-form" action="{{ route('owner.mitra.profile.update', $activeMitra->id) }}" method="POST" hidden
                    style="flex-direction: column; gap: 12px; background: var(--bg); border: 1px solid var(--border); border-radius: var(--r); padding: 14px;">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="pf-label" for="pf-name">Nama usaha</label>
                        <input class="pf-input" id="pf-name" name="name" type="text" maxlength="120" required
                            value="{{ old('name', $activeMitra->name) }}">
                    </div>
                    <div>
                        <label class="pf-label" for="pf-desc">Deskripsi singkat</label>
                        <textarea class="pf-input" id="pf-desc" name="description" rows="4" maxlength="1000"
                            style="resize: vertical; line-height: 1.5;">{{ old('description', $activeMitra->description) }}</textarea>
                    </div>
                    <div style="display: flex; gap: 8px;">
                        <button type="submit" class="pf-btn pf-btn-primary">Simpan perubahan</button>
                        <button type="button" class="pf-btn" id="pf-info-cancel">Batal</button>
                    </div>
                </form>

                <div style="border-top: 1px solid #f1f5f9; padding-top: 14px; display: flex; flex-direction: column; gap: 10px; font-size: 13.5px;">
                    <div>
                        <span style="color: var(--muted); display: block; font-size: 11.5px; font-weight: 600; text-transform: uppercase;">Alamat Lengkap</span>
                        <span style="color: var(--heading); font-weight: 500;">{{ $activeMitra->address ?? '-' }}</span>
                    </div>
                    <div>
                        <span style="color: var(--muted); display: block; font-size: 11.5px; font-weight: 600; text-transform: uppercase;">Nomor Telepon</span>
                        <span style="color: var(--heading); font-weight: 500;">{{ $activeMitra->phone_number ?? '-' }}</span>
                    </div>
                    <div>
                        <span style="color: var(--muted); display: block; font-size: 11.5px; font-weight: 600; text-transform: uppercase;">Deskripsi</span>
                        <span style="color: var(--body);">{{ $activeMitra->description ?? 'Tidak ada deskripsi.' }}</span>
                    </div>
                    @if (!empty($activeMitra->rules_text))
                        <div>
                            <span style="color: var(--muted); display: block; font-size: 11.5px; font-weight: 600; text-transform: uppercase;">Ketentuan / Aturan Petshop</span>
                            <div style="background: var(--bg); padding: 10px 14px; border-radius: var(--r); margin-top: 4px; color: var(--heading); font-size: 13px;">
                                {{ $activeMitra->rules_text }}
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <div class="card">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px;">
                    <h3 style="font-size: 16px; font-weight: 700; color: var(--heading);">Jam Operasional</h3>
                    <span style="font-size: 11.5px; color: var(--muted);">Jadwal Mingguan</span>
                </div>

                @php
                    $dayNames = [0 => 'Minggu', 1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu'];
                @endphp

                @if ($operatingHours->isEmpty())
                    <div style="text-align: center; padding: 24px 10px; color: var(--muted); font-size: 13px;">
                        Jadwal operasional belum diatur.
                    </div>
                @else
                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        @foreach ($dayNames as $dayIndex => $dayLabel)
                            @php $oh = $operatingHours->first(fn($h) => (int) $h->day_of_week === $dayIndex); @endphp
                            <div style="display: flex; align-items: center; justify-content: space-between; padding: 8px 12px; border-radius: 8px; background: var(--bg); font-size: 13px;">
                                <span style="font-weight: 600; color: var(--heading);">{{ $dayLabel }}</span>
                                @if (!$oh)
                                    <span style="color: var(--muted);">-</span>
                                @elseif (!empty($oh->is_closed))
                                    <span class="pill p-rejected" style="font-size: 10.5px;">Tutup (Libur)</span>
                                @elseif (!empty($oh->is_24h))
                                    <span class="pill p-approved" style="font-size: 10.5px;">Buka 24 Jam</span>
                                @else
                                    <span style="font-weight: 600; color: var(--primary);">
                                        {{ substr((string) $oh->open_time, 0, 5) }} - {{ substr((string) $oh->close_time, 0, 5) }}
                                    </span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </section>
</div>

<script>
    (function () {
        var MAX = 3 * 1024 * 1024;
        var TYPES = ['image/jpeg', 'image/png', 'image/webp'];
        var file = document.getElementById('pf-file');
        if (!file) return;
        var pick = document.getElementById('pf-pick');
        var save = document.getElementById('pf-save');
        var cancel = document.getElementById('pf-cancel');
        var remove = document.getElementById('pf-remove');
        var note = document.getElementById('pf-note');
        var avatar = document.getElementById('pf-avatar');
        var logoForm = document.getElementById('pf-logo-form');
        var originalAvatar = avatar.innerHTML;
        var defaultNote = note.textContent;
        var url = null;

        function reset(msg) {
            file.value = '';
            if (url) { URL.revokeObjectURL(url); url = null; }
            avatar.innerHTML = originalAvatar;
            save.hidden = true; cancel.hidden = true; pick.hidden = false;
            if (remove) remove.hidden = false;
            note.textContent = msg || defaultNote;
            note.classList.toggle('err', !!msg);
        }

        pick.addEventListener('click', function () { file.click(); });
        cancel.addEventListener('click', function () { reset(); });

        file.addEventListener('change', function () {
            var f = file.files[0];
            if (!f) { reset(); return; }
            if (TYPES.indexOf(f.type) === -1) { reset('Format tidak didukung. Pilih foto JPG, PNG, atau WebP.'); return; }
            if (f.size > MAX) { reset('Foto terlalu besar. Ukuran maksimal 3 MB.'); return; }
            if (url) URL.revokeObjectURL(url);
            url = URL.createObjectURL(f);
            avatar.innerHTML = '';
            var img = document.createElement('img');
            img.src = url; img.alt = 'Pratinjau foto baru';
            avatar.appendChild(img);
            save.hidden = false; cancel.hidden = false; pick.hidden = true;
            if (remove) remove.hidden = true;
            note.classList.remove('err');
            note.textContent = f.name + ' (' + (f.size / 1024 / 1024).toFixed(2) + ' MB). Klik "Simpan foto" untuk menerapkan.';
        });

        logoForm.addEventListener('submit', function () {
            save.disabled = true; save.textContent = 'Mengunggah...';
        });

        var infoForm = document.getElementById('pf-info-form');
        var infoToggle = document.getElementById('pf-info-toggle');
        var infoCancel = document.getElementById('pf-info-cancel');
        function setInfo(open) { infoForm.hidden = !open; infoToggle.hidden = open; }
        infoToggle.addEventListener('click', function () { setInfo(true); });
        infoCancel.addEventListener('click', function () { infoForm.reset(); setInfo(false); });
        @if ($errors->has('name') || $errors->has('description'))
            setInfo(true);
        @endif
    })();
</script>

{{-- MODAL GANTI MITRA --}}
@if ($userMitras->count() > 1)
    <div id="mitra-switcher-modal" class="modal-overlay" onclick="closeMitraSwitcher()">
        <div class="modal-box" onclick="event.stopPropagation()">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px;">
                <div>
                    <h3 style="font-size: 17px; font-weight: 700; color: var(--heading);">Pilih Unit Mitra</h3>
                    <p style="font-size: 12.5px; color: var(--muted);">Pilih mitra yang ingin Anda kelola saat ini.</p>
                </div>
                <button type="button" onclick="closeMitraSwitcher()" style="background: none; border: none; font-size: 20px; color: var(--muted); cursor: pointer;">✕</button>
            </div>

            <div style="display: flex; flex-direction: column; gap: 10px;">
                @foreach ($userMitras as $mItem)
                    @php
                        $mMeta = $metaOf($mItem);
                        $isActiveItem = ((string) $mItem->id === (string) $activeMitra->id);
                        $mHref = \App\Support\MitraUrl::for($mItem) ?? '#';
                    @endphp
                    <a href="{{ $mHref }}"
                       style="display: flex; align-items: center; justify-content: space-between; padding: 14px; border-radius: var(--r); border: 2px solid {{ $isActiveItem ? 'var(--primary)' : 'var(--border)' }}; background: {{ $isActiveItem ? 'var(--primary-light)' : '#fff' }}; text-decoration: none; transition: .2s;">
                        <div style="display: flex; align-items: center; gap: 12px;">
                            <div style="width: 10px; height: 10px; border-radius: 50%; background: {{ $mMeta['dot'] }};"></div>
                            <div>
                                <div style="font-weight: 700; font-size: 14px; color: var(--heading);">
                                    {{ $mItem->name }}
                                    @if ($isActiveItem)
                                        <span style="font-size: 11px; color: var(--primary); font-weight: 600;">(Sedang Aktif)</span>
                                    @endif
                                </div>
                                <span class="mitra-type-badge {{ $mMeta['class'] }}" style="margin-top: 4px; font-size: 10px;">
                                    {{ $mMeta['icon'] }} {{ $mMeta['label'] }}
                                </span>
                            </div>
                        </div>
                        <span class="pill {{ $statusClass[$mItem->status] ?? 'p-pending' }}" style="font-size: 10px;">
                            {{ $statusLabel[$mItem->status] ?? 'Menunggu' }}
                        </span>
                    </a>
                @endforeach
            </div>
        </div>
    </div>
@endif

{{-- Script ditaruh langsung di sini (bukan @push) supaya tetap jalan walau layout tidak punya @stack('scripts') --}}
<script>
    function switchMitraTab(tabName) {
        document.querySelectorAll('.tab-panel').forEach(function (p) { p.classList.remove('active'); });
        document.querySelectorAll('.nav-tab-btn').forEach(function (b) {
            b.classList.toggle('active', b.dataset.tab === tabName);
        });

        var panel = document.getElementById('panel-' + tabName);
        if (panel) panel.classList.add('active');

        var url = new URL(window.location);
        url.searchParams.set('tab', tabName);
        window.history.replaceState({}, '', url);
    }

    function openMitraSwitcher() {
        var modal = document.getElementById('mitra-switcher-modal');
        if (modal) modal.classList.add('open');
    }

    function closeMitraSwitcher() {
        var modal = document.getElementById('mitra-switcher-modal');
        if (modal) modal.classList.remove('open');
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeMitraSwitcher();
            closeServiceModal();
            closeMemberModal();
            closeResetModal();
        }
    });

    function filterBookings(status, btn) {
        document.querySelectorAll('.filter-btn').forEach(function (b) { b.classList.remove('active'); });
        btn.classList.add('active');

        document.querySelectorAll('.booking-item-row').forEach(function (row) {
            var s = row.getAttribute('data-status');
            var show = status === 'all'
                || (status === 'batal_tolak' && (s === 'ditolak' || s === 'dibatalkan'))
                || s === status;
            row.style.display = show ? 'flex' : 'none';
        });
    }

    // ---------------------------------------------------------------
    // Service Modal
    // ---------------------------------------------------------------
    var _currentServiceId = null;
    var _storeUrl  = '{{ route("owner.mitra.service.store", $mitraId) }}';
    var _updateBase = '{{ url("owner/mitra/" . $mitraId . "/services") }}';

    function openServiceModal(data) {
        var modal = document.getElementById('service-modal');
        if (!modal) return;

        _currentServiceId = data ? data.id : null;

        // Title + button label
        var isEdit = !!data;
        document.getElementById('svc-modal-title').textContent = isEdit ? 'Edit Layanan' : 'Tambah Layanan';
        document.getElementById('svc-submit-btn').textContent  = isEdit ? 'Simpan Perubahan' : 'Simpan Layanan';

        // Form action + method spoofing
        var form = document.getElementById('svc-modal-form');
        if (isEdit) {
            form.action = _updateBase + '/' + data.id;
            document.getElementById('svc-form-method').value = 'PUT';
        } else {
            form.action = _storeUrl;
            document.getElementById('svc-form-method').value = '';
        }

        // Reset all fields first
        resetServiceForm();

        // Populate if editing
        if (isEdit) {
            populateServiceForm(data);
        }

        modal.classList.add('open');
        updateCapacitySummary();
    }

    function closeServiceModal() {
        var modal = document.getElementById('service-modal');
        if (modal) modal.classList.remove('open');
    }

    function resetServiceForm() {
        // Preset select
        var sel = document.getElementById('svc-preset-select');
        if (sel) sel.value = '';
        handlePresetChange('');

        // Basic fields
        var price = document.getElementById('svc-price');
        if (price) price.value = '';
        var dur = document.getElementById('svc-duration');
        if (dur) dur.value = '';

        // Hotel fields
        var cap = document.getElementById('svc-capacity');
        if (cap) cap.value = 1;
        var cpr = document.getElementById('svc-cats-per-room');
        if (cpr) cpr.value = 1;

        var rcHidden = document.getElementById('svc-room-class');
        if (rcHidden) rcHidden.value = '';
        var rcManual = document.getElementById('svc-room-class-manual');
        if (rcManual) { rcManual.value = ''; rcManual.style.display = 'none'; }

        // Deselect all room-class chips
        document.querySelectorAll('#room-class-chips .svc-chip').forEach(function(c) {
            c.classList.remove('active');
        });

        // Deselect all facility chips
        document.querySelectorAll('#facility-chips .svc-chip').forEach(function(c) {
            c.classList.remove('active');
        });

        // Clear custom facility tags + hidden inputs
        var tagContainer = document.getElementById('custom-facility-tags');
        if (tagContainer) tagContainer.innerHTML = '';
        var hiddenContainer = document.getElementById('facility-hidden-inputs');
        if (hiddenContainer) hiddenContainer.innerHTML = '';

        var customInput = document.getElementById('custom-facility-input');
        if (customInput) customInput.value = '';

        // Times
        var ci = document.getElementById('svc-checkin');
        if (ci) ci.value = '14:00';
        var co = document.getElementById('svc-checkout');
        if (co) co.value = '12:00';
    }

    function populateServiceForm(data) {
        // Name / preset
        var presets = Array.from(document.querySelectorAll('#svc-preset-select option')).map(function(o){ return o.value; });
        var sel = document.getElementById('svc-preset-select');
        if (presets.includes(data.name)) {
            sel.value = data.name;
            handlePresetChange(data.name);
        } else {
            sel.value = '__manual__';
            handlePresetChange('__manual__');
            var manualInput = document.getElementById('svc-name-manual');
            if (manualInput) manualInput.value = data.name || '';
        }

        var price = document.getElementById('svc-price');
        if (price) price.value = data.price || '';

        var dur = document.getElementById('svc-duration');
        if (dur) dur.value = data.duration_minutes || '';

        // Hotel-specific
        var cap = document.getElementById('svc-capacity');
        if (cap && data.capacity) cap.value = data.capacity;

        var cpr = document.getElementById('svc-cats-per-room');
        if (cpr && data.cats_per_room) cpr.value = data.cats_per_room;

        // Room class
        if (data.room_class) {
            toggleRoomClass(data.room_class);
            var rcManual = document.getElementById('svc-room-class-manual');
            var rcHidden = document.getElementById('svc-room-class');
            var presetRcs = Array.from(document.querySelectorAll('#room-class-chips .svc-chip[data-val]'))
                .map(function(c){ return c.dataset.val; })
                .filter(function(v){ return v !== '__manual__'; });
            if (!presetRcs.includes(data.room_class)) {
                // It's a custom class, use manual chip
                document.querySelectorAll('#room-class-chips .svc-chip').forEach(function(c){ c.classList.remove('active'); });
                var manualChip = document.querySelector('#room-class-chips .svc-chip[data-val="__manual__"]');
                if (manualChip) manualChip.classList.add('active');
                if (rcManual) { rcManual.style.display = 'block'; rcManual.value = data.room_class; }
                if (rcHidden) rcHidden.value = '';
            }
        }

        // Facilities
        var facilities = data.facilities || [];
        var presetFacChips = document.querySelectorAll('#facility-chips .svc-chip[data-fac]');
        var presetFacNames = Array.from(presetFacChips).map(function(c){ return c.dataset.fac; });

        facilities.forEach(function(fac) {
            if (presetFacNames.includes(fac)) {
                var chip = document.querySelector('#facility-chips .svc-chip[data-fac="' + CSS.escape(fac) + '"]');
                if (chip) { chip.classList.add('active'); addFacilityHidden(fac); }
            } else {
                addCustomFacilityTag(fac);
            }
        });

        // Times
        var ci = document.getElementById('svc-checkin');
        if (ci && data.checkin_time) ci.value = data.checkin_time;
        var co = document.getElementById('svc-checkout');
        if (co && data.checkout_time) co.value = data.checkout_time;
    }

    function handlePresetChange(val) {
        var manualInput = document.getElementById('svc-name-manual');
        if (!manualInput) return;
        var nameInput = document.querySelector('#svc-modal-form input[name="name"]');
        if (val === '__manual__') {
            manualInput.style.display = 'block';
            manualInput.required = true;
        } else {
            manualInput.style.display = 'none';
            manualInput.required = false;
            if (val && nameInput) {
                manualInput.value = val;
            }
        }
        // Ensure name hidden value mirrors preset when not manual
        if (val && val !== '__manual__' && nameInput) {
            manualInput.value = val;
        }
    }

    // On form submit, if preset is not __manual__, copy preset value to name field
    document.getElementById('svc-modal-form') && document.getElementById('svc-modal-form').addEventListener('submit', function() {
        var sel = document.getElementById('svc-preset-select');
        var nameInput = document.getElementById('svc-name-manual');
        if (sel && nameInput && sel.value && sel.value !== '__manual__') {
            nameInput.value = sel.value;
            nameInput.style.display = 'block'; // ensure it is submitted
        }

        // Room class: if manual input visible, copy its value to hidden
        var rcManual = document.getElementById('svc-room-class-manual');
        var rcHidden = document.getElementById('svc-room-class');
        if (rcManual && rcHidden && rcManual.style.display !== 'none') {
            rcHidden.value = rcManual.value;
        }
    });

    // ---- Room class chips ----
    function toggleRoomClass(val) {
        var chips = document.querySelectorAll('#room-class-chips .svc-chip');
        var rcHidden = document.getElementById('svc-room-class');
        var rcManual = document.getElementById('svc-room-class-manual');
        var currentActive = document.querySelector('#room-class-chips .svc-chip.active');

        // Deselect all first
        chips.forEach(function(c){ c.classList.remove('active'); });

        // If clicking the already active chip, deselect
        if (currentActive && currentActive.dataset.val === val) {
            if (rcHidden) rcHidden.value = '';
            if (rcManual) { rcManual.style.display = 'none'; rcManual.value = ''; }
            return;
        }

        // Select clicked
        var clicked = document.querySelector('#room-class-chips .svc-chip[data-val="' + CSS.escape(val) + '"]');
        if (clicked) clicked.classList.add('active');

        if (val === '__manual__') {
            if (rcHidden) rcHidden.value = '';
            if (rcManual) rcManual.style.display = 'block';
        } else {
            if (rcHidden) rcHidden.value = val;
            if (rcManual) { rcManual.style.display = 'none'; rcManual.value = ''; }
        }
    }

    // ---- Facility chips ----
    function toggleFacility(fac) {
        var chip = document.querySelector('#facility-chips .svc-chip[data-fac="' + CSS.escape(fac) + '"]');
        if (!chip) return;
        var active = chip.classList.contains('active');
        if (active) {
            chip.classList.remove('active');
            removeFacilityHidden(fac);
        } else {
            chip.classList.add('active');
            addFacilityHidden(fac);
        }
    }

    function addFacilityHidden(fac) {
        var container = document.getElementById('facility-hidden-inputs');
        if (!container) return;
        // Avoid duplicates
        var existing = container.querySelector('input[data-fac="' + CSS.escape(fac) + '"]');
        if (existing) return;
        var input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'facilities[]';
        input.value = fac;
        input.setAttribute('data-fac', fac);
        container.appendChild(input);
    }

    function removeFacilityHidden(fac) {
        var container = document.getElementById('facility-hidden-inputs');
        if (!container) return;
        var existing = container.querySelector('input[data-fac="' + CSS.escape(fac) + '"]');
        if (existing) existing.remove();
    }

    function addCustomFacility() {
        var input = document.getElementById('custom-facility-input');
        if (!input) return;
        var val = input.value.trim();
        if (!val) return;
        if (val.length > 40) { alert('Nama fasilitas maksimal 40 karakter'); return; }

        // Check duplicates (preset + custom)
        var allHidden = document.querySelectorAll('#facility-hidden-inputs input[name="facilities[]"]');
        for (var i = 0; i < allHidden.length; i++) {
            if (allHidden[i].value.toLowerCase() === val.toLowerCase()) {
                input.value = '';
                return;
            }
        }

        addCustomFacilityTag(val);
        input.value = '';
    }

    function addCustomFacilityTag(fac) {
        var tagContainer = document.getElementById('custom-facility-tags');
        if (!tagContainer) return;

        var tag = document.createElement('span');
        tag.className = 'custom-fac-tag';
        tag.setAttribute('data-fac', fac);
        tag.innerHTML = fac + ' <button type="button" onclick="removeCustomFacility(this, \'' + fac.replace(/'/g, "\\'") + '\')">✕</button>';
        tagContainer.appendChild(tag);

        addFacilityHidden(fac);
    }

    function removeCustomFacility(btn, fac) {
        var tag = btn.closest('.custom-fac-tag');
        if (tag) tag.remove();
        removeFacilityHidden(fac);
    }

    // ---- Capacity stepper ----
    function stepField(id, delta, min) {
        var input = document.getElementById(id);
        if (!input) return;
        var max = parseInt(input.max) || 999;
        var newVal = Math.max(min, Math.min(max, parseInt(input.value || 1) + delta));
        input.value = newVal;
        updateCapacitySummary();
    }

    function updateCapacitySummary() {
        var capInput = document.getElementById('svc-capacity');
        var cprInput = document.getElementById('svc-cats-per-room');
        var summary  = document.getElementById('svc-capacity-summary');
        if (!capInput || !cprInput || !summary) return;
        var rooms = parseInt(capInput.value) || 1;
        var perRoom = parseInt(cprInput.value) || 1;
        var total = rooms * perRoom;
        summary.textContent = rooms + ' kamar × ' + perRoom + ' kucing = ' + total + ' kucing per malam';
    }

    // Live summary update when inputs are manually typed
    ['svc-capacity', 'svc-cats-per-room'].forEach(function(id) {
        var el = document.getElementById(id);
        if (el) el.addEventListener('input', updateCapacitySummary);
    });

    // ---------------------------------------------------------------
    // Tim klinik (khusus PAW_HEALTH)
    // ---------------------------------------------------------------
    var _memberBase = '{{ url("owner/mitra/" . $mitraId . "/members") }}';

    function setMemberRole(role) {
        var roleInput = document.getElementById('member-role');
        if (!roleInput) return;
        roleInput.value = role;

        document.querySelectorAll('.role-card[data-role]').forEach(function (b) {
            b.classList.toggle('active', b.dataset.role === role);
        });

        var isDokter = role === 'dokter';
        document.getElementById('member-dokter-fields').style.display = isDokter ? 'flex' : 'none';
        document.getElementById('member-str').required = isDokter;
    }

    function openMemberModal(keepInput) {
        var m = document.getElementById('member-modal');
        if (!m) return;
        if (!keepInput) {
            document.getElementById('member-form').reset();
            setMemberRole('admin_klinik');
        }
        m.classList.add('open');
    }

    function closeMemberModal() {
        var m = document.getElementById('member-modal');
        if (m) m.classList.remove('open');
    }

    // Password acak yang memenuhi kebijakan Supabase:
    // wajib ada huruf kecil, huruf besar, angka, dan simbol.
    function generateMemberPassword() {
        var lower = 'abcdefghijkmnpqrstuvwxyz';
        var upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
        var digits = '23456789';
        var symbols = '!@#$%^&*_-+=?';
        var all = lower + upper + digits + symbols;

        function rnd(max) {
            var a = new Uint32Array(1);
            crypto.getRandomValues(a);
            return a[0] % max;
        }
        function pick(set) { return set.charAt(rnd(set.length)); }

        // Pastikan minimal satu dari tiap jenis, sisanya acak
        var chars = [pick(lower), pick(upper), pick(digits), pick(symbols)];
        while (chars.length < 12) chars.push(pick(all));

        // Acak urutan karakter
        for (var i = chars.length - 1; i > 0; i--) {
            var j = rnd(i + 1);
            var t = chars[i]; chars[i] = chars[j]; chars[j] = t;
        }

        document.getElementById('member-password').value = chars.join('');
    }

    function openResetModal(id, name) {
        document.getElementById('reset-name').textContent = 'Untuk: ' + name;
        var f = document.getElementById('reset-form');
        f.reset();
        f.action = _memberBase + '/' + id + '/password';
        document.getElementById('reset-modal').classList.add('open');
    }

    function closeResetModal() {
        var m = document.getElementById('reset-modal');
        if (m) m.classList.remove('open');
    }

    @if ($isHealthMitra)
    document.addEventListener('DOMContentLoaded', function () {
        setMemberRole({{ Js::from(old('member_role', 'admin_klinik')) }});
        @if ($memberFormFailed)
            openMemberModal(true);
        @endif
    });
    @endif
</script>
@endif
@endsection