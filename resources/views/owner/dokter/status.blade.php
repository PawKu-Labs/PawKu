@extends('owner.layout')
@section('title', 'Pengajuan Dokter Hewan')

@section('content')
    @php
        $status = $vp->application_status ?? 'belum';
        $fmt = fn($d) => $d ? \Illuminate\Support\Carbon::parse($d)->timezone('Asia/Jakarta')->format('d M Y H:i') . ' WIB' : null;
    @endphp

    <style>
        .pd-pill {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
        }

        .pd-pill.wait { background: #fffaeb; color: #93370d; }
        .pd-pill.ok { background: #ecfdf3; color: #05603a; }
        .pd-pill.bad { background: #fef3f2; color: #b42318; }

        .pd-info {
            background: #eff6ff;
            border: 1px solid #bcd7fb;
            color: #1e40af;
            border-radius: 12px;
            padding: 12px 14px;
            font-size: 14px;
            margin-bottom: 14px;
            max-width: 640px;
        }

        .pd-meta {
            font-size: 12px;
            color: var(--muted);
        }

        .pd-steps {
            margin: 4px 0 0 18px;
            padding: 0;
            font-size: 14px;
            line-height: 1.7;
        }
    </style>

    <div>
        <h1 class="page-title">Pengajuan Dokter Hewan</h1>
        <p class="page-sub">Ajukan diri untuk berpraktik sebagai dokter hewan di PawKu. Data dan dokumenmu ditinjau admin PawKu.</p>
    </div>

    @if (session('info'))
        <div class="pd-info">{{ session('info') }}</div>
    @endif

    <div class="card" style="max-width:640px;display:flex;flex-direction:column;gap:12px;">
        @if ($status === 'belum')
            <div><span class="pd-pill wait">Belum diajukan</span></div>
            <p style="font-weight:600;color:var(--heading)">Kamu belum mengajukan praktik.</p>
            <p>Siapkan nomor STR, nomor SIP, dan dokumen pendukung (scan STR dan SIP) dalam format JPG, PNG, atau PDF.</p>
            <a href="{{ route('pengajuan_dokter.form') }}" class="btn-add">Mulai pengajuan</a>
        @elseif ($status === 'draft')
            <div><span class="pd-pill wait">Draf</span></div>
            <p style="font-weight:600;color:var(--heading)">Pengajuan belum dikirim.</p>
            <p>Lengkapi data dan dokumen, lalu kirim agar bisa ditinjau admin.</p>
            @if (!empty($vp->updated_at))
                <div class="pd-meta">Terakhir disimpan: {{ $fmt($vp->updated_at) }}</div>
            @endif
            <a href="{{ route('pengajuan_dokter.form') }}" class="btn-add">Lanjutkan pengisian</a>
        @elseif ($status === 'pending')
            <div><span class="pd-pill wait">Menunggu verifikasi</span></div>
            <p style="font-weight:600;color:var(--heading)">Pengajuan sedang ditinjau admin PawKu.</p>
            <p>Data tidak bisa diubah selama peninjauan. Kamu akan melihat hasilnya di halaman ini.</p>
            @if (!empty($vp->submitted_at))
                <div class="pd-meta">Dikirim: {{ $fmt($vp->submitted_at) }} &middot; {{ $docCount }} dokumen</div>
            @endif
        @elseif ($status === 'approved')
            <div><span class="pd-pill ok">Disetujui</span></div>
            <p style="font-weight:600;color:var(--heading)">Pengajuan praktikmu sudah disetujui.</p>
            <p>Akunmu tetap bisa dipakai seperti biasa sebagai pemilik kucing. Menu dokter kini muncul di sidebar, di bawah Ajukan Dokter Hewan.</p>
            @if ($hasClinic)
                <p>Kamu sudah terdaftar di klinik dan bisa membuka portal dokter.</p>
                <a href="{{ route('dokter.dashboard') }}" class="btn-add">Buka portal dokter</a>
            @else
                <p>Langkah berikutnya:</p>
                <ol class="pd-steps">
                    <li>Ajukan dirimu ke klinik PawKu, atau tunggu undangan dari klinik.</li>
                    <li>Atur jadwal praktikmu setelah klinik menerimamu.</li>
                </ol>
                <p class="pd-meta">Kamu baru muncul di katalog dokter setelah aktif di minimal satu klinik.</p>
            @endif
            @if (!empty($vp->reviewed_at))
                <div class="pd-meta">Disetujui: {{ $fmt($vp->reviewed_at) }}</div>
            @endif
            <div>
                <a href="{{ route('pengajuan_dokter.form') }}" style="font-size:13px;color:var(--primary);text-decoration:none;">Ubah data profil praktik</a>
                <div class="pd-meta" style="margin-top:4px">Mengubah nomor STR/SIP, masa berlaku, atau dokumen akan membuat pengajuan diverifikasi ulang.</div>
            </div>
        @elseif ($status === 'rejected')
            <div><span class="pd-pill bad">Ditolak</span></div>
            <p style="font-weight:600;color:var(--heading)">Pengajuan praktik ditolak.</p>
            <div class="alert alert-err">
                <strong>Alasan penolakan:</strong><br>
                {{ !empty($vp->rejection_reason) ? $vp->rejection_reason : 'Admin tidak mencantumkan alasan.' }}
            </div>
            @if (!empty($vp->reviewed_at))
                <div class="pd-meta">Ditinjau: {{ $fmt($vp->reviewed_at) }}</div>
            @endif
            <a href="{{ route('pengajuan_dokter.form') }}" class="btn-add">Perbaiki &amp; kirim ulang</a>
        @else
            <div><span class="pd-pill bad">Ditangguhkan</span></div>
            <p style="font-weight:600;color:var(--heading)">Izin praktikmu sedang ditangguhkan.</p>
            <p>Hubungi admin PawKu untuk informasi lebih lanjut.</p>
        @endif
    </div>
@endsection