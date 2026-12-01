@extends('dokter.layout')
@section('title', 'Kemitraan Klinik')

@section('content')
    @php
        $isApprovedVet = $vetProfile && $vetProfile->application_status === 'approved';
        $statusMap = [
            'active' => ['Aktif', 'background:#dcfce7;color:#166534;'],
            'pending' => ['Menunggu Klinik', 'background:#fef3c7;color:#92400e;'],
            'invited' => ['Undangan Masuk', 'background:#dbeafe;color:#1d4ed8;'],
            'rejected' => ['Ditolak', 'background:#fee2e2;color:#b91c1c;'],
            'removed' => ['Dilepas / Keluar', 'background:#f1f5f9;color:#475569;'],
        ];
    @endphp

    <div class="page-head">
        <div>
            <h1>Kemitraan Klinik</h1>
            <p class="muted">Kelola undangan masuk, pengajuan bergabung, klinik aktif, dan jadwal praktik Anda.</p>
        </div>
    </div>

    @if (! $isApprovedVet)
        <div class="card" style="padding:16px; margin-bottom:18px; background:#fffbeb; border:1px solid #fde68a; color:#92400e;">
            <strong>Verifikasi Dokter Diperlukan:</strong>
            Status profil praktik Anda saat ini adalah <strong>{{ $vetProfile->application_status ?? 'belum terdaftar' }}</strong>.
            Anda baru dapat mengajukan diri ke klinik atau menerima undangan setelah disetujui oleh admin PawKu.
        </div>
    @endif

    {{-- 1. UNDANGAN MASUK DARI KLINIK --}}
    <section class="card" style="padding:18px; margin-bottom:18px;">
        <h2 style="font-size:16px; font-weight:700; margin-bottom:12px;">
            📩 Undangan Masuk dari Klinik ({{ $invitations->count() }})
        </h2>

        @if ($invitations->isEmpty())
            <p class="muted" style="font-size:13.5px;">Belum ada undangan bergabung dari klinik.</p>
        @else
            <div style="display:grid; gap:12px;">
                @foreach ($invitations as $inv)
                    <div style="border:1px solid var(--dk-border, #e2e8f0); border-radius:12px; padding:14px; display:flex; justify-content:space-between; gap:14px; flex-wrap:wrap; align-items:center;">
                        <div style="min-width:220px; flex:1;">
                            <div style="font-weight:700; font-size:15px;">{{ $inv->mitra_name }}</div>
                            @if ($inv->mitra_address)
                                <div class="muted" style="font-size:12.5px;">📍 {{ $inv->mitra_address }}</div>
                            @endif
                            @if ($inv->request_message)
                                <div style="font-size:13px; margin-top:6px; font-style:italic; color:#334155;">“{{ $inv->request_message }}”</div>
                            @endif
                        </div>
                        <div style="display:flex; gap:8px; flex-wrap:wrap;">
                            <form method="POST" action="{{ route('dokter.klinik.respond', $inv->id) }}">
                                @csrf
                                <input type="hidden" name="action" value="accept">
                                <button type="submit" class="btn btn-primary" @disabled(! $isApprovedVet)>✓ Terima Undangan</button>
                            </form>
                            <form method="POST" action="{{ route('dokter.klinik.respond', $inv->id) }}"
                                onsubmit="return confirm('Tolak undangan dari {{ addslashes($inv->mitra_name) }}?')">
                                @csrf
                                <input type="hidden" name="action" value="reject">
                                <button type="submit" class="btn btn-outline" style="color:#b91c1c; border-color:#fecaca;">✕ Tolak</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    {{-- 2. KLINIK AKTIF & JADWAL PRAKTIK --}}
    <section class="card" style="padding:18px; margin-bottom:18px;">
        <h2 style="font-size:16px; font-weight:700; margin-bottom:12px;">
            🏥 Klinik Aktif Saya ({{ $activeClinics->count() }})
        </h2>

        @if ($activeClinics->isEmpty())
            <p class="muted" style="font-size:13.5px;">Anda belum terhubung aktif dengan klinik mana pun.</p>
        @else
            <div style="display:grid; gap:12px; margin-bottom:16px;">
                @foreach ($activeClinics as $ac)
                    <div style="border:1px solid var(--dk-border, #e2e8f0); border-radius:12px; padding:14px; display:flex; justify-content:space-between; gap:12px; flex-wrap:wrap; align-items:center;">
                        <div>
                            <div style="font-weight:700; font-size:15px;">{{ $ac->mitra_name }}</div>
                            @if ($ac->mitra_address)
                                <div class="muted" style="font-size:12.5px;">📍 {{ $ac->mitra_address }}</div>
                            @endif
                            <span style="display:inline-block; margin-top:6px; font-size:11.5px; font-weight:700; padding:3px 10px; border-radius:999px; background:#dcfce7; color:#166534;">
                                Aktif
                            </span>
                        </div>
                        <form method="POST" action="{{ route('dokter.klinik.leave', $ac->id) }}"
                            onsubmit="return confirm('Keluar dari kemitraan {{ addslashes($ac->mitra_name) }}? Jadwal praktik Anda di klinik ini akan dinonaktifkan.')">
                            @csrf
                            <button type="submit" class="btn btn-outline" style="color:#b91c1c; border-color:#fecaca;">Keluar dari Klinik</button>
                        </form>
                    </div>
                @endforeach
            </div>

            {{-- Tambah Jadwal Praktik --}}
            <div style="border-top:1px solid var(--dk-border, #e2e8f0); padding-top:14px;">
                <h3 style="font-size:14.5px; font-weight:700; margin-bottom:10px;">🗓️ Jadwal Praktik Saya</h3>

                @if ($schedules->isNotEmpty())
                    <div style="display:flex; flex-wrap:wrap; gap:8px; margin-bottom:14px;">
                        @foreach ($schedules as $sch)
                            <div style="display:inline-flex; align-items:center; gap:8px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; padding:6px 10px; font-size:12.5px;">
                                <span><strong>{{ $sch->mitra_name }}</strong> · {{ $sch->day_label }} ({{ $sch->time_label }})</span>
                                <form method="POST" action="{{ route('dokter.schedules.destroy', $sch->id) }}" style="display:inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" title="Hapus jadwal" style="background:none; border:none; color:#b91c1c; cursor:pointer; font-weight:700;">✕</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="muted" style="font-size:13px; margin-bottom:10px;">Belum ada jadwal praktik. Tambahkan jadwal agar pemilik kucing dapat memilih Anda saat booking.</p>
                @endif

                <form method="POST" action="{{ route('dokter.schedules.store') }}" style="display:flex; flex-wrap:wrap; gap:8px; align-items:flex-end;">
                    @csrf
                    <div>
                        <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">Klinik</label>
                        <select name="mitra_id" class="input" required>
                            @foreach ($activeClinics as $ac)
                                <option value="{{ $ac->mitra_id }}">{{ $ac->mitra_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">Hari</label>
                        <select name="day_of_week" class="input" required>
                            @foreach (['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'] as $idx => $day)
                                <option value="{{ $idx }}">{{ $day }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">Mulai</label>
                        <input type="time" name="start_time" class="input" required value="09:00">
                    </div>
                    <div>
                        <label style="display:block; font-size:12px; font-weight:600; margin-bottom:4px;">Selesai</label>
                        <input type="time" name="end_time" class="input" required value="17:00">
                    </div>
                    <button type="submit" class="btn btn-primary">+ Tambah Jadwal</button>
                </form>
            </div>
        @endif
    </section>

    {{-- 3. PENGAJUAN SAYA --}}
    <section class="card" style="padding:18px; margin-bottom:18px;">
        <h2 style="font-size:16px; font-weight:700; margin-bottom:12px;">
            📤 Riwayat Pengajuan Bergabung ({{ $applications->count() }})
        </h2>

        @if ($applications->isEmpty())
            <p class="muted" style="font-size:13.5px;">Anda belum pernah mengirim pengajuan bergabung ke klinik.</p>
        @else
            <div style="display:grid; gap:10px;">
                @foreach ($applications as $app)
                    @php [$stLabel, $stStyle] = $statusMap[$app->membership_status] ?? [$app->membership_status, 'background:#f1f5f9;color:#475569;']; @endphp
                    <div style="border:1px solid var(--dk-border, #e2e8f0); border-radius:12px; padding:12px 14px; display:flex; justify-content:space-between; gap:12px; flex-wrap:wrap; align-items:center;">
                        <div>
                            <div style="font-weight:700;">{{ $app->mitra_name }}</div>
                            @if ($app->request_message)
                                <div class="muted" style="font-size:12.5px;">Pesan: “{{ $app->request_message }}”</div>
                            @endif
                        </div>
                        <div style="display:flex; align-items:center; gap:8px;">
                            <span style="font-size:11.5px; font-weight:700; padding:3px 10px; border-radius:999px; {{ $stStyle }}">{{ $stLabel }}</span>
                            @if ($app->membership_status === 'pending')
                                <form method="POST" action="{{ route('dokter.klinik.leave', $app->id) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-outline" style="font-size:12px; padding:5px 10px;">Batalkan</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    {{-- 4. KATALOG KLINIK (AJUKAN BERGABUNG) --}}
    <section class="card" style="padding:18px;">
        <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; margin-bottom:14px;">
            <div>
                <h2 style="font-size:16px; font-weight:700;">🔍 Cari Klinik Hewan</h2>
                <p class="muted" style="font-size:13px;">Ajukan diri untuk bergabung dengan klinik PAW_HEALTH yang terverifikasi.</p>
            </div>
            <form method="GET" action="{{ route('dokter.klinik') }}" style="display:flex; gap:8px;">
                <input type="text" name="q" value="{{ $q }}" class="input" placeholder="Cari nama atau alamat klinik...">
                <button type="submit" class="btn btn-outline">Cari</button>
            </form>
        </div>

        @if ($catalog->isEmpty())
            <p class="muted" style="font-size:13.5px;">Tidak ada klinik yang cocok dengan pencarian Anda.</p>
        @else
            <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(290px, 1fr)); gap:12px;">
                @foreach ($catalog as $cl)
                    <div style="border:1px solid var(--dk-border, #e2e8f0); border-radius:12px; padding:14px; display:flex; flex-direction:column; gap:10px;">
                        <div>
                            <div style="font-weight:700; font-size:15px;">{{ $cl->name }}</div>
                            @if ($cl->address)
                                <div class="muted" style="font-size:12.5px; margin-top:2px;">📍 {{ $cl->address }}</div>
                            @endif
                            @if ($cl->description)
                                <div class="muted" style="font-size:12.5px; margin-top:6px;">{{ \Illuminate\Support\Str::limit($cl->description, 100) }}</div>
                            @endif
                        </div>

                        <div style="margin-top:auto;">
                            @if ($cl->membership_status && in_array($cl->membership_status, ['active', 'pending', 'invited'], true))
                                @php [$stLabel, $stStyle] = $statusMap[$cl->membership_status]; @endphp
                                <span style="display:inline-block; font-size:12px; font-weight:700; padding:4px 10px; border-radius:999px; {{ $stStyle }}">
                                    {{ $stLabel }}
                                </span>
                            @else
                                <form method="POST" action="{{ route('dokter.klinik.apply') }}" style="display:flex; flex-direction:column; gap:6px;">
                                    @csrf
                                    <input type="hidden" name="mitra_id" value="{{ $cl->id }}">
                                    <input type="text" name="request_message" class="input" maxlength="300"
                                        placeholder="Catatan pengajuan (opsional)..." @disabled(! $isApprovedVet)>
                                    <button type="submit" class="btn btn-primary" @disabled(! $isApprovedVet)>
                                        Ajukan Bergabung
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
@endsection
