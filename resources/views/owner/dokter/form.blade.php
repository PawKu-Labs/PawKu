@extends('owner.layout')
@section('title', 'Form Pengajuan Dokter')

@section('content')
    @php
        $status = $vp->application_status ?? 'draft';
        $isApproved = $status === 'approved';
        $isRejected = $status === 'rejected';
        $steps = ['Data Diri', 'Legalitas & Dokumen', 'Profil Praktik'];
        $val = fn($k) => old($k, data_get($vp, $k, ''));

        // Langkah pertama yang punya error (supaya form langsung membuka langkah itu)
        $startStep = 0;
        if ($errors->any()) {
            $map = [
                2 => ['university', 'graduation_year', 'specialization', 'experience_years', 'bio', 'languages', 'service_types'],
                1 => ['str_number', 'sip_number', 'license_issuer', 'license_expires_at', 'documents'],
                0 => ['title_name', 'birth_date', 'gender'],
            ];
            foreach ($map as $step => $keys) {
                foreach ($keys as $k) {
                    if ($errors->has($k) || $errors->has($k . '.*')) {
                        $startStep = $step;
                    }
                }
            }
            if ($errors->has('documents.0') || collect($errors->keys())->contains(fn($k) => str_starts_with($k, 'documents'))) {
                $startStep = 1;
            }
        }

        $chkLang = (array) old('languages', $selLanguages);
        $chkSvc = (array) old('service_types', $selServices);
        $keepOld = session()->hasOldInput() ? (array) old('keep_documents', []) : array_column($docs, 'path');
    @endphp

    <style>
        .pd-wrap { max-width: 820px; }
        .pd-dots { display: flex; gap: 8px; margin: 14px 0 10px; flex-wrap: wrap; }
        .pd-dot { display: flex; align-items: center; gap: 8px; font-size: 13px; color: var(--muted); }
        .pd-dot b { width: 26px; height: 26px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; background: #e5e7eb; color: #374151; font-size: 12px; }
        .pd-dot.on { color: var(--heading); font-weight: 600; }
        .pd-dot.on b { background: var(--primary); color: #fff; }
        .pd-dot.done b { background: #12b76a; color: #fff; }
        .pd-step { display: none; padding: 22px; }
        .pd-step.show { display: block; }
        .pd-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px 16px; }
        .pd-full { grid-column: 1 / -1; }
        .pd-label { display: block; font-size: 13px; font-weight: 600; color: var(--heading); margin-bottom: 6px; }
        .pd-label i { color: #c0392b; font-style: normal; }
        .pd-opt { font-weight: 400; color: var(--muted); }
        .pd-input, .pd-text, .pd-select { width: 100%; box-sizing: border-box; padding: 10px 12px; border-radius: 10px; border: 1px solid #d0d5dd; font: inherit; font-size: 14px; background: #fff; }
        .pd-input:focus, .pd-text:focus, .pd-select:focus { outline: 2px solid var(--primary); outline-offset: 0; border-color: transparent; }
        .pd-text { resize: vertical; min-height: 110px; }
        .pd-err { color: #c0392b; font-size: 12px; margin-top: 4px; }
        .pd-note { font-size: 12px; color: var(--muted); margin-top: 6px; }
        .pd-sec-title { font-size: 14px; font-weight: 700; color: var(--heading); margin: 0 0 10px; }
        .pd-owner { display: grid; grid-template-columns: 90px 1fr; gap: 6px 10px; font-size: 14px; background: #f9fafb; border-radius: 10px; padding: 12px 14px; }
        .pd-owner span:nth-child(odd) { color: var(--muted); }
        .pd-radios, .pd-checks { display: flex; flex-wrap: wrap; gap: 8px; }
        .pd-chip { display: inline-flex; align-items: center; gap: 8px; border: 1px solid #d0d5dd; border-radius: 999px; padding: 7px 14px; font-size: 13px; cursor: pointer; background: #fff; }
        .pd-chip input { accent-color: var(--primary); }
        .pd-chip:has(input:checked) { border-color: var(--primary); background: #f5f3ff; }
        .pd-docs { display: flex; flex-direction: column; gap: 8px; margin-bottom: 10px; }
        .pd-doc { display: flex; align-items: center; justify-content: space-between; gap: 10px; border: 1px solid #e5e7eb; border-radius: 10px; padding: 9px 12px; font-size: 13px; }
        .pd-doc a { color: var(--primary); text-decoration: none; }
        .pd-doc button, .pd-doc label.rm { border: none; background: none; color: #c0392b; cursor: pointer; font-size: 12px; font-weight: 600; }
        .pd-doc.removed { opacity: .45; text-decoration: line-through; }
        .pd-drop { border: 1.5px dashed #b8bfcb; border-radius: 12px; padding: 16px; text-align: center; font-size: 13px; color: var(--muted); }
        .pd-drop input { margin-top: 8px; }
        .pd-bar { display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-top: 16px; flex-wrap: wrap; }
        .pd-btn { border: 1px solid #d0d5dd; background: #fff; color: #344054; padding: 10px 18px; border-radius: 10px; font-size: 14px; font-weight: 600; cursor: pointer; }
        .pd-btn.pri { background: var(--primary); border-color: var(--primary); color: #fff; }
        .pd-btn:disabled { opacity: .5; cursor: not-allowed; }
        .pd-right { display: flex; gap: 8px; flex-wrap: wrap; }
        .pd-warn { background: #fffaeb; border: 1px solid #fedf89; color: #93370d; border-radius: 12px; padding: 12px 14px; font-size: 13px; margin-bottom: 14px; }
        @media (max-width: 640px) { .pd-grid { grid-template-columns: 1fr; } }
    </style>

    <div class="pd-wrap">
        <a href="{{ route('pengajuan_dokter.index') }}" style="font-size:13px;color:var(--primary);text-decoration:none;">&larr; Status pengajuan</a>
        <h1 class="page-title" style="margin-top:8px">{{ $isApproved ? 'Ubah Data Praktik' : ($isRejected ? 'Perbaiki Pengajuan' : 'Pengajuan Praktik Dokter Hewan') }}</h1>
        <p class="page-sub">
            {{ $isApproved ? 'Perbarui profil praktikmu.' : 'Isi 3 langkah singkat. Pengajuan ditinjau admin PawKu sebelum aktif.' }}
        </p>

        @if ($isRejected && !empty($vp->rejection_reason))
            <div class="alert alert-err"><b>Alasan dari Admin:</b> {{ $vp->rejection_reason }}</div>
        @endif
        @if ($isApproved)
            <div class="pd-warn">Mengubah nomor STR/SIP, instansi, masa berlaku, atau dokumen akan mengembalikan status ke
                &ldquo;Menunggu verifikasi&rdquo;. Mengubah bio, spesialisasi, atau layanan tidak memengaruhi verifikasi.</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-err">
                <b>Periksa kembali isian Anda:</b>
                <ul style="margin:6px 0 0 18px;padding:0">
                    @foreach ($errors->all() as $e)
                        <li>{{ $e }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="pd-dots" id="pd-dots">
            @foreach ($steps as $i => $s)
                <div class="pd-dot" data-dot="{{ $i }}"><b>{{ $i + 1 }}</b><span>{{ $s }}</span></div>
            @endforeach
        </div>

        <form id="pd-form" method="POST" action="{{ route('pengajuan_dokter.save') }}" enctype="multipart/form-data" novalidate>
            @csrf

            {{-- ===== Langkah 1: Data diri ===== --}}
            <div class="pd-step card" data-step="0">
                <div class="pd-grid">
                    <div class="pd-full">
                        <p class="pd-sec-title">Akun</p>
                        <div class="pd-owner">
                            <span>Nama akun</span><span>{{ $owner->full_name ?? ($owner->username ?? '-') }}</span>
                            <span>Email</span><span>{{ session('supabase.user.email') ?? '-' }}</span>
                        </div>
                        <p class="pd-note">Foto profil memakai foto akunmu. Data akun tidak bisa diubah di sini.</p>
                    </div>

                    <div class="pd-full">
                        <label class="pd-label" for="title_name">Nama lengkap bergelar <i>*</i></label>
                        <input class="pd-input" id="title_name" name="title_name" maxlength="150"
                            placeholder="Contoh: drh. Nama Lengkap" value="{{ $val('title_name') }}">
                        @error('title_name')<div class="pd-err">{{ $message }}</div>@enderror
                    </div>

                    <div>
                        <label class="pd-label" for="birth_date">Tanggal lahir <i>*</i></label>
                        <input class="pd-input" type="date" id="birth_date" name="birth_date" value="{{ $val('birth_date') }}">
                        @error('birth_date')<div class="pd-err">{{ $message }}</div>@enderror
                    </div>

                    <div>
                        <span class="pd-label">Jenis kelamin <i>*</i></span>
                        <div class="pd-radios">
                            @foreach ($genders as $code => $label)
                                <label class="pd-chip">
                                    <input type="radio" name="gender" value="{{ $code }}" {{ $val('gender') === $code ? 'checked' : '' }}>
                                    {{ $label }}
                                </label>
                            @endforeach
                        </div>
                        @error('gender')<div class="pd-err">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>

            {{-- ===== Langkah 2: Legalitas & dokumen ===== --}}
            <div class="pd-step card" data-step="1">
                <div class="pd-grid">
                    <div>
                        <label class="pd-label" for="str_number">Nomor STR <i>*</i></label>
                        <input class="pd-input" id="str_number" name="str_number" maxlength="50" value="{{ $val('str_number') }}">
                        @error('str_number')<div class="pd-err">{{ $message }}</div>@enderror
                    </div>
                    <div>
                        <label class="pd-label" for="sip_number">Nomor SIP <i>*</i></label>
                        <input class="pd-input" id="sip_number" name="sip_number" maxlength="50" value="{{ $val('sip_number') }}">
                        @error('sip_number')<div class="pd-err">{{ $message }}</div>@enderror
                    </div>
                    <div>
                        <label class="pd-label" for="license_issuer">Instansi penerbit <span class="pd-opt">(opsional)</span></label>
                        <input class="pd-input" id="license_issuer" name="license_issuer" maxlength="150" value="{{ $val('license_issuer') }}">
                        @error('license_issuer')<div class="pd-err">{{ $message }}</div>@enderror
                    </div>
                    <div>
                        <label class="pd-label" for="license_expires_at">Masa berlaku STR/SIP <i>*</i></label>
                        <input class="pd-input" type="date" id="license_expires_at" name="license_expires_at" value="{{ $val('license_expires_at') }}">
                        @error('license_expires_at')<div class="pd-err">{{ $message }}</div>@enderror
                    </div>

                    <div class="pd-full">
                        <span class="pd-label">Dokumen pengajuan <i>*</i> <span class="pd-opt" id="pd-doccount"></span></span>
                        <p class="pd-note" style="margin:0 0 10px">Unggah dokumen pendukung, misalnya scan STR dan SIP. JPG, PNG, atau PDF, maksimal 5 MB per file, hingga {{ $maxDocs }} file.</p>

                        @if (count($docs))
                            <div class="pd-docs" id="pd-old">
                                @foreach ($docs as $d)
                                    <div class="pd-doc" data-old>
                                        <a href="{{ route('pengajuan_dokter.dokumen', ['path' => $d['path']]) }}" target="_blank" rel="noopener">{{ $d['name'] }}</a>
                                        <label class="rm"><input type="checkbox" name="keep_documents[]" value="{{ $d['path'] }}"
                                                {{ in_array($d['path'], $keepOld, true) ? 'checked' : '' }} style="display:none"><span>Hapus</span></label>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <div class="pd-docs" id="pd-new"></div>
                        <div class="pd-drop">
                            Pilih file dokumen
                            <div><input type="file" id="pd-file" name="documents[]" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" multiple></div>
                        </div>
                        @error('documents')<div class="pd-err">{{ $message }}</div>@enderror
                        @foreach ($errors->get('documents.*') as $msgs)
                            @foreach ($msgs as $m)<div class="pd-err">{{ $m }}</div>@endforeach
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- ===== Langkah 3: Profil praktik ===== --}}
            <div class="pd-step card" data-step="2">
                <div class="pd-grid">
                    <div>
                        <label class="pd-label" for="university">Universitas <i>*</i></label>
                        <input class="pd-input" id="university" name="university" maxlength="150" value="{{ $val('university') }}">
                        @error('university')<div class="pd-err">{{ $message }}</div>@enderror
                    </div>
                    <div>
                        <label class="pd-label" for="graduation_year">Tahun lulus <i>*</i></label>
                        <input class="pd-input" type="number" id="graduation_year" name="graduation_year" min="1950" max="{{ now()->format('Y') }}" value="{{ $val('graduation_year') }}">
                        @error('graduation_year')<div class="pd-err">{{ $message }}</div>@enderror
                    </div>
                    <div>
                        <label class="pd-label" for="specialization">Spesialisasi <i>*</i></label>
                        <input class="pd-input" id="specialization" name="specialization" maxlength="200"
                            placeholder="Contoh: Kucing, Bedah, Dermatologi" value="{{ $val('specialization') }}">
                        @error('specialization')<div class="pd-err">{{ $message }}</div>@enderror
                    </div>
                    <div>
                        <label class="pd-label" for="experience_years">Pengalaman (tahun) <i>*</i></label>
                        <input class="pd-input" type="number" id="experience_years" name="experience_years" min="0" max="70" value="{{ $val('experience_years') }}">
                        @error('experience_years')<div class="pd-err">{{ $message }}</div>@enderror
                    </div>

                    <div class="pd-full">
                        <label class="pd-label" for="bio">Bio singkat <i>*</i> <span class="pd-opt" id="pd-biocount"></span></label>
                        <textarea class="pd-text" id="bio" name="bio" maxlength="1000"
                            placeholder="Ceritakan pengalaman dan keahlianmu. Tampil di katalog dokter.">{{ $val('bio') }}</textarea>
                        @error('bio')<div class="pd-err">{{ $message }}</div>@enderror
                    </div>

                    <div class="pd-full">
                        <span class="pd-label">Layanan yang dilayani <span class="pd-opt">(opsional)</span></span>
                        <div class="pd-checks">
                            @foreach ($services as $s)
                                <label class="pd-chip"><input type="checkbox" name="service_types[]" value="{{ $s }}" {{ in_array($s, $chkSvc, true) ? 'checked' : '' }}>{{ $s }}</label>
                            @endforeach
                        </div>
                        @error('service_types')<div class="pd-err">{{ $message }}</div>@enderror
                    </div>

                    <div class="pd-full">
                        <span class="pd-label">Bahasa <span class="pd-opt">(opsional)</span></span>
                        <div class="pd-checks">
                            @foreach ($languages as $l)
                                <label class="pd-chip"><input type="checkbox" name="languages[]" value="{{ $l }}" {{ in_array($l, $chkLang, true) ? 'checked' : '' }}>{{ $l }}</label>
                            @endforeach
                        </div>
                        @error('languages')<div class="pd-err">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>

            <div class="pd-bar">
                <button type="button" class="pd-btn" id="pd-back">&larr; Kembali</button>
                <div class="pd-right">
                    <button type="button" class="pd-btn pri" id="pd-next">Lanjut &rarr;</button>
                    <div class="pd-right" id="pd-final" style="display:none">
                        @if ($isApproved)
                            <button type="submit" name="action" value="draft" class="pd-btn pri">Simpan perubahan</button>
                        @else
                            <button type="submit" name="action" value="draft" class="pd-btn">Simpan draf</button>
                            <button type="submit" name="action" value="submit" class="pd-btn pri">Kirim pengajuan</button>
                        @endif
                    </div>
                </div>
            </div>
        </form>
    </div>

    <script>
        (function () {
            var steps = Array.prototype.slice.call(document.querySelectorAll('.pd-step'));
            var dots = Array.prototype.slice.call(document.querySelectorAll('.pd-dot'));
            var back = document.getElementById('pd-back');
            var next = document.getElementById('pd-next');
            var fin = document.getElementById('pd-final');
            var cur = {{ $startStep }};
            var MAX = {{ $maxDocs }};

            function show(i) {
                cur = Math.max(0, Math.min(steps.length - 1, i));
                steps.forEach(function (s, n) { s.classList.toggle('show', n === cur); });
                dots.forEach(function (d, n) {
                    d.classList.toggle('on', n === cur);
                    d.classList.toggle('done', n < cur);
                });
                back.style.visibility = cur === 0 ? 'hidden' : 'visible';
                next.style.display = cur === steps.length - 1 ? 'none' : '';
                fin.style.display = cur === steps.length - 1 ? 'flex' : 'none';
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
            back.addEventListener('click', function () { show(cur - 1); });
            next.addEventListener('click', function () { show(cur + 1); });

            // ---- Dokumen lama: tombol Hapus mencoret baris, mencabut centang keep_documents ----
            var oldRows = Array.prototype.slice.call(document.querySelectorAll('[data-old]'));
            function keptOld() {
                return oldRows.filter(function (r) { return r.querySelector('input').checked; }).length;
            }
            oldRows.forEach(function (row) {
                var cb = row.querySelector('input');
                var label = row.querySelector('span');
                cb.addEventListener('click', function () { /* dikendalikan manual di bawah */ });
                row.querySelector('label.rm').addEventListener('click', function (e) {
                    e.preventDefault();
                    cb.checked = !cb.checked;
                    row.classList.toggle('removed', !cb.checked);
                    label.textContent = cb.checked ? 'Hapus' : 'Batal hapus';
                    refreshCount();
                });
                row.classList.toggle('removed', !cb.checked);
                if (!cb.checked) { label.textContent = 'Batal hapus'; }
            });

            // ---- Dokumen baru: daftar nama + hapus per file (DataTransfer) ----
            var input = document.getElementById('pd-file');
            var list = document.getElementById('pd-new');
            var counter = document.getElementById('pd-doccount');

            function refreshCount() {
                var total = keptOld() + input.files.length;
                counter.textContent = '(' + total + '/' + MAX + ')';
            }
            function renderNew() {
                list.innerHTML = '';
                Array.prototype.slice.call(input.files).forEach(function (f, idx) {
                    var row = document.createElement('div');
                    row.className = 'pd-doc';
                    var name = document.createElement('span');
                    name.textContent = f.name + ' (' + Math.max(1, Math.round(f.size / 1024)) + ' KB)';
                    var rm = document.createElement('button');
                    rm.type = 'button';
                    rm.textContent = 'Hapus';
                    rm.addEventListener('click', function () {
                        var dt = new DataTransfer();
                        Array.prototype.slice.call(input.files).forEach(function (x, n) { if (n !== idx) dt.items.add(x); });
                        input.files = dt.files;
                        renderNew();
                    });
                    row.appendChild(name);
                    row.appendChild(rm);
                    list.appendChild(row);
                });
                refreshCount();
            }
            input.addEventListener('change', function () {
                if (keptOld() + input.files.length > MAX) {
                    alert('Maksimal ' + MAX + ' dokumen.');
                    input.value = '';
                }
                renderNew();
            });

            // ---- Hitung karakter bio ----
            var bio = document.getElementById('bio');
            var bioCount = document.getElementById('pd-biocount');
            function countBio() { bioCount.textContent = '(' + bio.value.length + '/1000)'; }
            bio.addEventListener('input', countBio);

            countBio();
            refreshCount();
            show(cur);
        })();
    </script>
@endsection