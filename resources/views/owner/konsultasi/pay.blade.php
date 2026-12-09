@extends('owner.layout')
@section('title', 'Pembayaran Konsultasi')

@push('styles')
    <style>
        .pay { max-width: 420px; margin: 0 auto; text-align: center; }
        .pay-card { background: #fff; border: 1px solid #f1e7d8; border-radius: 24px; padding: 26px 22px; }
        .pay h1 { font-size: 20px; font-weight: 800; color: var(--heading); margin: 0 0 4px; }
        .pay .amount { font-size: 30px; font-weight: 800; color: #F28C1B; margin: 8px 0 2px; }
        .pay .order { font-size: 12.5px; color: #94a3b8; }
        .qr-box { display: inline-block; padding: 14px; background: #fff; border: 2px dashed #F59E3D; border-radius: 18px; margin: 18px 0 10px; position: relative; }
        .qr-tag { position: absolute; top: -11px; left: 50%; transform: translateX(-50%); background: #F28C1B; color: #fff; font-size: 11px; font-weight: 700; padding: 3px 10px; border-radius: 999px; white-space: nowrap; }
        .timer { font-weight: 700; color: #b45309; font-size: 18px; font-variant-numeric: tabular-nums; }
        .hint { font-size: 13px; color: #64748b; margin: 6px 0 16px; }
        .btn-sim { width: 100%; border: 0; cursor: pointer; padding: 14px; border-radius: 14px; font: inherit; font-weight: 700; color: #fff; background: #16A34A; }
        .btn-sim:disabled { opacity: .5; }
    </style>
@endpush

@section('content')
    @php $rp = fn ($n) => 'Rp ' . number_format((float) $n, 0, ',', '.'); @endphp
    <div class="pay">
        <div class="pay-card">
            <h1>Bayar dengan QRIS</h1>
            <div class="amount">{{ $rp($pay->amount) }}</div>
            <div class="order">{{ $pay->order_id }}</div>

            <div class="qr-box">
                <span class="qr-tag">QRIS DUMMY</span>
                <div id="qr"></div>
            </div>

            <div>Selesaikan dalam <span class="timer" id="timer">--:--</span></div>
            <p class="hint">Jam yang kamu pilih ditahan selama waktu ini. Jika lewat, jam dilepas kembali.</p>

            @if (config('app.debug'))
                <button class="btn-sim" id="sim" type="button">Simulasi bayar (khusus pengembangan)</button>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <script>
        (function () {
            const csrf = @json(csrf_token());
            const room = @json(route('owner.konsultasi.room', $c->id));
            const expires = new Date(@json(\Carbon\Carbon::parse($pay->expires_at)->toIso8601String())).getTime();

            new QRCode(document.getElementById('qr'), { text: @json($pay->qr_string), width: 200, height: 200 });

            const timer = document.getElementById('timer');
            function tick() {
                const left = Math.max(0, Math.floor((expires - Date.now()) / 1000));
                timer.textContent = String(Math.floor(left / 60)).padStart(2, '0') + ':' + String(left % 60).padStart(2, '0');
                if (left === 0) location.reload();
            }
            tick(); setInterval(tick, 1000);

            // Tunggu status berubah (nanti dipicu webhook Midtrans, sekarang dipicu tombol simulasi)
            setInterval(async () => {
                const r = await fetch(@json(route('owner.konsultasi.status', $c->id)), { headers: { Accept: 'application/json' } });
                const j = await r.json();
                if (j.status !== 'menunggu_pembayaran') location.href = room;
            }, 3000);

            const sim = document.getElementById('sim');
            if (sim) sim.addEventListener('click', async () => {
                sim.disabled = true;
                const r = await fetch(@json(route('owner.konsultasi.simulate', $c->id)), {
                    method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
                });
                const j = await r.json();
                if (j.ok) location.href = room; else location.reload();
            });
        })();
    </script>
@endpush