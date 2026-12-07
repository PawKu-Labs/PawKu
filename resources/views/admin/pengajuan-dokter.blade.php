@extends('admin.layout')
@section('title', 'Pengajuan Dokter')

@push('styles')
    <style>
        .va-tabs { display: flex; gap: 8px; flex-wrap: wrap; margin: 4px 0 18px; }
        .va-tab {
            display: inline-flex; align-items: center; gap: 8px; padding: 8px 16px; border-radius: 999px;
            border: 1px solid var(--border); background: #fff; color: var(--body);
            font-size: 13px; font-weight: 600; text-decoration: none; transition: .2s;
        }
        .va-tab:hover { background: #f1f5f9; }
        .va-tab.active { background: var(--heading); border-color: var(--heading); color: #fff; }
        .va-tab .n { font-size: 11px; font-weight: 700; padding: 1px 8px; border-radius: 999px; background: rgba(0, 0, 0, .07); }
        .va-tab.active .n { background: rgba(255, 255, 255, .22); color: #fff; }

        .va-list { display: flex; flex-direction: column; gap: 14px; }
        .va-card { background: #fff; border: 1px solid var(--border); border-radius: 16px; overflow: hidden; }
        .va-head { display: flex; align-items: center; gap: 14px; padding: 16px 20px; border-bottom: 1px solid #f1f5f9; }
        .va-avatar {
            width: 48px; height: 48px; border-radius: 14px; background: #e0f2fe; color: #0369a1;
            display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 18px;
            overflow: hidden; flex-shrink: 0;
        }
        .va-avatar img { width: 100%; height: 100%; object-fit: cover; }
        .va-who { flex: 1; min-width: 0; }
        .va-name { font-weight: 700; font-size: 16px; color: var(--heading); }
        .va-sub { font-size: 12.5px; color: var(--muted); margin-top: 2px; word-break: break-word; }

        .va-info { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 16px; padding: 16px 20px; }
        .va-lbl { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .6px; color: var(--muted); margin-bottom: 4px; }
        .va-val { font-size: 14px; font-weight: 600; color: var(--heading); word-break: break-word; }
        .va-missing { color: #be123c; font-weight: 600; }
        .va-expired { color: #be123c; }

        .va-bio { margin: 0 20px 16px; padding: 12px 14px; background: #f8fafc; border-radius: 10px; font-size: 13px; line-height: 1.55; color: var(--body); }
        .va-docs { margin: 0 20px 16px; display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }
        .va-doc {
            display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 8px;
            border: 1px solid var(--border); background: #fff; font-size: 12.5px; font-weight: 600;
            color: #0369a1; text-decoration: none;
        }
        .va-doc:hover { background: #f0f9ff; }

        .va-note { margin: 0 20px 16px; padding: 10px 14px; border-radius: 10px; font-size: 13px; line-height: 1.5; }
        .va-note.warn { background: #fff7ed; color: #c2410c; }
        .va-note.bad { background: #fff1f2; color: #be123c; }

        .va-foot { display: flex; gap: 10px; flex-wrap: wrap; padding: 14px 20px; border-top: 1px solid #f1f5f9; background: #fafbfc; }
        .va-foot form { margin: 0; }
        .va-btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 6px; padding: 10px 18px;
            border-radius: 10px; font: inherit; font-size: 13.5px; font-weight: 700; cursor: pointer;
            border: 1px solid transparent; transition: .2s;
        }
        .va-btn:disabled { opacity: .45; cursor: not-allowed; }
        .va-btn-ok { background: #16a34a; color: #fff; }
        .va-btn-ok:hover:not(:disabled) { filter: brightness(.92); }
        .va-btn-bad { background: #fff; border-color: #dc2626; color: #dc2626; }
        .va-btn-bad:hover { background: #fef2f2; }

        .va-empty { text-align: center; padding: 48px 20px; color: var(--muted); }
        .va-empty .ico { font-size: 40px; margin-bottom: 8px; }
        .va-pager { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-top: 16px; font-size: 13px; color: var(--muted); }
        .va-pager a { text-decoration: none; }
    </style>
@endpush

@section('content')
    @php
        $tabs = ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'];
        $pill = [
            'pending' => ['Menunggu Persetujuan', 'p-pending'],
            'approved' => ['Disetujui', 'p-approved'],
            'rejected' => ['Ditolak', 'p-rejected'],
        ];
        $statusUrl = fn ($id) => route('admin.vet_applications.status', ['id' => $id]);
    @endphp

    <div>
        <h1 class="page-title">Pengajuan Praktik Dokter Hewan</h1>
        <p class="page-sub">Periksa data legalitas dan dokumen yang diajukan dokter. Dokter yang disetujui baru bisa bergabung ke klinik dan menerima undangan.</p>
    </div>

    <div class="va-tabs">
        @foreach ($tabs as $key => $label)
            <a href="{{ route('admin.vet_applications', ['status' => $key]) }}" class="va-tab {{ $status === $key ? 'active' : '' }}">
                {{ $label }} <span class="n">{{ number_format((int) ($counts[$key] ?? 0)) }}</span>
            </a>
        @endforeach
    </div>

    @if ($applications->isEmpty())
        <div class="card va-empty">
            <div class="ico">📋</div>
            <div style="font-weight:700;color:var(--heading);margin-bottom:4px;">
                @if ($status === 'pending') Tidak ada pengajuan yang menunggu
                @elseif ($status === 'approved') Belum ada pengajuan yang disetujui
                @else Belum ada pengajuan yang ditolak
                @endif
            </div>
            <div style="font-size:13px;">Pengajuan muncul di sini setelah dokter menekan tombol kirim di formulir pengajuan.</div>
        </div>
    @else
        <div class="va-list">
            @foreach ($applications as $a)
                @php
                    $name = $a->title_name ?: ($a->full_name ?: ($a->username ?: 'Tanpa nama'));
                    $hasStr = trim((string) $a->str_number) !== '';
                    $hasSip = trim((string) $a->sip_number) !== '';
                    $expired = !empty($a->license_expires_at) && \Carbon\Carbon::parse($a->license_expires_at)->isPast();
                    $docCount = count($a->doc_list);
                    $ready = $hasStr && $hasSip && !$expired;
                    [$pillLabel, $pillClass] = $pill[$a->application_status] ?? ['Menunggu Persetujuan', 'p-pending'];
                @endphp
                <article class="va-card">
                    <div class="va-head">
                        <div class="va-avatar">
                            @if (!empty($a->avatar_url))
                                <img src="{{ $a->avatar_url }}" alt="">
                            @else
                                {{ strtoupper(mb_substr($name, 0, 1)) }}
                            @endif
                        </div>
                        <div class="va-who">
                            <div class="va-name">{{ $name }}</div>
                            <div class="va-sub">{{ $a->account_email ?? '' }}</div>
                        </div>
                        <span class="pill {{ $pillClass }}">{{ $pillLabel }}</span>
                    </div>

                    <div class="va-info">
                        <div>
                            <div class="va-lbl">Nomor STR</div>
                            <div class="va-val">@if ($hasStr){{ $a->str_number }}@else<span class="va-missing">Belum diisi</span>@endif</div>
                        </div>
                        <div>
                            <div class="va-lbl">Nomor SIP</div>
                            <div class="va-val">@if ($hasSip){{ $a->sip_number }}@else<span class="va-missing">Belum diisi</span>@endif</div>
                        </div>
                        <div>
                            <div class="va-lbl">Penerbit / Masa berlaku</div>
                            <div class="va-val {{ $expired ? 'va-expired' : '' }}">
                                {{ $a->license_issuer ?: '-' }}
                                @if (!empty($a->license_expires_at))
                                    · s.d. {{ \Carbon\Carbon::parse($a->license_expires_at)->format('d M Y') }}{{ $expired ? ' (habis)' : '' }}
                                @endif
                            </div>
                        </div>
                        <div>
                            <div class="va-lbl">Spesialisasi</div>
                            <div class="va-val">{{ $a->specialization ?: '-' }}</div>
                        </div>
                        <div>
                            <div class="va-lbl">Pendidikan</div>
                            <div class="va-val">{{ $a->university ?: '-' }}@if (!empty($a->graduation_year)) ({{ $a->graduation_year }})@endif</div>
                        </div>
                        <div>
                            <div class="va-lbl">Pengalaman</div>
                            <div class="va-val">{{ isset($a->experience_years) ? $a->experience_years . ' tahun' : '-' }}</div>
                        </div>
                        <div>
                            <div class="va-lbl">Bahasa</div>
                            <div class="va-val">{{ count($a->language_list) ? implode(', ', $a->language_list) : '-' }}</div>
                        </div>
                        <div>
                            <div class="va-lbl">Layanan</div>
                            <div class="va-val">{{ count($a->service_list) ? implode(', ', $a->service_list) : '-' }}</div>
                        </div>
                        <div>
                            <div class="va-lbl">Terakhir diperbarui</div>
                            <div class="va-val">{{ \Carbon\Carbon::parse($a->updated_at)->timezone('Asia/Jakarta')->format('d M Y H:i') }}</div>
                        </div>
                    </div>

                    @if (!empty($a->bio))
                        <div class="va-bio">{{ $a->bio }}</div>
                    @endif

                    <div class="va-docs">
                        <span class="va-lbl" style="margin:0;">Dokumen ({{ $docCount }})</span>
                        @forelse ($a->doc_list as $doc)
                            <a class="va-doc" target="_blank" rel="noopener"
                                href="{{ route('admin.vet_applications.document', ['id' => $a->id, 'path' => $doc['path']]) }}">
                                📎 {{ $doc['name'] }}
                            </a>
                        @empty
                            <span class="va-missing" style="font-size:13px;">Belum ada dokumen</span>
                        @endforelse
                    </div>

                    @if ($a->application_status === 'pending' && !$ready)
                        <div class="va-note warn">
                            @if (!$hasStr || !$hasSip)
                                Nomor {{ !$hasStr && !$hasSip ? 'STR dan SIP' : (!$hasStr ? 'STR' : 'SIP') }} belum diisi, pengajuan belum bisa disetujui.
                            @else
                                Masa berlaku STR/SIP sudah habis, pengajuan belum bisa disetujui. Tolak dan minta dokter memperbaruinya.
                            @endif
                        </div>
                    @endif

                    @if ($a->application_status === 'rejected' && !empty($a->rejection_reason))
                        <div class="va-note bad"><strong>Alasan penolakan:</strong> {{ $a->rejection_reason }}</div>
                    @endif

                    @if ($a->application_status === 'pending')
                        <div class="va-foot">
                            <form method="POST" action="{{ $statusUrl($a->id) }}">
                                @csrf
                                <input type="hidden" name="status" value="approved">
                                <button type="button" class="va-btn va-btn-ok" @disabled(!$ready)
                                    onclick="confirmAction(this.form, {{ Js::from('Setujui praktik ' . $name . '? Setelah itu dokter bisa bergabung ke klinik dan menerima undangan.') }}, false)">
                                    ✓ Setujui
                                </button>
                            </form>
                            <form method="POST" action="{{ $statusUrl($a->id) }}">
                                @csrf
                                <input type="hidden" name="status" value="rejected">
                                <button type="button" class="va-btn va-btn-bad"
                                    onclick="promptReject(this.form, { title: {{ Js::from('Tolak pengajuan ' . $name . '?') }}, placeholder: 'Tuliskan alasan penolakan agar dokter bisa memperbaiki data...', required: true, confirmText: 'Ya, tolak pengajuan' })">
                                    ✕ Tolak
                                </button>
                            </form>
                        </div>
                    @endif
                </article>
            @endforeach
        </div>

        <div class="va-pager">
            <div>@if ($applications->previousPageUrl())<a class="btn btn-outline" href="{{ $applications->previousPageUrl() }}">← Sebelumnya</a>@endif</div>
            <span>Halaman {{ $applications->currentPage() }}</span>
            <div>@if ($applications->hasMorePages())<a class="btn btn-outline" href="{{ $applications->nextPageUrl() }}">Berikutnya →</a>@endif</div>
        </div>
    @endif
@endsection