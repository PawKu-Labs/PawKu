@extends('mitra.layout')
@section('title', 'Dokter & Kemitraan')

@section('content')
    @include('mitra.partials.theme-orange')

    @php
        $pendingApplications = $relations->where('membership_status', 'pending');
        $activeDoctors = $relations->where('membership_status', 'active');
        $otherRelations = $relations->whereIn('membership_status', ['invited', 'rejected', 'removed']);
    @endphp

    <div>
        <h1 class="page-title">Dokter &amp; Kemitraan</h1>
        <p class="page-sub">Kelola pengajuan dokter yang masuk, undang dokter terverifikasi PawKu, dan lihat daftar dokter aktif di {{ $clinic->name }}.</p>
    </div>

    {{-- 1. PENGAJUAN MASUK DARI DOKTER --}}
    <div class="card" style="padding:18px; margin-bottom:18px;">
        <h2 style="font-size:16px; font-weight:700; margin-bottom:12px;">
            📥 Pengajuan Dokter Masuk ({{ $pendingApplications->count() }})
        </h2>

        @if ($pendingApplications->isEmpty())
            <div class="empty">Belum ada pengajuan bergabung dari dokter.</div>
        @else
            <div style="display:grid; gap:10px;">
                @foreach ($pendingApplications as $app)
                    <div style="border:1px solid #e2e8f0; border-radius:12px; padding:14px; display:flex; justify-content:space-between; gap:12px; flex-wrap:wrap; align-items:center;">
                        <div>
                            <div style="font-weight:700; font-size:15px;">{{ $app->display_name }}</div>
                            <div class="muted" style="font-size:13px;">
                                {{ $app->specialization ?: 'Dokter Hewan' }}
                                @if ($app->str_number) · STR: {{ $app->str_number }} @endif
                                @if ($app->sip_number) · SIP: {{ $app->sip_number }} @endif
                            </div>
                            @if ($app->request_message)
                                <div style="font-size:13px; margin-top:6px; font-style:italic; color:#334155;">“{{ $app->request_message }}”</div>
                            @endif
                        </div>
                        <div style="display:flex; gap:8px;">
                            <form method="POST" action="{{ route('admin_mitra.dokter.respond', ['mitra' => $clinic->id, 'member' => $app->id]) }}">
                                @csrf
                                <input type="hidden" name="action" value="accept">
                                <button type="submit" class="btn btn-success">✓ Terima</button>
                            </form>
                            <form method="POST" action="{{ route('admin_mitra.dokter.respond', ['mitra' => $clinic->id, 'member' => $app->id]) }}"
                                onsubmit="return confirm('Tolak pengajuan dari {{ addslashes($app->display_name) }}?')">
                                @csrf
                                <input type="hidden" name="action" value="reject">
                                <button type="submit" class="btn btn-outline-danger">✕ Tolak</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- 2. CARI & UNDANG DOKTER TERVERIFIKASI --}}
    <div class="card" style="padding:18px; margin-bottom:18px;">
        <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; margin-bottom:14px;">
            <div>
                <h2 style="font-size:16px; font-weight:700;">🔍 Cari &amp; Undang Dokter Terverifikasi</h2>
                <p class="muted" style="font-size:13px;">Hanya dokter yang sudah diverifikasi admin PawKu yang dapat diundang.</p>
            </div>
            <form method="GET" action="{{ route('admin_mitra.dokter', $clinic->id) }}" style="display:flex; gap:8px;">
                <input type="text" name="q" value="{{ $q }}" class="select" style="min-width:220px;" placeholder="Nama, spesialisasi, STR...">
                <button type="submit" class="btn btn-outline">Cari</button>
            </form>
        </div>

        @if ($catalog->isEmpty())
            <div class="empty">Tidak ada dokter terverifikasi yang cocok.</div>
        @else
            <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(260px, 1fr)); gap:12px;">
                @foreach ($catalog as $vd)
                    <div style="border:1px solid #e2e8f0; border-radius:12px; padding:14px; display:flex; flex-direction:column; gap:8px;">
                        <div style="font-weight:700;">{{ $vd->display_name }}</div>
                        <div class="muted" style="font-size:12.5px;">
                            {{ $vd->specialization ?: 'Dokter Hewan Umum' }}
                            @if ($vd->experience_years !== null) · {{ $vd->experience_years }} thn @endif
                        </div>
                        @if ($vd->str_number)
                            <div class="muted" style="font-size:12px;">STR: {{ $vd->str_number }}</div>
                        @endif

                        <div style="margin-top:auto; padding-top:6px;">
                            @if ($vd->membership_status === 'active')
                                <span class="st st-dikonfirmasi">Sudah Aktif</span>
                            @elseif ($vd->membership_status === 'invited')
                                <span class="st st-menunggu">Undangan Terkirim</span>
                            @elseif ($vd->membership_status === 'pending')
                                <span class="st st-menunggu">Mengajukan Diri</span>
                            @else
                                <form method="POST" action="{{ route('admin_mitra.dokter.invite', $clinic->id) }}" style="display:flex; flex-direction:column; gap:6px;">
                                    @csrf
                                    <input type="hidden" name="doctor_id" value="{{ $vd->user_id }}">
                                    <input type="text" name="request_message" class="select" maxlength="300" placeholder="Pesan undangan (opsional)...">
                                    <button type="submit" class="btn btn-primary">+ Undang Bergabung</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    {{-- 3. DOKTER AKTIF & RIWAYAT RELASI --}}
    <div class="card" style="padding:18px;">
        <h2 style="font-size:16px; font-weight:700; margin-bottom:12px;">🩺 Dokter Aktif &amp; Status Relasi</h2>

        @if ($activeDoctors->isEmpty() && $otherRelations->isEmpty())
            <div class="empty">Belum ada relasi dokter di klinik ini.</div>
        @else
            <div style="display:grid; gap:10px;">
                @foreach ($activeDoctors->concat($otherRelations) as $rel)
                    <div style="border:1px solid #e2e8f0; border-radius:10px; padding:12px 14px; display:flex; justify-content:space-between; gap:10px; flex-wrap:wrap; align-items:center;">
                        <div>
                            <div style="font-weight:700;">{{ $rel->display_name }}</div>
                            <div class="muted" style="font-size:12.5px;">
                                {{ $rel->specialization ?: 'Dokter Hewan' }}
                                · Inisiatif: {{ $rel->initiated_by === 'dokter' ? 'Pengajuan Dokter' : 'Undangan Klinik' }}
                            </div>
                        </div>
                        <div style="display:flex; align-items:center; gap:8px;">
                            <span class="st {{ $rel->membership_status === 'active' ? 'st-dikonfirmasi' : ($rel->membership_status === 'rejected' ? 'st-ditolak' : 'st-menunggu') }}">
                                {{ ucfirst($rel->membership_status) }}
                            </span>
                            @if (in_array($rel->membership_status, ['active', 'invited'], true))
                                <form method="POST" action="{{ route('admin_mitra.dokter.remove', ['mitra' => $clinic->id, 'member' => $rel->id]) }}"
                                    onsubmit="return confirm('{{ $rel->membership_status === 'invited' ? 'Batalkan undangan' : 'Keluarkan dokter' }} ini?')">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-danger">
                                        {{ $rel->membership_status === 'invited' ? 'Batalkan Undangan' : 'Keluarkan' }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@endsection
