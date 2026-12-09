@extends('owner.layout')
@section('title', 'Ruang Konsultasi')

@push('styles')
    <style>
        .rm { max-width: 720px; margin: 0 auto; display: flex; flex-direction: column; height: calc(100vh - 140px); min-height: 440px; }
        .rm-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 14px 18px; border-radius: 18px 18px 0 0; background: #FFF1DE; border: 1px solid #FBE3C4; }
        .rm-head b { color: var(--heading); }
        .rm-timer { font-weight: 800; font-size: 20px; color: #b45309; font-variant-numeric: tabular-nums; }
        .rm-state { padding: 10px 18px; font-size: 14px; background: #fff; border: 1px solid #f1e7d8; border-top: 0; color: #475569; }
        .rm-msgs { flex: 1; overflow-y: auto; padding: 16px; background: #fffdf9; border: 1px solid #f1e7d8; border-top: 0; display: flex; flex-direction: column; gap: 8px; }
        .bub { max-width: 78%; padding: 10px 14px; border-radius: 16px; font-size: 14.5px; line-height: 1.5; white-space: pre-wrap; word-break: break-word; }
        .bub.me { align-self: flex-end; background: #F59E3D; color: #fff; border-bottom-right-radius: 4px; }
        .bub.them { align-self: flex-start; background: #F1F5F9; color: #1e293b; border-bottom-left-radius: 4px; }
        .rm-form { display: flex; gap: 8px; padding: 12px; border: 1px solid #f1e7d8; border-top: 0; border-radius: 0 0 18px 18px; background: #fff; }
        .rm-form input { flex: 1; padding: 12px 14px; border: 1px solid #eadcc6; border-radius: 12px; font: inherit; }
        .rm-form button { border: 0; padding: 0 20px; border-radius: 12px; font: inherit; font-weight: 700; color: #fff; background: #F28C1B; cursor: pointer; }
        .rm-form input:disabled, .rm-form button:disabled { opacity: .5; cursor: not-allowed; }
        .rm-actions { display: none; gap: 8px; padding: 12px 18px; background: #fff; border: 1px solid #f1e7d8; border-top: 0; }
        .rm-actions button { border: 0; padding: 10px 16px; border-radius: 10px; font: inherit; font-weight: 700; cursor: pointer; }
    </style>
@endpush

@section('content')
    <div class="rm">
        <div class="rm-head">
            <div><b>Konsultasi</b><div style="font-size:13px;color:#64748b">Sesi 60 menit</div></div>
            <div class="rm-timer" id="timer">--:--</div>
        </div>
        <div class="rm-state" id="state">Memuat…</div>

        @if ($isVet)
            <div class="rm-actions" id="vetActions">
                <button type="button" id="btnAccept" style="background:#16A34A;color:#fff">Terima</button>
                <button type="button" id="btnReject" style="background:#F1F5F9;color:#475569">Tolak</button>
            </div>
        @endif

        <div class="rm-msgs" id="msgs"></div>
        <form class="rm-form" id="form">
            <input id="body" maxlength="2000" placeholder="Tulis pesan…" autocomplete="off" disabled>
            <button id="send" disabled>Kirim</button>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            const csrf = @json(csrf_token());
            const U = { msgs: @json(route('owner.konsultasi.messages', $c->id)), send: @json(route('owner.konsultasi.send', $c->id)) };
            const $ = id => document.getElementById(id);
            let offset = 0, startAt = 0, endAt = 0, status = '', lastCount = -1;

            const fmt = s => String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0');
            const serverNow = () => Date.now() + offset;

            function render() {
                const live = status === 'berlangsung' && serverNow() < endAt;
                $('body').disabled = $('send').disabled = !live;

                const txt = {
                    menunggu: 'Pembayaran diterima. Menunggu konfirmasi dokter.',
                    diterima: 'Dokter sudah menerima. Chat dibuka saat jam mulai.',
                    berlangsung: 'Sesi berlangsung.',
                    selesai: 'Sesi selesai. Terima kasih.',
                    ditolak: 'Dokter menolak jadwal ini. Dana dikembalikan.',
                    kedaluwarsa: 'Jadwal kedaluwarsa. Jika sudah bayar, dana dikembalikan.',
                    dibatalkan: 'Konsultasi dibatalkan.',
                }[status] || '';
                $('state').textContent = txt;

                const va = $('vetActions');
                if (va) va.style.display = status === 'menunggu' ? 'flex' : 'none';

                let left = 0;
                if (status === 'berlangsung') left = Math.floor((endAt - serverNow()) / 1000);
                else if (status === 'diterima' || status === 'menunggu') left = Math.floor((startAt - serverNow()) / 1000);
                $('timer').textContent = fmt(Math.max(0, left));
            }

            async function poll() {
                try {
                    const r = await fetch(U.msgs, { headers: { Accept: 'application/json' } });
                    const j = await r.json();
                    offset = new Date(j.now).getTime() - Date.now();
                    startAt = new Date(j.scheduled_at).getTime();
                    endAt = new Date(j.ends_at).getTime();
                    status = j.status;

                    if (j.messages.length !== lastCount) {
                        lastCount = j.messages.length;
                        const box = $('msgs'); box.innerHTML = '';
                        j.messages.forEach(m => {
                            const d = document.createElement('div');
                            d.className = 'bub ' + (m.sender_id === j.me ? 'me' : 'them');
                            d.textContent = m.body;
                            box.appendChild(d);
                        });
                        box.scrollTop = box.scrollHeight;
                    }
                    render();
                } catch (e) { /* abaikan, coba lagi 3 detik */ }
            }
            poll(); setInterval(poll, 3000); setInterval(render, 1000);

            $('form').addEventListener('submit', async e => {
                e.preventDefault();
                const body = $('body').value.trim(); if (!body) return;
                $('body').value = '';
                await fetch(U.send, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Content-Type': 'application/json', Accept: 'application/json' },
                    body: JSON.stringify({ body }),
                });
                poll();
            });

            @if ($isVet)
            $('btnAccept').onclick = async () => {
                await fetch(@json(route('vet.konsultasi.accept', $c->id)), { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf } });
                poll();
            };
            $('btnReject').onclick = async () => {
                const { value } = await Swal.fire({ title: 'Alasan menolak', input: 'text', showCancelButton: true, confirmButtonColor: '#F59E3D' });
                if (value === undefined) return;
                await fetch(@json(route('vet.konsultasi.reject', $c->id)), {
                    method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Content-Type': 'application/json' },
                    body: JSON.stringify({ reason: value }),
                });
                poll();
            };
            @endif
        })();
    </script>
@endpush