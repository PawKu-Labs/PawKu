@extends('owner.layout')
@section('title', 'Booking Konsultasi - ' . $clinic->name)

@push('styles')
    <style>
        .bkc-back { display: inline-flex; align-items: center; gap: 6px; font-size: 13px; font-weight: 600; color: var(--muted); text-decoration: none; margin-bottom: 14px; }
        .bkc-back:hover { color: var(--primary); }
        .bkc-head { display: flex; align-items: center; gap: 14px; margin-bottom: 22px; }
        .bkc-logo { width: 52px; height: 52px; border-radius: 14px; overflow: hidden; background: rgba(46, 158, 107, .12); display: flex; align-items: center; justify-content: center; font-size: 24px; flex-shrink: 0; }
        .bkc-logo img { width: 100%; height: 100%; object-fit: cover; }
        .bkc-step { padding: 20px; margin-bottom: 18px; }
        .bkc-step-title { font-size: 16px; font-weight: 700; color: var(--heading); margin-bottom: 4px; display: flex; align-items: center; gap: 8px; }
        .bkc-step-num { width: 24px; height: 24px; border-radius: 50%; background: var(--primary); color: #fff; font-size: 12px; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; }
        .bkc-step-sub { font-size: 13px; color: var(--muted); margin-bottom: 14px; }
        .bkc-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 12px; }
        .bkc-choice { position: relative; border: 1.5px solid var(--border); border-radius: 14px; padding: 14px; cursor: pointer; background: #fff; transition: border-color .15s, box-shadow .15s, background .15s; display: flex; flex-direction: column; gap: 8px; }
        .bkc-choice:hover { border-color: var(--primary); }
        .bkc-choice.selected { border-color: var(--primary); background: #f2fbf6; box-shadow: 0 0 0 3px rgba(46, 158, 107, .14); }
        .bkc-choice.disabled { opacity: .55; cursor: not-allowed; background: #f8fafc; }
        .bkc-doc-top { display: flex; gap: 12px; align-items: center; }
        .bkc-doc-ava { width: 48px; height: 48px; border-radius: 50%; overflow: hidden; background: rgba(46, 158, 107, .12); display: flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0; border: 2px solid rgba(46, 158, 107, .25); }
        .bkc-doc-ava img { width: 100%; height: 100%; object-fit: cover; }
        .bkc-pill { display: inline-block; font-size: 11px; font-weight: 600; padding: 3px 8px; border-radius: 999px; background: #f1f5f9; color: #334155; }
        .bkc-pill-ok { background: #dcfce7; color: #166534; }
        .bkc-pill-warn { background: #fef3c7; color: #92400e; }
        .bkc-slots-date { margin-top: 14px; }
        .bkc-slots-date-title { font-size: 13px; font-weight: 700; color: var(--heading); margin-bottom: 8px; }
        .bkc-slots-wrap { display: flex; flex-wrap: wrap; gap: 8px; }
        .bkc-slot { border: 1.5px solid var(--border); border-radius: 10px; padding: 8px 12px; background: #fff; cursor: pointer; font: inherit; font-size: 13px; font-weight: 600; color: var(--heading); text-align: left; transition: all .15s; }
        .bkc-slot:hover:not(:disabled) { border-color: var(--primary); color: var(--primary); }
        .bkc-slot.selected { border-color: var(--primary); background: var(--primary); color: #fff; }
        .bkc-slot:disabled { opacity: .48; cursor: not-allowed; background: #f1f5f9; color: #64748b; }
        .bkc-slot small { display: block; font-size: 11px; font-weight: 500; opacity: .85; }
        .bkc-state { padding: 18px; border-radius: 12px; background: #f8fafc; border: 1px dashed var(--border); text-align: center; font-size: 13px; color: var(--muted); }
        .bkc-state.error { background: #fef2f2; border-color: #fecaca; color: #b91c1c; }
        .bkc-input, .bkc-textarea { width: 100%; padding: 10px 12px; font: inherit; font-size: 13.5px; border: 1px solid var(--border); border-radius: 10px; background: #fff; color: var(--heading); }
        .bkc-input:focus, .bkc-textarea:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 3px rgba(46, 158, 107, .14); }
        .bkc-doc-detail-btn { align-self: flex-start; background: none; border: none; color: var(--primary); font-size: 12px; font-weight: 700; cursor: pointer; padding: 0; }
        .bkc-alert { padding: 12px 16px; border-radius: 12px; margin-bottom: 16px; font-size: 13.5px; font-weight: 600; }
        .bkc-alert-err { background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; }
    </style>
@endpush

@section('content')
    <a href="{{ route('petshops.show', $clinic->id) }}" class="bkc-back">← Kembali ke {{ $clinic->name }}</a>

    <div class="bkc-head">
        <div class="bkc-logo">
            @if ($clinic->image)
                <img src="{{ $clinic->image }}" alt="{{ $clinic->name }}">
            @else
                🏥
            @endif
        </div>
        <div>
            <h1 class="page-title" style="margin-bottom:2px;">Booking Konsultasi Online</h1>
            <p class="page-sub" style="margin:0;">{{ $clinic->name }}@if ($clinic->address) · {{ $clinic->address }}@endif</p>
        </div>
    </div>

    @if (session('error'))
        <div class="bkc-alert bkc-alert-err">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="bkc-alert bkc-alert-err">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('owner.bookings.store') }}" id="bookingForm">
        @csrf
        <input type="hidden" name="mitra_id" value="{{ $clinic->id }}">
        <input type="hidden" name="service_id" id="inputServiceId" value="{{ old('service_id', $selectedServiceId) }}">
        <input type="hidden" name="doctor_id" id="inputDoctorId" value="{{ old('doctor_id', $selectedDoctorId) }}">
        <input type="hidden" name="slot_id" id="inputSlotId" value="{{ old('slot_id') }}">

        {{-- STEP 1: PILIH LAYANAN --}}
        <div class="card bkc-step">
            <div class="bkc-step-title"><span class="bkc-step-num">1</span> Pilih Layanan Konsultasi</div>
            <div class="bkc-step-sub">Pilih layanan yang tersedia di klinik ini.</div>

            @if ($services->isEmpty())
                <div class="bkc-state">Klinik ini belum memiliki layanan aktif.</div>
            @else
                <div class="bkc-grid" id="serviceGrid">
                    @foreach ($services as $svc)
                        <div class="bkc-choice {{ old('service_id', $selectedServiceId) === $svc->id ? 'selected' : '' }}"
                            data-service-id="{{ $svc->id }}" onclick="selectService('{{ $svc->id }}', this)">
                            <div style="font-weight:700; color:var(--heading);">{{ $svc->name }}</div>
                            <div style="font-size:13px; color:var(--primary); font-weight:700;">
                                {{ $svc->price !== null ? 'Rp '.number_format((float) $svc->price, 0, ',', '.') : 'Gratis / Tanya Klinik' }}
                            </div>
                            @if ($svc->duration_minutes)
                                <div style="font-size:12px; color:var(--muted);">⏱️ {{ $svc->duration_minutes }} menit</div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- STEP 2: PILIH DOKTER --}}
        <div class="card bkc-step">
            <div class="bkc-step-title"><span class="bkc-step-num">2</span> Pilih Dokter Hewan</div>
            <div class="bkc-step-sub">Hanya dokter yang terverifikasi dan aktif di klinik ini yang dapat dipilih.</div>

            @if ($doctors->isEmpty())
                <div class="bkc-state">Belum ada dokter hewan yang aktif dan terverifikasi di klinik ini.</div>
            @else
                <div class="bkc-grid" id="doctorGrid">
                    @foreach ($doctors as $doc)
                        @php
                            $isSelected = old('doctor_id', $selectedDoctorId) === $doc->user_id;
                            $disabled = ! $doc->has_schedule;
                        @endphp
                        <div class="bkc-choice {{ $isSelected ? 'selected' : '' }} {{ $disabled ? 'disabled' : '' }}"
                            data-doctor-id="{{ $doc->user_id }}"
                            @if (! $disabled) onclick="selectDoctor('{{ $doc->user_id }}', this)" @endif>
                            <div class="bkc-doc-top">
                                <div class="bkc-doc-ava">
                                    @if (!empty($doc->avatar_url))
                                        <img src="{{ $doc->avatar_url }}" alt="{{ $doc->display_name }}">
                                    @else
                                        🩺
                                    @endif
                                </div>
                                <div style="min-width:0; flex:1;">
                                    <div style="font-weight:700; font-size:14px; color:var(--heading);">{{ $doc->full_display_name }}</div>
                                    <div style="font-size:12px; color:var(--primary); font-weight:600;">
                                        {{ $doc->specialization ?: 'Dokter Hewan Umum' }}
                                    </div>
                                    <div style="font-size:11.5px; color:var(--muted); margin-top:2px;">
                                        @if ($doc->experience_years !== null)
                                            {{ $doc->experience_years }} thn pengalaman
                                        @endif
                                        @if ($doc->avg_rating !== null)
                                            · ★ {{ number_format($doc->avg_rating, 1) }} ({{ $doc->review_count }})
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div style="display:flex; flex-wrap:wrap; gap:5px;">
                                @if ($doc->has_schedule)
                                    <span class="bkc-pill bkc-pill-ok">Tersedia</span>
                                    @foreach ($doc->schedules->take(3) as $sch)
                                        <span class="bkc-pill">{{ $sch->day_label }} {{ $sch->time_label }}</span>
                                    @endforeach
                                @else
                                    <span class="bkc-pill bkc-pill-warn">Jadwal praktik belum tersedia</span>
                                @endif
                            </div>

                            <button type="button" class="bkc-doc-detail-btn"
                                onclick="event.stopPropagation(); showDoctorDetail(@js($doc))">
                                Lihat profil &amp; jadwal lengkap
                            </button>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- STEP 3: PILIH TANGGAL & SLOT WAKTU --}}
        <div class="card bkc-step">
            <div class="bkc-step-title"><span class="bkc-step-num">3</span> Pilih Tanggal &amp; Slot Waktu</div>
            <div class="bkc-step-sub">Slot yang tidak sesuai jadwal dokter atau sudah penuh tidak dapat dipilih.</div>

            <div id="slotsContainer">
                <div class="bkc-state">Pilih layanan dan dokter terlebih dahulu untuk melihat jadwal yang tersedia.</div>
            </div>
        </div>

        {{-- STEP 4: DATA KUCING & CATATAN --}}
        <div class="card bkc-step">
            <div class="bkc-step-title"><span class="bkc-step-num">4</span> Pilih Kucing &amp; Catatan</div>
            <div class="bkc-step-sub">Lengkapi detail pasien sebelum mengirim booking.</div>

            @if ($cats->isEmpty())
                <div class="bkc-state">
                    Anda belum memiliki profil kucing.
                    <a href="{{ route('owner.cats.create') }}" style="color:var(--primary); font-weight:700;">Tambah Kucing Sekarang →</a>
                </div>
            @else
                <div style="display:grid; gap:14px;">
                    <div>
                        <label for="cat_id" style="display:block; font-size:13px; font-weight:700; margin-bottom:6px; color:var(--heading);">Kucing</label>
                        <select name="cat_id" id="cat_id" class="bkc-input" required>
                            <option value="">— Pilih kucing —</option>
                            @foreach ($cats as $cat)
                                <option value="{{ $cat->id }}" @selected(old('cat_id') === $cat->id)>
                                    {{ $cat->name }}@if ($cat->breed) ({{ $cat->breed }})@endif
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="notes" style="display:block; font-size:13px; font-weight:700; margin-bottom:6px; color:var(--heading);">Keluhan / Catatan untuk Dokter (Opsional)</label>
                        <textarea name="notes" id="notes" rows="3" maxlength="500" class="bkc-textarea"
                            placeholder="Contoh: Nafsu makan menurun sejak kemarin, bersin-bersin...">{{ old('notes') }}</textarea>
                    </div>

                    <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:4px;">
                        <a href="{{ route('petshops.show', $clinic->id) }}" class="btn btn-outline">Batal</a>
                        <button type="submit" class="btn btn-primary" id="submitBtn"
                            @disabled($services->isEmpty() || $doctors->isEmpty() || $cats->isEmpty())>
                            Kirim Booking Konsultasi
                        </button>
                    </div>
                </div>
            @endif
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        (function () {
            const slotsUrl = @js(route('owner.bookings.slots', $clinic->id));
            const inputService = document.getElementById('inputServiceId');
            const inputDoctor = document.getElementById('inputDoctorId');
            const inputSlot = document.getElementById('inputSlotId');
            const slotsContainer = document.getElementById('slotsContainer');

            window.selectService = function (id, el) {
                inputService.value = id;
                inputSlot.value = '';
                document.querySelectorAll('#serviceGrid .bkc-choice').forEach(c => c.classList.remove('selected'));
                el.classList.add('selected');
                loadSlots();
            };

            window.selectDoctor = function (id, el) {
                inputDoctor.value = id;
                inputSlot.value = '';
                document.querySelectorAll('#doctorGrid .bkc-choice').forEach(c => c.classList.remove('selected'));
                el.classList.add('selected');
                loadSlots();
            };

            window.selectSlot = function (id, btn) {
                inputSlot.value = id;
                document.querySelectorAll('.bkc-slot').forEach(b => b.classList.remove('selected'));
                btn.classList.add('selected');
            };

            window.showDoctorDetail = function (doc) {
                const schedules = (doc.schedules || []).map(s => `<li>${s.day_label}: ${s.time_label}</li>`).join('');
                const html = `
                    <div style="text-align:left; font-size:13.5px; line-height:1.55;">
                        ${doc.specialization ? `<p><strong>Spesialisasi:</strong> ${doc.specialization}</p>` : ''}
                        ${doc.experience_years !== null ? `<p><strong>Pengalaman:</strong> ${doc.experience_years} tahun</p>` : ''}
                        ${doc.avg_rating !== null ? `<p><strong>Rating:</strong> ★ ${doc.avg_rating} (${doc.review_count} ulasan)</p>` : ''}
                        ${doc.bio ? `<p style="margin-top:8px;">${doc.bio}</p>` : ''}
                        <p style="margin-top:10px;"><strong>Jadwal Praktik:</strong></p>
                        ${schedules ? `<ul style="margin:4px 0 0 18px;">${schedules}</ul>` : '<p style="color:#64748b;">Belum ada jadwal.</p>'}
                    </div>
                `;
                Swal.fire({ title: doc.full_display_name, html, confirmButtonColor: '#2E9E6B', confirmButtonText: 'Tutup' });
            };

            async function loadSlots() {
                const serviceId = inputService.value;
                const doctorId = inputDoctor.value;
                if (!serviceId || !doctorId) {
                    slotsContainer.innerHTML = '<div class="bkc-state">Pilih layanan dan dokter terlebih dahulu untuk melihat jadwal yang tersedia.</div>';
                    return;
                }

                slotsContainer.innerHTML = '<div class="bkc-state">⏳ Memuat jadwal dan ketersediaan slot dokter...</div>';

                try {
                    const url = `${slotsUrl}?service_id=${encodeURIComponent(serviceId)}&doctor_id=${encodeURIComponent(doctorId)}`;
                    const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                    const data = await res.json();
                    if (!res.ok) {
                        throw new Error(data.message || 'Gagal memuat slot waktu.');
                    }

                    const slots = data.slots || [];
                    if (slots.length === 0) {
                        slotsContainer.innerHTML = '<div class="bkc-state">Belum ada slot waktu yang dibuka untuk layanan ini dalam 14 hari ke depan.</div>';
                        return;
                    }

                    const byDate = {};
                    slots.forEach(s => {
                        if (!byDate[s.date]) byDate[s.date] = { label: s.date_label, items: [] };
                        byDate[s.date].items.push(s);
                    });

                    const selectedSlotId = inputSlot.value;
                    let html = '';
                    Object.keys(byDate).forEach(dateKey => {
                        const group = byDate[dateKey];
                        html += `<div class="bkc-slots-date"><div class="bkc-slots-date-title">📅 ${group.label}</div><div class="bkc-slots-wrap">`;
                        group.items.forEach(s => {
                            const isSel = selectedSlotId === s.id ? 'selected' : '';
                            const sub = s.available ? `Sisa ${s.remaining_capacity} kuota` : (s.unavailable_reason || 'Tidak tersedia');
                            html += `<button type="button" class="bkc-slot ${isSel}" ${s.available ? '' : 'disabled'} onclick="selectSlot('${s.id}', this)">
                                ${s.time_label}<small>${sub}</small>
                            </button>`;
                        });
                        html += '</div></div>';
                    });
                    slotsContainer.innerHTML = html;
                } catch (err) {
                    slotsContainer.innerHTML = `<div class="bkc-state error">⚠️ ${err.message}</div>`;
                }
            }

            document.getElementById('bookingForm')?.addEventListener('submit', function (e) {
                if (!inputService.value || !inputDoctor.value || !inputSlot.value) {
                    e.preventDefault();
                    Swal.fire({
                        icon: 'warning',
                        title: 'Pilihan Belum Lengkap',
                        text: 'Silakan pilih layanan, dokter hewan, dan slot waktu yang tersedia terlebih dahulu.',
                        confirmButtonColor: '#2E9E6B'
                    });
                }
            });

            if (inputService.value && inputDoctor.value) {
                loadSlots();
            }
        })();
    </script>
@endpush
