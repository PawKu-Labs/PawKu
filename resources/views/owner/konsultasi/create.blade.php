{{-- resources/views/owner/konsultasi/create.blade.php --}}
@extends('owner.layout')
@section('title', 'Booking Konsultasi')

@push('styles')
    <style>
        .kc { max-width: 720px; }
        .kc-back { display: inline-block; margin-bottom: 14px; color: var(--muted); text-decoration: none; font-size: 14px; }
        .kc-head { display: flex; gap: 14px; align-items: center; padding: 16px; border-radius: 20px; background: #FFF1DE; border: 1px solid #FBE3C4; margin-bottom: 18px; }
        .kc-ava { width: 56px; height: 56px; border-radius: 16px; overflow: hidden; background: linear-gradient(160deg, #FFD9A8, #F59E3D); color: #fff; font-weight: 800; font-size: 22px; display: flex; align-items: center; justify-content: center; flex: none; }
        .kc-ava img { width: 100%; height: 100%; object-fit: cover; }
        .kc-fee { margin-left: auto; font-weight: 800; color: #F28C1B; white-space: nowrap; }
        .kc-card { background: #fff; border: 1px solid #f1e7d8; border-radius: 20px; padding: 18px; margin-bottom: 16px; }
        .kc-card h2 { font-size: 16px; font-weight: 800; color: var(--heading); margin: 0 0 4px; }
        .kc-sub { font-size: 13px; color: #64748b; margin-bottom: 12px; }
        .kc-days { display: flex; gap: 8px; overflow-x: auto; padding-bottom: 6px; }
        .kc-day { flex: none; min-width: 68px; padding: 8px 10px; border: 1.5px solid #eadcc6; border-radius: 12px; background: #fff; cursor: pointer; font: inherit; text-align: center; color: var(--heading); }
        .kc-day small { display: block; font-size: 11px; color: #94a3b8; font-weight: 600; }
        .kc-day b { font-size: 15px; }
        .kc-day.on { background: #F28C1B; border-color: #F28C1B; color: #fff; }
        .kc-day.on small { color: #fff; }
        .kc-slots { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 14px; }
        .kc-slot { padding: 9px 14px; border: 1.5px solid #eadcc6; border-radius: 12px; font: inherit; font-size: 13.5px; font-weight: 600; cursor: pointer; background: #fff; color: var(--heading); text-align: left; }
        .kc-slot small { display: block; font-size: 11px; font-weight: 500; color: #94a3b8; }
        .kc-slot.on { background: #F28C1B; border-color: #F28C1B; color: #fff; }
        .kc-slot.on small { color: #fff; }
        .kc-state { margin-top: 14px; padding: 16px; border: 1px dashed #eadcc6; border-radius: 12px; text-align: center; color: #94a3b8; font-size: 14px; }
        .kc select, .kc textarea { width: 100%; padding: 11px 13px; border: 1px solid #eadcc6; border-radius: 12px; font: inherit; background: #fff; }
        .kc label.l { display: block; font-size: 13px; font-weight: 700; margin: 12px 0 6px; color: var(--heading); }
        .kc-err { padding: 12px 16px; border-radius: 12px; margin-bottom: 14px; font-size: 14px; font-weight: 600; background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; }
        .kc-submit { width: 100%; border: 0; cursor: pointer; padding: 15px; border-radius: 14px; font: inherit; font-size: 16px; font-weight: 700; color: #fff; background: linear-gradient(135deg, #F59E3D, #F28C1B); }
        .kc-submit:disabled { opacity: .5; cursor: not-allowed; }
    </style>
@endpush

@section('content')
    @php
        $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.');
        $prefix = $doctor->title_name ?: (preg_match('/^drh\.?\s/i', (string) $doctor->name) ? '' : 'drh.');
        $fullName = trim($prefix . ' ' . $doctor->name);
    @endphp

    <div class="kc">
        <a class="kc-back" href="{{ route('owner.dokter.show', $doctor->id) }}">← Kembali ke profil dokter</a>

        <div class="kc-head">
            <div class="kc-ava">
                @if ($doctor->avatar_url)
                    <img src="{{ $doctor->avatar_url }}" alt="{{ $doctor->name }}">
                @else
                    {{ mb_strtoupper(mb_substr($doctor->name ?? '?', 0, 1)) }}
                @endif
            </div>
            <div>
                <div style="font-weight:800;color:var(--heading)">{{ $fullName }}</div>
                <div style="font-size:13px;color:#64748b">{{ $doctor->specialization ?: 'Dokter Hewan Umum' }} · sesi 60 menit</div>
            </div>
            <div class="kc-fee">{{ $rp($fee) }}</div>
        </div>

        @if (session('error')) <div class="kc-err">{{ session('error') }}</div> @endif
        @if ($errors->any()) <div class="kc-err">{{ $errors->first() }}</div> @endif

        <form method="POST" action="{{ route('owner.konsultasi.store', $doctor->id) }}" id="kForm">
            @csrf
            <input type="hidden" name="scheduled_at" id="scheduledAt" value="{{ old('scheduled_at') }}">

            <div class="kc-card">
                <h2>1. Pilih Tanggal &amp; Jam</h2>
                <div class="kc-sub">Jam mengikuti jadwal praktik dokter. Minimal 30 menit sebelum mulai.</div>
                <div class="kc-days" id="days"></div>
                <div id="slots"><div class="kc-state">Pilih tanggal terlebih dahulu.</div></div>
            </div>

            <div class="kc-card">
                <h2>2. Kucing &amp; Keluhan</h2>
                @if ($cats->isEmpty())
                    <div class="kc-state" style="margin-top:8px">
                        Kamu belum punya profil kucing.
                        <a href="{{ route('owner.cats.create') }}" style="color:#F28C1B;font-weight:700">Tambah kucing →</a>
                    </div>
                @else
                    <label class="l" for="cat_id">Kucing</label>
                    <select name="cat_id" id="cat_id" required>
                        <option value="">— Pilih kucing —</option>
                        @foreach ($cats as $cat)
                            <option value="{{ $cat->id }}" @selected(old('cat_id') === $cat->id)>{{ $cat->name }}</option>
                        @endforeach
                    </select>

                    <label class="l" for="complaint">Keluhan (opsional)</label>
                    <textarea name="complaint" id="complaint" rows="3" maxlength="1000"
                        placeholder="Contoh: nafsu makan menurun sejak kemarin…">{{ old('complaint') }}</textarea>
                @endif
            </div>

            <button type="submit" class="kc-submit" @disabled($cats->isEmpty())>Lanjut ke Pembayaran</button>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            const slotsUrl = @json(route('owner.konsultasi.slots', $doctor->id));
            const $ = id => document.getElementById(id);
            const hidden = $('scheduledAt');
            const DAYS_AHEAD = 7;

            // Tanggal "hari ini" menurut Asia/Jakarta (sama dengan server), lalu tambah hari.
            const todayStr = new Date().toLocaleDateString('en-CA', { timeZone: 'Asia/Jakarta' });
            const base = new Date(todayStr + 'T12:00:00Z');

            function ymd(d) { return d.toISOString().slice(0, 10); }

            const daysBox = $('days');
            for (let i = 0; i <= DAYS_AHEAD; i++) {
                const d = new Date(base.getTime() + i * 86400000);
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'kc-day';
                btn.dataset.date = ymd(d);
                btn.innerHTML = '<small></small><b></b>';
                btn.querySelector('small').textContent = d.toLocaleDateString('id-ID', { weekday: 'short', timeZone: 'UTC' });
                btn.querySelector('b').textContent = d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', timeZone: 'UTC' });
                btn.addEventListener('click', () => pickDay(btn));
                daysBox.appendChild(btn);
            }

            async function pickDay(btn) {
                daysBox.querySelectorAll('.kc-day').forEach(b => b.classList.toggle('on', b === btn));
                hidden.value = '';
                const box = $('slots');
                box.innerHTML = '<div class="kc-state">⏳ Memuat jam tersedia…</div>';

                try {
                    const r = await fetch(slotsUrl + '?date=' + encodeURIComponent(btn.dataset.date), { headers: { Accept: 'application/json' } });
                    if (!r.ok) throw new Error('Gagal memuat jam.');
                    const list = await r.json();

                    if (!list.length) {
                        box.innerHTML = '<div class="kc-state">Tidak ada jam tersedia di tanggal ini.</div>';
                        return;
                    }
                    const wrap = document.createElement('div');
                    wrap.className = 'kc-slots';
                    list.forEach(s => {
                        const b = document.createElement('button');
                        b.type = 'button';
                        b.className = 'kc-slot';
                        b.innerHTML = '<span></span><small></small>';
                        b.firstChild.textContent = s.label;
                        b.querySelector('small').textContent = s.mitra;
                        b.addEventListener('click', () => {
                            wrap.querySelectorAll('.kc-slot').forEach(x => x.classList.remove('on'));
                            b.classList.add('on');
                            hidden.value = s.iso;
                        });
                        wrap.appendChild(b);
                    });
                    box.innerHTML = '';
                    box.appendChild(wrap);
                } catch (e) {
                    box.innerHTML = '<div class="kc-state">⚠️ ' + e.message + '</div>';
                }
            }

            $('kForm').addEventListener('submit', function (e) {
                if (!hidden.value || !this.cat_id || !this.cat_id.value) {
                    e.preventDefault();
                    Swal.fire({ icon: 'warning', title: 'Belum lengkap', text: 'Pilih tanggal, jam, dan kucing terlebih dahulu.', confirmButtonColor: '#F59E3D' });
                }
            });
        })();
    </script>
@endpush