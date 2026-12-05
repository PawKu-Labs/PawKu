<style>
        :root {
            --ps-primary: #F28C1B;
            --ps-primary-l: #F59E3D;
            --ps-soft: #FFF1DE;
            --ps-text: #1f2937;
            --ps-muted: #6b7280;
            --ps-line: #eee3d3;
            --ps-warn: #f59e0b;
            --ps-danger: #ef4444;
            --ps-green: #16A34A;
            --ps-grad: linear-gradient(135deg, #F59E3D, #F28C1B);
        }

        .ps-page { max-width: 1100px; margin: 0 auto; padding: 96px 20px 72px; font-family: inherit; color: var(--ps-text); }
        .ps-back { display: inline-flex; align-items: center; gap: 6px; font-size: 14px; color: var(--ps-muted); text-decoration: none; margin-bottom: 14px; }
        .ps-back:hover { color: var(--ps-primary); }
        .ps-sub { color: var(--ps-muted); margin: 0; font-size: 14px; }

        .ps-btn { display: inline-flex; align-items: center; justify-content: center; gap: 6px; padding: 11px 18px; border-radius: 14px; border: 0; font: inherit; font-size: 14px; font-weight: 700; cursor: pointer; text-decoration: none; }
        .ps-btn-primary { background: var(--ps-grad); color: #fff; box-shadow: 0 6px 14px rgba(245,158,61,.3); }
        .ps-btn-soft { background: var(--ps-soft); color: var(--ps-primary); }

        /* ---------- HERO (daftar) ---------- */
        .ps-hero-top { position: relative; overflow: hidden; border-radius: 24px; padding: 34px 36px 28px; background: linear-gradient(120deg, #FFF3E3 0%, #FFE4C2 100%); border: 1px solid #FBE3C4; }
        .ps-title { margin: 0; font-size: clamp(26px, 4vw, 40px); line-height: 1.1; font-weight: 800; max-width: 460px; }
        .ps-hero-top .ps-sub { margin: 12px 0 22px; max-width: 440px; color: #6b5a47; font-size: 14.5px; }
        .ps-hero-top .art { position: absolute; right: 28px; bottom: -8px; font-size: clamp(90px, 14vw, 170px); line-height: 1; filter: drop-shadow(0 10px 18px rgba(0,0,0,.12)); }
        .ps-hero-top .paw { position: absolute; right: 26%; top: 18px; opacity: .18; font-size: 44px; transform: rotate(-15deg); }

        .ps-search { display: flex; align-items: center; gap: 10px; background: #fff; border-radius: 16px; padding: 6px 6px 6px 16px; box-shadow: 0 8px 22px rgba(245,158,61,.18); max-width: 620px; position: relative; z-index: 2; }
        .ps-search svg { width: 20px; height: 20px; color: #94a3b8; flex: none; }
        .ps-search input { flex: 1; min-width: 0; border: 0; outline: 0; font: inherit; font-size: 14.5px; padding: 10px 0; background: transparent; }
        .ps-search .ps-btn { padding: 11px 20px; border-radius: 12px; }

        .ps-types { display: flex; gap: 10px; overflow-x: auto; padding: 18px 2px 6px; scrollbar-width: none; }
        .ps-types::-webkit-scrollbar { display: none; }
        .ps-type { flex: none; padding: 9px 22px; border-radius: 999px; background: #fff; border: 1px solid var(--ps-line); color: #475569; font-size: 14px; font-weight: 500; text-decoration: none; transition: .2s; }
        .ps-type:hover { border-color: var(--ps-primary-l); color: var(--ps-primary); }
        .ps-type.on { background: var(--ps-grad); color: #fff; border-color: transparent; font-weight: 700; box-shadow: 0 6px 14px rgba(245,158,61,.35); }
        .ps-count { margin: 14px 2px 12px; font-size: 13.5px; color: var(--ps-muted); }

        /* ---------- KARTU DAFTAR ---------- */
        .ps-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 440px), 1fr)); gap: 16px; }
        .ps-card { display: flex; align-items: center; gap: 16px; padding: 14px; background: #fff; border-radius: 20px; border: 1px solid #f1e7d8; text-decoration: none; color: inherit; transition: transform .2s, box-shadow .2s, border-color .2s; }
        .ps-card:hover { transform: translateY(-3px); box-shadow: 0 12px 28px rgba(245,158,61,.18); border-color: var(--ps-primary-l); }
        .ps-thumb { flex: none; width: 104px; height: 124px; border-radius: 16px; overflow: hidden; display: flex; align-items: center; justify-content: center; font-size: 40px; }
        .ps-thumb img { width: 100%; height: 100%; object-fit: cover; }
        .ps-card-body { min-width: 0; flex: 1; }
        .ps-card-name { font-weight: 800; font-size: 17px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .ps-addr { font-size: 13px; color: var(--ps-muted); margin-top: 8px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .ps-pill { display: inline-flex; align-items: center; gap: 5px; padding: 4px 11px; border-radius: 20px; font-size: 12px; font-weight: 700; margin-top: 6px; }
        .ps-rate { font-size: 13px; font-weight: 700; color: #b45309; margin-top: 8px; }
        .ps-rate small { color: #94a3b8; font-weight: 500; }
        .ps-go { flex: none; width: 40px; height: 40px; border-radius: 50%; background: var(--ps-soft); color: var(--ps-primary); display: flex; align-items: center; justify-content: center; }
        .ps-go svg { width: 18px; height: 18px; }
        .ps-card:hover .ps-go { background: var(--ps-primary-l); color: #fff; }

        .ps-empty { text-align: center; padding: 56px 20px; background: #fff; border: 1px dashed var(--ps-line); border-radius: 20px; }
        .ps-empty .ico { width: 96px; height: 96px; border-radius: 50%; margin: 0 auto 16px; display: flex; align-items: center; justify-content: center; font-size: 42px; background: var(--ps-soft); }
        .ps-pager { display: flex; justify-content: center; align-items: center; gap: 14px; margin-top: 26px; font-size: 13px; color: var(--ps-muted); }

        /* ---------- DETAIL ---------- */
        .ps-wrap { max-width: 880px; margin: 0 auto; }
        .ps-head { display: flex; gap: 24px; align-items: center; flex-wrap: wrap; padding: 22px; border-radius: 24px; background: linear-gradient(120deg, #FFF7EC 0%, #FFE9CC 100%); border: 1px solid #FBE3C4; }
        .ps-photo { width: 148px; height: 176px; border-radius: 20px; overflow: hidden; flex: none; display: flex; align-items: center; justify-content: center; font-size: 56px; box-shadow: 0 10px 24px rgba(245,158,61,.3); }
        .ps-photo img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .ps-info { flex: 1; min-width: 240px; }
        .ps-name { font-size: clamp(22px, 3vw, 28px); font-weight: 800; margin: 0 0 2px; overflow-wrap: anywhere; }
        .ps-pills { display: flex; gap: 8px; flex-wrap: wrap; }
        .ps-pills .ps-pill { margin-top: 8px; }
        .ps-line { display: flex; align-items: flex-start; gap: 8px; margin-top: 12px; font-size: 14.5px; color: #475569; }
        .ps-actions { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 16px; }
        .ps-action { padding: 10px 18px; border-radius: 999px; font-size: 13.5px; font-weight: 700; text-decoration: none; }

        .ps-tabs { display: flex; margin: 22px 0 0; border-bottom: 2px solid var(--ps-line); overflow-x: auto; scrollbar-width: none; }
        .ps-tab { flex: 1 0 auto; text-align: center; padding: 13px 14px; border: 0; background: none; cursor: pointer; font: inherit; font-size: 15px; font-weight: 600; color: #64748b; position: relative; white-space: nowrap; }
        .ps-tab.on { color: var(--ps-primary); }
        .ps-tab.on::after { content: ''; position: absolute; left: 0; right: 0; bottom: -2px; height: 3px; border-radius: 3px; background: var(--ps-primary-l); }
        .ps-panel { display: none; padding: 22px 2px 4px; }
        .ps-panel.on { display: block; }
        .ps-section { margin-bottom: 24px; }
        .ps-h2 { font-size: 18px; font-weight: 800; margin: 0 0 10px; }

        .ps-box { background: #fff; border: 1px solid #f1e7d8; border-radius: 18px; padding: 16px; font-size: 14px; line-height: 1.6; }
        .ps-box-warn { background: rgba(245,158,11,.10); border-color: rgba(245,158,11,.35); }
        .ps-lock { text-align: center; color: var(--ps-muted); }

        .ps-gallery { display: flex; gap: 8px; overflow-x: auto; padding-bottom: 4px; }
        .ps-gallery img { flex: none; width: 96px; height: 96px; border-radius: 14px; object-fit: cover; cursor: zoom-in; }

        .ps-hours-row { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #f3eadb; font-size: 14px; }
        .ps-hours-row:last-child { border-bottom: 0; }
        .ps-hours-row.today { font-weight: 800; color: var(--ps-primary); }

        .ps-service { display: flex; align-items: center; gap: 14px; background: #fff; border: 1px solid #f1e7d8; border-radius: 16px; padding: 14px; margin-bottom: 10px; }
        .ps-service-ico { width: 44px; height: 44px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 20px; flex: none; }

        .ps-review { background: #fff; border: 1px solid #f1e7d8; border-radius: 18px; padding: 14px; margin-bottom: 10px; }
        .ps-avatar { width: 38px; height: 38px; border-radius: 50%; background: var(--ps-grad); color: #fff; display: flex; align-items: center; justify-content: center; font-weight: 800; flex: none; }
        .ps-stars { color: var(--ps-warn); letter-spacing: 1px; }
        .ps-bar { height: 6px; border-radius: 6px; background: #f1e9dc; overflow: hidden; flex: 1; }
        .ps-bar > span { display: block; height: 100%; background: var(--ps-warn); }
        .ps-chips { display: flex; gap: 8px; flex-wrap: wrap; margin: 14px 0; }
        .ps-chip { padding: 7px 16px; border-radius: 20px; border: 1px solid var(--ps-line); font-size: 12.5px; font-weight: 700; color: var(--ps-muted); text-decoration: none; background: #fff; }
        .ps-chip.on { background: var(--ps-grad); border-color: transparent; color: #fff; }

        .ps-cta { position: sticky; bottom: 14px; margin-top: 22px; z-index: 5; }
        .ps-cta a { display: flex; align-items: center; justify-content: center; gap: 10px; padding: 16px; border-radius: 16px; font-size: 16px; font-weight: 700; color: #fff; text-decoration: none; background: var(--ps-grad); box-shadow: 0 10px 24px rgba(245,158,61,.4); }

        dialog.ps-lb { border: 0; padding: 0; background: transparent; max-width: 96vw; max-height: 96vh; }
        dialog.ps-lb::backdrop { background: rgba(0,0,0,.85); }
        dialog.ps-lb img { max-width: 96vw; max-height: 90vh; display: block; margin: auto; border-radius: 12px; }
        .ps-lb-bar { display: flex; justify-content: space-between; margin-top: 8px; }
        .ps-lb-bar button { background: rgba(255,255,255,.92); border: 0; border-radius: 20px; padding: 8px 16px; font: inherit; font-weight: 700; cursor: pointer; }

        @media (max-width: 640px) {
            .ps-hero-top { padding: 24px 20px 22px; }
            .ps-hero-top .art { opacity: .25; right: 8px; }
            .ps-thumb { width: 84px; height: 104px; font-size: 32px; }
            .ps-photo { width: 100%; height: 220px; }
        }


        /* Tampil di dalam layout owner (sidebar): tanpa padding navbar publik */
        .ps-page.ps-embedded { max-width: none; margin: 0; padding: 0 0 40px; }
        .ps-embedded .ps-wrap { margin: 0; }
    </style>