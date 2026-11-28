<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Product search · Laravel + Elasticsearch</title>
    <meta name="description" content="Faceted, multilingual product search over a million products, built on Laravel 12 and Elasticsearch 8.">
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%233b5bfd'/%3E%3Ccircle cx='14' cy='14' r='6' fill='none' stroke='white' stroke-width='3'/%3E%3Cpath d='m19 19 5 5' stroke='white' stroke-width='3' stroke-linecap='round'/%3E%3C/svg%3E">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link rel="stylesheet" href="https://fonts.bunny.net/css?family=inter:400,500,600,700|jetbrains-mono:400,500&display=swap">
    <script>
        try {
            const theme = localStorage.getItem('theme');
            if (theme === 'light' || theme === 'dark') document.documentElement.dataset.theme = theme;
        } catch (e) {}
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.9/dist/cdn.min.js"></script>
    <style>
        /* ---------- Tokens ---------- */
        :root {
            color-scheme: light;
            --bg: #f5f6f8; --surface: #ffffff; --surface-2: #f1f3f6; --tile: #eceff4;
            --text: #141922; --muted: #5d6676; --faint: #98a0ae;
            --line: #e3e6eb; --line-strong: #cfd5de;
            --accent: #3b5bfd; --accent-ink: #ffffff; --accent-soft: #eef1ff; --accent-text: #2b45d4;
            --ok: #0f7d57; --ok-soft: #e5f5ee; --warn: #b25607; --warn-soft: #fdf1e1;
            --mark: #ffec99; --star: #f4a51c;
            --code-bg: #0f1320; --code-text: #d5dbe8; --code-key: #9fb0ff; --code-str: #7fdcb4; --code-num: #f7b267; --code-lit: #f38fb0;
            --shadow-sm: 0 1px 2px rgba(16, 24, 40, .05);
            --shadow-md: 0 6px 20px -6px rgba(16, 24, 40, .14), 0 2px 6px -2px rgba(16, 24, 40, .06);
            --shadow-lg: 0 24px 48px -12px rgba(16, 24, 40, .25);
            --radius: 14px; --radius-sm: 9px;
        }
        @media (prefers-color-scheme: dark) {
            :root:not([data-theme="light"]) {
                color-scheme: dark;
                --bg: #0b0e13; --surface: #131820; --surface-2: #1a202a; --tile: #1a202a;
                --text: #e6e9ef; --muted: #9ba3b2; --faint: #666f80;
                --line: #232a35; --line-strong: #323b49;
                --accent: #6f88ff; --accent-ink: #0b0e13; --accent-soft: #1b2340; --accent-text: #a5b4ff;
                --ok: #3fcf95; --ok-soft: #0f2a20; --warn: #f2a54b; --warn-soft: #2c1f0e;
                --mark: #5c4b00;
                --shadow-sm: 0 1px 2px rgba(0, 0, 0, .4);
                --shadow-md: 0 8px 24px -8px rgba(0, 0, 0, .6);
                --shadow-lg: 0 24px 48px -12px rgba(0, 0, 0, .7);
            }
        }
        :root[data-theme="dark"] {
            color-scheme: dark;
            --bg: #0b0e13; --surface: #131820; --surface-2: #1a202a; --tile: #1a202a;
            --text: #e6e9ef; --muted: #9ba3b2; --faint: #666f80;
            --line: #232a35; --line-strong: #323b49;
            --accent: #6f88ff; --accent-ink: #0b0e13; --accent-soft: #1b2340; --accent-text: #a5b4ff;
            --ok: #3fcf95; --ok-soft: #0f2a20; --warn: #f2a54b; --warn-soft: #2c1f0e;
            --mark: #5c4b00;
            --shadow-sm: 0 1px 2px rgba(0, 0, 0, .4);
            --shadow-md: 0 8px 24px -8px rgba(0, 0, 0, .6);
            --shadow-lg: 0 24px 48px -12px rgba(0, 0, 0, .7);
        }

        /* ---------- Base ---------- */
        *, *::before, *::after { box-sizing: border-box; }
        [x-cloak] { display: none !important; }
        html { -webkit-text-size-adjust: 100%; }
        body {
            margin: 0; min-height: 100vh; background: var(--bg); color: var(--text);
            font: 14.5px/1.5 Inter, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            font-feature-settings: "cv11", "ss01"; -webkit-font-smoothing: antialiased;
        }
        button, input, select { font: inherit; color: inherit; }
        button { cursor: pointer; }
        :focus-visible { outline: 2px solid var(--accent); outline-offset: 2px; }
        .num { font-variant-numeric: tabular-nums; }
        .wrap { max-width: 1320px; margin: 0 auto; padding: 0 24px; }
        .icon { width: 18px; height: 18px; flex: none; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
        .sr-only { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }

        /* ---------- Header ---------- */
        header.top {
            position: sticky; top: 0; z-index: 30;
            background: color-mix(in srgb, var(--surface) 86%, transparent);
            backdrop-filter: saturate(1.6) blur(14px); -webkit-backdrop-filter: saturate(1.6) blur(14px);
            border-bottom: 1px solid var(--line);
        }
        .top-row { display: flex; align-items: center; gap: 20px; height: 68px; }
        .brand { display: flex; align-items: center; gap: 11px; white-space: nowrap; text-decoration: none; color: inherit; }
        .brand-mark { width: 34px; height: 34px; border-radius: 10px; display: grid; place-items: center; background: linear-gradient(135deg, var(--accent), #8b5cf6); color: #fff; box-shadow: var(--shadow-sm); }
        .brand-mark .icon { width: 18px; height: 18px; stroke-width: 2.4; }
        .brand-name { font-weight: 650; font-size: 15px; letter-spacing: -.01em; line-height: 1.15; }
        .brand-name small { display: block; font-weight: 450; font-size: 12px; color: var(--muted); letter-spacing: 0; }

        .search { position: relative; flex: 1; max-width: 680px; }
        .search-box {
            display: flex; align-items: center; gap: 10px; height: 44px; padding: 0 8px 0 14px;
            background: var(--surface-2); border: 1px solid transparent; border-radius: 12px;
            transition: border-color .15s, background .15s, box-shadow .15s;
        }
        .search-box:focus-within { background: var(--surface); border-color: var(--accent); box-shadow: 0 0 0 4px var(--accent-soft); }
        .search-box > .icon { color: var(--faint); }
        .search-box input { flex: 1; min-width: 0; height: 100%; border: 0; background: none; outline: none; font-size: 15px; }
        .search-box input::placeholder { color: var(--faint); }
        .search-box input::-webkit-search-cancel-button { display: none; }
        .kbd { font: 500 11.5px/1 "JetBrains Mono", ui-monospace, monospace; color: var(--muted); border: 1px solid var(--line-strong); border-bottom-width: 2px; border-radius: 6px; padding: 4px 6px; background: var(--surface); }
        .icon-btn { display: inline-grid; place-items: center; width: 32px; height: 32px; border: 0; border-radius: 8px; background: none; color: var(--muted); }
        .icon-btn:hover { background: var(--surface-2); color: var(--text); }

        .suggest {
            position: absolute; z-index: 40; top: calc(100% + 8px); left: 0; right: 0; padding: 6px;
            background: var(--surface); border: 1px solid var(--line); border-radius: var(--radius); box-shadow: var(--shadow-lg);
        }
        .suggest h4 { margin: 0; padding: 10px 10px 4px; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .06em; color: var(--faint); }
        .suggest-item { display: flex; align-items: center; gap: 12px; width: 100%; padding: 8px 10px; border: 0; border-radius: 8px; background: none; text-align: left; }
        .suggest-item:hover, .suggest-item.active { background: var(--accent-soft); }
        .suggest-item .label { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .suggest-item .label b { font-weight: 650; color: var(--accent-text); }
        .suggest-item .meta { color: var(--muted); font-size: 13px; }
        .suggest-item .glyph { width: 28px; height: 28px; border-radius: 7px; display: grid; place-items: center; background: var(--surface-2); color: var(--muted); flex: none; }
        .suggest-item .glyph .icon { width: 15px; height: 15px; }
        .suggest-foot { display: flex; justify-content: space-between; gap: 12px; padding: 8px 10px 4px; margin-top: 4px; border-top: 1px solid var(--line); color: var(--faint); font-size: 12px; }

        .segmented { display: inline-flex; padding: 3px; gap: 2px; background: var(--surface-2); border-radius: 10px; }
        .segmented button { border: 0; background: none; padding: 5px 10px; border-radius: 7px; font-size: 13px; font-weight: 550; color: var(--muted); }
        .segmented button[aria-pressed="true"] { background: var(--surface); color: var(--text); box-shadow: var(--shadow-sm); }
        .top-actions { display: flex; align-items: center; gap: 6px; margin-left: auto; }

        .progress { position: absolute; left: 0; bottom: -1px; height: 2px; width: 100%; overflow: hidden; }
        .progress::after { content: ""; position: absolute; inset: 0; width: 40%; background: linear-gradient(90deg, transparent, var(--accent), transparent); animation: slide 1s ease-in-out infinite; }
        @keyframes slide { from { transform: translateX(-100%); } to { transform: translateX(250%); } }

        /* ---------- Try strip ---------- */
        .try { display: flex; align-items: center; gap: 8px; padding: 14px 0 0; flex-wrap: wrap; color: var(--muted); font-size: 13px; }
        .try-chip { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px 4px 6px; border: 1px solid var(--line); border-radius: 999px; background: var(--surface); font-size: 13px; transition: border-color .15s, box-shadow .15s; }
        .try-chip:hover { border-color: var(--line-strong); box-shadow: var(--shadow-sm); }
        .try-chip .lang { font: 600 10px/1 "JetBrains Mono", ui-monospace, monospace; text-transform: uppercase; padding: 3px 5px; border-radius: 5px; background: var(--surface-2); color: var(--muted); }
        .try-chip q { quotes: none; font-weight: 550; color: var(--text); }
        .try-chip .why { color: var(--faint); }

        /* ---------- Layout ---------- */
        .layout { display: grid; grid-template-columns: 264px minmax(0, 1fr); gap: 28px; padding: 20px 0 64px; align-items: start; }

        /* ---------- Filters ---------- */
        .filters { position: sticky; top: 88px; max-height: calc(100vh - 104px); overflow: auto; padding-right: 4px; scrollbar-width: thin; }
        .filters-head { display: none; }
        .facet { border-bottom: 1px solid var(--line); padding: 14px 0; }
        .facet:first-child { padding-top: 4px; }
        .facet-title { display: flex; align-items: center; width: 100%; padding: 0; border: 0; background: none; font-size: 13px; font-weight: 600; letter-spacing: -.005em; }
        .facet-title .chev { margin-left: auto; width: 16px; height: 16px; color: var(--faint); transition: transform .15s; }
        .facet-title[aria-expanded="false"] .chev { transform: rotate(-90deg); }
        .facet-title .badge { margin-left: 8px; font-size: 11px; font-weight: 600; padding: 1px 7px; border-radius: 999px; background: var(--accent); color: var(--accent-ink); }
        .facet-body { padding-top: 8px; }
        .facet-filter { width: 100%; height: 32px; margin-bottom: 6px; padding: 0 10px; border: 1px solid var(--line); border-radius: 8px; background: var(--surface); font-size: 13px; outline: none; }
        .facet-filter:focus { border-color: var(--accent); }
        .opt { position: relative; display: flex; align-items: center; gap: 10px; padding: 5px 8px; margin: 0 -8px; border-radius: 7px; cursor: pointer; font-size: 13.5px; user-select: none; }
        .opt:hover { background: var(--surface-2); }
        .opt input { position: absolute; opacity: 0; pointer-events: none; }
        .opt .box { width: 16px; height: 16px; flex: none; border: 1.5px solid var(--line-strong); border-radius: 5px; display: grid; place-items: center; background: var(--surface); transition: background .12s, border-color .12s; }
        .opt .box svg { width: 11px; height: 11px; stroke: var(--accent-ink); stroke-width: 3; fill: none; opacity: 0; }
        .opt input:checked + .box { background: var(--accent); border-color: var(--accent); }
        .opt input:checked + .box svg { opacity: 1; }
        .opt input:focus-visible + .box { outline: 2px solid var(--accent); outline-offset: 2px; }
        .opt .name { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .opt .count { color: var(--faint); font-size: 12px; }
        .opt.zero { color: var(--faint); }
        .opt.selected .name { font-weight: 600; }
        .opt .dept { width: 16px; height: 16px; color: var(--muted); }
        .swatch { width: 16px; height: 16px; flex: none; border-radius: 50%; background: var(--sw); box-shadow: inset 0 0 0 1px rgba(0, 0, 0, .12); }
        .opt input:checked ~ .swatch { box-shadow: 0 0 0 2px var(--surface), 0 0 0 3.5px var(--accent); }
        .opt.price { flex-wrap: wrap; row-gap: 4px; }
        .opt .bar { flex-basis: 100%; height: 4px; margin-left: 26px; border-radius: 4px; background: var(--surface-2); overflow: hidden; }
        .opt .bar i { display: block; height: 100%; width: var(--w); background: color-mix(in srgb, var(--accent) 55%, transparent); border-radius: inherit; transition: width .3s; }
        .opt.selected .bar i { background: var(--accent); }
        .opt .radio { border-radius: 50%; }
        .more { border: 0; background: none; padding: 6px 0 0; color: var(--accent-text); font-size: 13px; font-weight: 550; }

        /* ---------- Toolbar ---------- */
        .toolbar { display: flex; align-items: center; gap: 10px; margin-bottom: 14px; }
        .summary { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 4px; }
        .summary h1 { margin: 0; max-width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 20px; line-height: 1.3; font-weight: 650; letter-spacing: -.02em; }
        .controls { display: flex; align-items: center; gap: 8px; flex: none; }
        .summary h1 span + span { color: var(--muted); font-weight: 500; }
        .timing { display: inline-flex; align-items: center; gap: 6px; font-size: 12px; color: var(--muted); white-space: nowrap; }
        .pill { display: inline-flex; align-items: center; gap: 5px; padding: 1px 8px; border-radius: 999px; background: var(--surface); border: 1px solid var(--line); font-weight: 500; }
        .pill .dot { width: 6px; height: 6px; border-radius: 50%; background: var(--ok); }
        .control { display: inline-flex; align-items: center; gap: 8px; height: 36px; padding: 0 12px; border: 1px solid var(--line); border-radius: 10px; background: var(--surface); font-size: 13.5px; box-shadow: var(--shadow-sm); }
        .control:hover { border-color: var(--line-strong); }
        select.control { appearance: none; padding-right: 32px; background: var(--surface) url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%2398a0ae' stroke-width='2' stroke-linecap='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E") no-repeat right 10px center; }
        .switch { position: relative; width: 30px; height: 18px; border-radius: 999px; background: var(--line-strong); transition: background .15s; flex: none; }
        .switch::after { content: ""; position: absolute; top: 2px; left: 2px; width: 14px; height: 14px; border-radius: 50%; background: #fff; box-shadow: 0 1px 2px rgba(0, 0, 0, .25); transition: transform .15s; }
        input:checked + .switch { background: var(--accent); }
        input:checked + .switch::after { transform: translateX(12px); }
        label.control { cursor: pointer; user-select: none; }
        label.control input { position: absolute; opacity: 0; pointer-events: none; }
        label.control input:focus-visible + .switch { outline: 2px solid var(--accent); outline-offset: 2px; }
        .filters-btn { display: none; }

        /* ---------- Chips and notes ---------- */
        .chips { display: flex; gap: 6px; flex-wrap: wrap; align-items: center; margin-bottom: 14px; }
        .chip { display: inline-flex; align-items: center; gap: 6px; height: 28px; padding: 0 6px 0 10px; border: 1px solid color-mix(in srgb, var(--accent) 35%, transparent); border-radius: 999px; background: var(--accent-soft); color: var(--accent-text); font-size: 13px; font-weight: 550; }
        .chip .icon { width: 14px; height: 14px; stroke-width: 2.4; opacity: .7; }
        .chip:hover .icon { opacity: 1; }
        .chip-facet { color: color-mix(in srgb, var(--accent-text) 70%, transparent); font-weight: 450; }
        .link { border: 0; background: none; padding: 0 6px; color: var(--muted); font-size: 13px; text-decoration: underline; text-underline-offset: 3px; }
        .link:hover { color: var(--text); }
        .notice { display: flex; gap: 10px; align-items: flex-start; margin-bottom: 14px; padding: 10px 14px; border-radius: var(--radius-sm); background: var(--warn-soft); color: var(--text); font-size: 13.5px; border: 1px solid color-mix(in srgb, var(--warn) 25%, transparent); }
        .notice .icon { color: var(--warn); margin-top: 1px; }
        .notice.error { background: color-mix(in srgb, #e5484d 10%, var(--surface)); border-color: color-mix(in srgb, #e5484d 30%, transparent); }
        .notice.error .icon { color: #e5484d; }

        /* ---------- Product grid ---------- */
        .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(232px, 1fr)); gap: 16px; transition: opacity .15s; }
        .grid.busy { opacity: .55; }
        .card { display: flex; flex-direction: column; background: var(--surface); border: 1px solid var(--line); border-radius: var(--radius); overflow: hidden; box-shadow: var(--shadow-sm); transition: transform .18s, box-shadow .18s, border-color .18s; }
        .card:hover { transform: translateY(-2px); box-shadow: var(--shadow-md); border-color: var(--line-strong); }
        .tile {
            position: relative; aspect-ratio: 16 / 10; display: grid; place-items: center;
            background:
                radial-gradient(120% 90% at 30% 20%, color-mix(in oklab, var(--sw) 34%, var(--tile)) 0%, transparent 70%),
                linear-gradient(160deg, color-mix(in oklab, var(--sw) 18%, var(--tile)), var(--tile));
        }
        .tile .art { width: 38%; height: 38%; color: color-mix(in oklab, var(--sw) 55%, var(--text)); opacity: .8; stroke-width: 1.2; filter: drop-shadow(0 6px 12px rgba(0, 0, 0, .08)); transition: transform .3s; }
        .card:hover .tile .art { transform: scale(1.06) rotate(-2deg); }
        .tile .tag { position: absolute; top: 10px; left: 10px; display: inline-flex; align-items: center; gap: 6px; padding: 3px 8px 3px 5px; border-radius: 999px; background: color-mix(in srgb, var(--surface) 82%, transparent); backdrop-filter: blur(6px); font-size: 11.5px; font-weight: 550; color: var(--muted); }
        .tile .tag .swatch { width: 12px; height: 12px; }
        .tile .stock { position: absolute; top: 10px; right: 10px; padding: 3px 8px; border-radius: 999px; font-size: 11.5px; font-weight: 600; }
        .stock.low { background: var(--warn-soft); color: var(--warn); }
        .stock.out { background: color-mix(in srgb, var(--surface) 82%, transparent); color: var(--muted); }
        .card-body { display: flex; flex-direction: column; gap: 6px; padding: 12px 14px 14px; flex: 1; }
        .eyebrow { display: flex; gap: 6px; align-items: center; font-size: 12px; color: var(--muted); }
        .eyebrow b { font-weight: 600; color: var(--text); }
        .eyebrow .sep { color: var(--faint); }
        .card h2 { margin: 0; font-size: 14px; font-weight: 550; line-height: 1.4; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; min-height: 2.8em; }
        .card h2 mark { background: var(--mark); color: inherit; border-radius: 3px; padding: 0 1px; margin: 0 -1px; }
        .rating { display: flex; align-items: center; gap: 6px; font-size: 12px; color: var(--muted); min-height: 18px; }
        .stars { position: relative; font-size: 13px; letter-spacing: 1px; line-height: 1; color: var(--line-strong); }
        .stars::before { content: "★★★★★"; position: absolute; inset: 0; width: calc(var(--r) / 5 * 100%); overflow: hidden; color: var(--star); }
        .rating .score { font-weight: 600; color: var(--text); }
        .card-foot { display: flex; align-items: flex-end; justify-content: space-between; gap: 8px; margin-top: auto; padding-top: 6px; }
        .amount { font-size: 18px; font-weight: 700; letter-spacing: -.02em; }
        .sku { font: 500 11px/1 "JetBrains Mono", ui-monospace, monospace; color: var(--faint); }

        .skeleton .tile { background: var(--surface-2); }
        .skeleton .line { height: 10px; border-radius: 6px; background: var(--surface-2); }
        .shimmer { position: relative; overflow: hidden; }
        .shimmer::after { content: ""; position: absolute; inset: 0; transform: translateX(-100%); background: linear-gradient(90deg, transparent, color-mix(in srgb, var(--surface) 60%, transparent), transparent); animation: shimmer 1.3s infinite; }
        @keyframes shimmer { to { transform: translateX(100%); } }

        .empty { display: grid; place-items: center; gap: 6px; padding: 64px 24px; text-align: center; border: 1px dashed var(--line-strong); border-radius: var(--radius); color: var(--muted); }
        .empty .big { width: 44px; height: 44px; padding: 10px; border-radius: 12px; background: var(--surface-2); color: var(--faint); }
        .empty strong { color: var(--text); font-size: 15px; }

        /* ---------- Pagination ---------- */
        .pager { display: flex; justify-content: center; align-items: center; gap: 4px; margin-top: 28px; flex-wrap: wrap; }
        .pager button { min-width: 36px; height: 36px; padding: 0 10px; border: 1px solid transparent; border-radius: 9px; background: none; font-size: 13.5px; font-weight: 550; color: var(--muted); display: inline-flex; align-items: center; justify-content: center; gap: 4px; }
        .pager button:hover:not(:disabled) { background: var(--surface); border-color: var(--line); color: var(--text); }
        .pager button[aria-current="page"] { background: var(--text); color: var(--bg); }
        .pager button:disabled { opacity: .35; cursor: default; }
        .pager .gap { color: var(--faint); padding: 0 4px; }

        /* ---------- Query drawer ---------- */
        .backdrop { position: fixed; inset: 0; z-index: 50; background: rgba(8, 10, 16, .45); backdrop-filter: blur(2px); }
        .drawer { position: fixed; z-index: 60; top: 0; right: 0; bottom: 0; width: min(620px, 100%); display: flex; flex-direction: column; background: var(--surface); border-left: 1px solid var(--line); box-shadow: var(--shadow-lg); }
        .drawer-head { display: flex; align-items: center; gap: 12px; padding: 16px 18px; border-bottom: 1px solid var(--line); }
        .drawer-head h3 { margin: 0; font-size: 15px; font-weight: 650; }
        .drawer-head p { margin: 2px 0 0; font-size: 12.5px; color: var(--muted); }
        .drawer-head .actions { margin-left: auto; display: flex; gap: 6px; }
        .btn { display: inline-flex; align-items: center; gap: 6px; height: 32px; padding: 0 12px; border: 1px solid var(--line); border-radius: 8px; background: var(--surface); font-size: 13px; font-weight: 550; }
        .btn:hover { border-color: var(--line-strong); }
        .btn .icon { width: 15px; height: 15px; }
        .code { flex: 1; margin: 0; padding: 18px 20px; overflow: auto; background: var(--code-bg); color: var(--code-text); font: 12.5px/1.6 "JetBrains Mono", ui-monospace, monospace; tab-size: 2; }
        .code .k { color: var(--code-key); } .code .s { color: var(--code-str); } .code .n { color: var(--code-num); } .code .l { color: var(--code-lit); }

        footer { border-top: 1px solid var(--line); color: var(--muted); font-size: 12.5px; }
        footer .wrap { display: flex; gap: 16px; justify-content: space-between; flex-wrap: wrap; padding-top: 18px; padding-bottom: 28px; }
        footer a { color: inherit; }

        .fade-enter { transition: opacity .15s, transform .15s; }
        .fade-from { opacity: 0; transform: translateY(-4px); }
        .slide-enter { transition: transform .22s cubic-bezier(.2, .8, .2, 1); }
        .slide-from { transform: translateX(100%); }

        /* ---------- Responsive ---------- */
        @media (max-width: 1180px) {
            .toolbar { flex-wrap: wrap; }
            .summary { flex-basis: 100%; }
            .controls { margin-left: auto; }
        }
        @media (max-width: 1024px) {
            .brand-name small, .search .kbd { display: none; }
        }
        @media (max-width: 860px) {
            .wrap { padding: 0 16px; }
            .top-row { flex-wrap: wrap; height: auto; padding: 12px 0; gap: 10px 12px; }
            .search { order: 3; flex-basis: 100%; max-width: none; }
            .layout { grid-template-columns: 1fr; padding-top: 14px; }
            .filters {
                position: fixed; z-index: 60; top: 0; left: 0; bottom: 0; max-height: none; width: min(340px, 88vw);
                padding: 0 18px 24px; background: var(--surface); box-shadow: var(--shadow-lg);
                transform: translateX(-102%); transition: transform .22s cubic-bezier(.2, .8, .2, 1);
            }
            .filters.open { transform: none; }
            .filters-head { display: flex; align-items: center; position: sticky; top: 0; z-index: 1; padding: 16px 0 10px; background: var(--surface); font-weight: 650; }
            .filters-head .icon-btn { margin-left: auto; }
            .filters-btn { display: inline-flex; }
            .summary h1 { white-space: normal; font-size: 18px; }
            .controls { flex: 1 1 100%; margin-left: 0; display: grid; grid-template-columns: 1fr 1fr; }
            .controls .control { width: 100%; justify-content: center; }
            .try { flex-wrap: nowrap; overflow-x: auto; margin: 0 -16px; padding: 12px 16px 2px; scrollbar-width: none; }
            .try::-webkit-scrollbar { display: none; }
            .try-chip { flex: none; }
            .grid { grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); gap: 12px; }
            .card h2 { font-size: 13.5px; }
            .amount { font-size: 16px; }
            .sku { display: none; }
            .pager .page-num:not([aria-current="page"]) { display: none; }
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation: none !important; transition: none !important; }
        }
    </style>
</head>
<body x-data="search()" x-init="init()" @keydown.window="hotkey($event)">

{{-- Icon sprite --}}
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
    <defs>
        <symbol id="i-search" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></symbol>
        <symbol id="i-x" viewBox="0 0 24 24"><path d="M18 6 6 18M6 6l12 12"/></symbol>
        <symbol id="i-chev" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></symbol>
        <symbol id="i-left" viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"/></symbol>
        <symbol id="i-right" viewBox="0 0 24 24"><path d="m9 18 6-6-6-6"/></symbol>
        <symbol id="i-sun" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></symbol>
        <symbol id="i-moon" viewBox="0 0 24 24"><path d="M20 14.5A8 8 0 1 1 9.5 4a6.5 6.5 0 0 0 10.5 10.5z"/></symbol>
        <symbol id="i-code" viewBox="0 0 24 24"><path d="m8 7-5 5 5 5M16 7l5 5-5 5"/></symbol>
        <symbol id="i-filter" viewBox="0 0 24 24"><path d="M4 6h16M7 12h10M10 18h4"/></symbol>
        <symbol id="i-copy" viewBox="0 0 24 24"><rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15V5a2 2 0 0 1 2-2h10"/></symbol>
        <symbol id="i-check" viewBox="0 0 24 24"><path d="m5 12 5 5 9-10"/></symbol>
        <symbol id="i-info" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 8h.01M11 12h1v5h1"/></symbol>
        <symbol id="i-alert" viewBox="0 0 24 24"><path d="M12 3 2 20h20L12 3z"/><path d="M12 10v4M12 17h.01"/></symbol>
        <symbol id="i-tag" viewBox="0 0 24 24"><path d="M3 12V4a1 1 0 0 1 1-1h8l9 9-9 9-9-9z"/><circle cx="7.5" cy="7.5" r="1.5"/></symbol>
        <symbol id="i-grid" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></symbol>
        <symbol id="i-github" viewBox="0 0 24 24"><path d="M9 19c-4.3 1.4-4.3-2.5-6-3m12 5v-3.5c0-1 .1-1.4-.5-2 2.8-.3 5.5-1.4 5.5-6a4.6 4.6 0 0 0-1.3-3.2 4.2 4.2 0 0 0-.1-3.2s-1.1-.3-3.5 1.3a12.3 12.3 0 0 0-6.2 0C6.5 2.8 5.4 3.1 5.4 3.1a4.2 4.2 0 0 0-.1 3.2A4.6 4.6 0 0 0 4 9.5c0 4.6 2.7 5.7 5.5 6-.6.6-.6 1.2-.5 2V21"/></symbol>
        {{-- One glyph per department; products have no photos, so cards use these. --}}
        <symbol id="d-electronics" viewBox="0 0 24 24"><rect x="2.5" y="4" width="19" height="12.5" rx="2"/><path d="M8.5 20.5h7M12 16.5v4"/></symbol>
        <symbol id="d-home" viewBox="0 0 24 24"><path d="M5 9h14l-1.2 10.2A2 2 0 0 1 15.8 21H8.2a2 2 0 0 1-2-1.8L5 9z"/><path d="M9 9V6a3 3 0 0 1 6 0v3M19 12h1.5a1.5 1.5 0 0 1 0 3H18.6"/></symbol>
        <symbol id="d-fashion" viewBox="0 0 24 24"><path d="M9 3 3.5 6l2 4.5L8 9.5V21h8V9.5l2.5 1 2-4.5L15 3a3 3 0 0 1-6 0z"/></symbol>
        <symbol id="d-shoes" viewBox="0 0 24 24"><path d="M2.5 17.5V8.5l4 .5 2 3 3.5-1 5.5 3.5 3.3 1a1.5 1.5 0 0 1 1.2 1.5v1z"/><path d="M2.5 17.5v2h19v-2M9 12.5l1.5 2M12.5 11.5l1.5 2"/></symbol>
        <symbol id="d-sports" viewBox="0 0 24 24"><path d="M2.5 20.5 12 4l9.5 16.5z"/><path d="M12 4v16.5M8.5 20.5 12 14l3.5 6.5"/></symbol>
        <symbol id="d-furniture" viewBox="0 0 24 24"><path d="M5 11V8a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v3"/><path d="M3 12.5a1.8 1.8 0 0 1 3.6 0V15h10.8v-2.5a1.8 1.8 0 0 1 3.6 0V18H3z"/><path d="M5.5 18v2M18.5 18v2"/></symbol>
        <symbol id="d-garden" viewBox="0 0 24 24"><path d="M12 21v-9"/><path d="M12 12C12 7.5 8.5 4 3.5 4c0 4.8 3.6 8 8.5 8z"/><path d="M12 14.5c0-4 3-7 8.5-7 0 4.2-3.3 7-8.5 7z"/></symbol>
        {{-- Categories that the department glyph would describe badly. --}}
        <symbol id="c-headphones" viewBox="0 0 24 24"><path d="M4 15v-3a8 8 0 0 1 16 0v3"/><rect x="3" y="14" width="4.5" height="7" rx="1.5"/><rect x="16.5" y="14" width="4.5" height="7" rx="1.5"/></symbol>
        <symbol id="c-smartphones" viewBox="0 0 24 24"><rect x="6.5" y="2.5" width="11" height="19" rx="2.5"/><path d="M10.5 18.5h3"/></symbol>
        <symbol id="c-laptops" viewBox="0 0 24 24"><rect x="4" y="4.5" width="16" height="11" rx="1.5"/><path d="M2 19.5h20"/></symbol>
        <symbol id="c-smartwatches" viewBox="0 0 24 24"><rect x="6.5" y="6.5" width="11" height="11" rx="3"/><path d="M9 6.5l.5-4h5l.5 4M9 17.5l.5 4h5l.5-4M12 9.8V12l1.5 1.3"/></symbol>
        <symbol id="c-speakers" viewBox="0 0 24 24"><rect x="6" y="2.5" width="12" height="19" rx="2.5"/><circle cx="12" cy="14.5" r="3.5"/><circle cx="12" cy="7" r="1.2"/></symbol>
        <symbol id="c-bikes" viewBox="0 0 24 24"><circle cx="5.5" cy="16.5" r="3.5"/><circle cx="18.5" cy="16.5" r="3.5"/><path d="M5.5 16.5 9 9h7l2.5 7.5M9 9l3.5 7.5L16 9M7.5 6h3M15 6h2.5L16 9"/></symbol>
        <symbol id="c-backpacks" viewBox="0 0 24 24"><path d="M6 10a6 6 0 0 1 12 0v9.5a1.5 1.5 0 0 1-1.5 1.5h-9A1.5 1.5 0 0 1 6 19.5z"/><path d="M9 4.5V4a3 3 0 0 1 6 0v.5M9 14h6v4H9z"/></symbol>
        <symbol id="c-lamps" viewBox="0 0 24 24"><path d="M8 3h8l3 8H5z"/><path d="M12 11v8M8 21h8"/></symbol>
        <symbol id="c-office-chairs" viewBox="0 0 24 24"><path d="M7.5 3.5h9a1 1 0 0 1 1 1V12h-11V4.5a1 1 0 0 1 1-1z"/><path d="M5 12h14M12 12v9M7.5 21l4.5-3.5 4.5 3.5"/></symbol>
        <symbol id="c-desks" viewBox="0 0 24 24"><path d="M2.5 8h19M4 8v12M20 8v12M13 8v7h7M13 11.5h7"/></symbol>
    </defs>
</svg>

<header class="top">
    <div class="wrap top-row">
        <a class="brand" href="/" @click.prevent="reset()">
            <span class="brand-mark"><svg class="icon"><use href="#i-search"/></svg></span>
            <span class="brand-name">Product search<small>Laravel 12 · Elasticsearch 8</small></span>
        </a>

        <div class="search" @click.outside="closeSuggest()">
            <form class="search-box" role="search" @submit.prevent="submit()">
                <svg class="icon"><use href="#i-search"/></svg>
                <label class="sr-only" for="q">Search the catalogue</label>
                <input id="q" x-ref="q" type="search" x-model="q" :placeholder="placeholder()"
                       @input.debounce.120ms="suggest()" @focus="suggest()"
                       @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)" @keydown.escape="closeSuggest()"
                       autocomplete="off" spellcheck="false" role="combobox" aria-autocomplete="list" aria-controls="suggestions" :aria-expanded="suggestOpen()">
                <button type="button" class="icon-btn" x-show="q" x-cloak @click="q = ''; $refs.q.focus(); run()" aria-label="Clear search"><svg class="icon"><use href="#i-x"/></svg></button>
                <span class="kbd" x-show="!q" aria-hidden="true">/</span>
            </form>

            <div id="suggestions" class="suggest" role="listbox" x-show="suggestOpen()" x-cloak
                 x-transition:enter="fade-enter" x-transition:enter-start="fade-from">
                <template x-for="group in suggestGroups()" :key="group.title">
                    <div>
                        <h4 x-text="group.title"></h4>
                        <template x-for="item in group.items" :key="item.key">
                            <button type="button" class="suggest-item" role="option" :class="{ active: cursor === item.index }" :aria-selected="cursor === item.index"
                                    @mouseenter="cursor = item.index" @click="choose(item)">
                                <span class="glyph"><svg class="icon"><use :href="item.icon"/></svg></span>
                                <span class="label" x-html="emphasise(item.label)"></span>
                                <span class="meta num" x-text="item.meta"></span>
                            </button>
                        </template>
                    </div>
                </template>
                <div class="suggest-foot">
                    <span><span class="kbd">↑</span> <span class="kbd">↓</span> to move · <span class="kbd">↵</span> to pick</span>
                    <span class="num" x-text="suggestions?.took_ms + ' ms'"></span>
                </div>
            </div>
        </div>

        <div class="top-actions">
            <div class="segmented" role="group" aria-label="Catalogue language">
                <template x-for="l in locales" :key="l.code">
                    <button type="button" :aria-pressed="locale === l.code" @click="setLocale(l.code)" :title="l.name" x-text="l.code.toUpperCase()"></button>
                </template>
            </div>
            <button type="button" class="icon-btn" @click="toggleTheme()" :aria-label="dark ? 'Switch to light theme' : 'Switch to dark theme'">
                <svg class="icon" x-show="dark"><use href="#i-sun"/></svg>
                <svg class="icon" x-show="!dark"><use href="#i-moon"/></svg>
            </button>
            <a class="icon-btn" href="https://github.com/Mezinn/laravel-elasticsearch-search" target="_blank" rel="noopener" aria-label="Source on GitHub"><svg class="icon"><use href="#i-github"/></svg></a>
        </div>
    </div>
    <div class="progress" x-show="loading" x-cloak></div>
</header>

<div class="wrap">
    <div class="try" aria-label="Example searches">
        <span>Try</span>
        <template x-for="ex in examples" :key="ex.q">
            <button type="button" class="try-chip" @click="tryExample(ex)">
                <span class="lang" x-text="ex.locale"></span><q x-text="ex.q"></q><span class="why" x-text="ex.why"></span>
            </button>
        </template>
    </div>

    <div class="layout">
        {{-- Filters --}}
        <div class="backdrop" x-show="filtersOpen" x-cloak @click="filtersOpen = false" x-transition.opacity></div>
        <aside class="filters" :class="{ open: filtersOpen }" aria-label="Filters">
            <div class="filters-head">
                Filters
                <button type="button" class="icon-btn" @click="filtersOpen = false" aria-label="Close filters"><svg class="icon"><use href="#i-x"/></svg></button>
            </div>

            <template x-if="!result">
                <div>
                    <template x-for="n in 4" :key="n">
                        <div class="facet">
                            <div class="line shimmer" style="height:12px;width:40%;border-radius:6px;background:var(--surface-2)"></div>
                            <template x-for="m in 5" :key="m">
                                <div class="line shimmer" style="height:10px;margin-top:12px;border-radius:6px;background:var(--surface-2)" :style="{ width: (55 + (n * m * 7) % 35) + '%' }"></div>
                            </template>
                        </div>
                    </template>
                </div>
            </template>

            <template x-for="facet in facetOrder" :key="facet.key">
                <section class="facet" x-show="buckets(facet.key).length">
                    <button type="button" class="facet-title" :aria-expanded="!collapsed[facet.key]" @click="collapsed[facet.key] = !collapsed[facet.key]">
                        <span x-text="facet.title"></span>
                        <span class="badge num" x-show="selectedCount(facet.key)" x-text="selectedCount(facet.key)"></span>
                        <svg class="icon chev"><use href="#i-chev"/></svg>
                    </button>
                    <div class="facet-body" x-show="!collapsed[facet.key]">
                        <input class="facet-filter" type="search" x-show="buckets(facet.key).length > 10" x-model="facetQuery[facet.key]"
                               :placeholder="'Find a ' + facet.title.toLowerCase() + '…'" :aria-label="'Find a ' + facet.title.toLowerCase()">

                        <template x-for="b in visibleBuckets(facet.key)" :key="b.value">
                            <label class="opt" :class="{ zero: b.count === 0 && !b.selected, selected: b.selected, price: facet.key === 'price' }">
                                <input type="checkbox" :checked="b.selected" @change="toggle(facet.key, b)">
                                <span class="box" :class="{ radio: facet.key === 'price' }"><svg viewBox="0 0 24 24"><path d="m5 12 5 5 9-10"/></svg></span>
                                <template x-if="facet.key === 'color'"><span class="swatch" :style="{ '--sw': colorHex(b.value) }"></span></template>
                                <template x-if="facet.key === 'department'"><svg class="icon dept"><use :href="'#d-' + b.value"/></svg></template>
                                <span class="name" x-text="b.label"></span>
                                <span class="count num" x-text="compact(b.count)"></span>
                                <template x-if="facet.key === 'price'"><span class="bar"><i :style="{ '--w': share(facet.key, b) }"></i></span></template>
                            </label>
                        </template>

                        <button type="button" class="more" x-show="!facetQuery[facet.key] && buckets(facet.key).length > limit(facet.key)"
                                @click="expanded[facet.key] = !expanded[facet.key]"
                                x-text="expanded[facet.key] ? 'Show fewer' : 'Show all ' + buckets(facet.key).length"></button>
                    </div>
                </section>
            </template>
        </aside>

        {{-- Results --}}
        <main id="results">
            <div class="toolbar">
                <div class="summary">
                    <h1 class="num" x-show="result" x-cloak>
                        <span x-text="totalLabel()"></span><span x-show="lastQuery" x-text="' for “' + lastQuery + '”'"></span>
                    </h1>
                    <div class="timing num" x-show="result" x-cloak title="Time inside Elasticsearch, and the whole request in Laravel">
                        <span class="pill"><span class="dot"></span><span x-text="'Elasticsearch ' + result?.meta.took_ms + ' ms'"></span></span>
                        <span class="pill" x-text="'PHP ' + result?.meta.server_ms + ' ms'"></span>
                    </div>
                </div>

                <div class="controls">
                <button type="button" class="control filters-btn" @click="filtersOpen = true">
                    <svg class="icon"><use href="#i-filter"/></svg> Filters
                    <span class="badge num" style="font-size:11px;font-weight:600;padding:1px 7px;border-radius:999px;background:var(--accent);color:var(--accent-ink)" x-show="activeFilters().length" x-text="activeFilters().length"></span>
                </button>
                <label class="control">
                    <input type="checkbox" x-model="inStock" @change="run()">
                    <span class="switch" aria-hidden="true"></span> In stock
                </label>
                <label class="sr-only" for="sort">Sort by</label>
                <select id="sort" class="control" x-model="sort" @change="run()">
                    <option value="relevance">Best match</option>
                    <option value="price_asc">Price: low to high</option>
                    <option value="price_desc">Price: high to low</option>
                    <option value="newest">Newest</option>
                    <option value="rating">Top rated</option>
                </select>
                <button type="button" class="control" @click="openQuery()" title="Show the Elasticsearch request behind this search">
                    <svg class="icon"><use href="#i-code"/></svg> ES query
                </button>
                </div>
            </div>

            <div class="chips" x-show="activeFilters().length" x-cloak>
                <template x-for="f in activeFilters()" :key="f.key + ':' + f.value">
                    <button type="button" class="chip" @click="removeFilter(f)" :aria-label="'Remove filter ' + f.label">
                        <span class="chip-facet" x-text="f.facet"></span><span x-text="f.label"></span>
                        <svg class="icon"><use href="#i-x"/></svg>
                    </button>
                </template>
                <button type="button" class="link" @click="clearFilters()">Clear all</button>
            </div>

            <div class="notice" x-show="result?.meta.fuzzy && result?.data.length" x-cloak>
                <svg class="icon"><use href="#i-info"/></svg>
                <span>Nothing matched “<strong x-text="lastQuery"></strong>” as typed, so these are results for similar spellings.</span>
            </div>

            <div class="notice error" x-show="error" x-cloak>
                <svg class="icon"><use href="#i-alert"/></svg>
                <span x-text="error"></span>
            </div>

            {{-- First load --}}
            <div class="grid" x-show="!result && !error">
                <template x-for="n in 12" :key="n">
                    <div class="card skeleton" aria-hidden="true">
                        <div class="tile shimmer"></div>
                        <div class="card-body">
                            <div class="line shimmer" style="width:45%"></div>
                            <div class="line shimmer" style="width:90%"></div>
                            <div class="line shimmer" style="width:70%"></div>
                            <div class="line shimmer" style="width:35%;height:16px;margin-top:12px"></div>
                        </div>
                    </div>
                </template>
            </div>

            <div class="grid" :class="{ busy: loading }" x-show="result?.data.length" x-cloak>
                <template x-for="p in result?.data || []" :key="p.id">
                    <article class="card" :style="{ '--sw': colorHex(p.color) }">
                        <div class="tile">
                            <svg class="icon art" aria-hidden="true"><use :href="glyph(p.category.slug)"/></svg>
                            <span class="tag"><span class="swatch" :style="{ '--sw': colorHex(p.color) }"></span><span x-text="p.category.name"></span></span>
                            <span class="stock low" x-show="p.in_stock && p.stock <= 3" x-text="'Only ' + p.stock + ' left'"></span>
                            <span class="stock out" x-show="!p.in_stock">Sold out</span>
                        </div>
                        <div class="card-body">
                            <div class="eyebrow"><b x-text="p.brand.name"></b></div>
                            <h2 :title="p.name" x-html="p.name_highlighted || escape(p.name)"></h2>
                            <div class="rating">
                                <template x-if="p.rating">
                                    <span style="display:contents">
                                        <span class="stars" :style="{ '--r': p.rating }" aria-hidden="true">★★★★★</span>
                                        <span class="score num" x-text="p.rating.toFixed(1)"></span>
                                        <span class="num" x-text="'(' + compact(p.review_count) + ')'" :aria-label="p.review_count + ' reviews'"></span>
                                    </span>
                                </template>
                                <span x-show="!p.rating">No reviews yet</span>
                            </div>
                            <div class="card-foot">
                                <span class="amount num" x-text="money(p.price)"></span>
                                <span class="sku" x-text="p.sku"></span>
                            </div>
                        </div>
                    </article>
                </template>
            </div>

            <div class="empty" x-show="result && !result.data.length" x-cloak>
                <svg class="icon big"><use href="#i-search"/></svg>
                <strong>No products found</strong>
                <span>Try another spelling, fewer filters, or a different language.</span>
                <button type="button" class="link" style="margin-top:6px" x-show="activeFilters().length" @click="clearFilters()">Clear all filters</button>
            </div>

            <nav class="pager" aria-label="Pagination" x-show="result && pages() > 1" x-cloak>
                <button type="button" :disabled="page <= 1" @click="goTo(page - 1)" aria-label="Previous page"><svg class="icon"><use href="#i-left"/></svg></button>
                <template x-for="(n, i) in pageList()" :key="i">
                    <span style="display:contents">
                        <span class="gap" x-show="n === null">…</span>
                        <button type="button" class="page-num num" x-show="n !== null" :aria-current="n === page ? 'page' : null" @click="goTo(n)" x-text="n?.toLocaleString()"></button>
                    </span>
                </template>
                <button type="button" :disabled="page >= pages()" @click="goTo(page + 1)" aria-label="Next page"><svg class="icon"><use href="#i-right"/></svg></button>
            </nav>
        </main>
    </div>
</div>

<footer>
    <div class="wrap">
        <span>A synthetic catalogue of products in English, German and Polish. Prices and brands are made up.</span>
        <span><a href="/api/search?q=sofa" target="_blank" rel="noopener">/api/search</a> · <a href="/api/autocomplete?q=nord" target="_blank" rel="noopener">/api/autocomplete</a></span>
    </div>
</footer>

{{-- Elasticsearch request drawer --}}
<div class="backdrop" x-show="queryOpen" x-cloak @click="closeQuery()" x-transition.opacity></div>
<aside class="drawer" role="dialog" aria-modal="true" aria-labelledby="query-title" x-show="queryOpen" x-cloak
       x-transition:enter="slide-enter" x-transition:enter-start="slide-from" @keydown.escape.window="closeQuery()">
    <div class="drawer-head">
        <div>
            <h3 id="query-title">Elasticsearch request</h3>
            <p class="num" x-text="result ? 'POST /products/_search · took ' + result.meta.took_ms + ' ms' : 'Loading…'"></p>
        </div>
        <div class="actions">
            <button type="button" class="btn" @click="copyQuery()">
                <svg class="icon"><use :href="copied ? '#i-check' : '#i-copy'"/></svg><span x-text="copied ? 'Copied' : 'Copy'"></span>
            </button>
            <button type="button" class="icon-btn" @click="closeQuery()" aria-label="Close"><svg class="icon"><use href="#i-x"/></svg></button>
        </div>
    </div>
    <pre class="code" x-html="highlight(result?.debug?.request)"></pre>
</aside>

<script>
    function search() {
        const multi = ['department', 'category', 'brand', 'color', 'material'];

        const departments = {
            electronics: ['headphones', 'smartphones', 'laptops', 'tvs', 'smartwatches', 'speakers'],
            home: ['coffee-machines', 'cookware', 'vacuum-cleaners', 'kettles', 'refrigerators'],
            fashion: ['jackets', 'hoodies', 'jeans', 't-shirts'],
            shoes: ['running-shoes', 'sneakers', 'hiking-boots'],
            sports: ['backpacks', 'tents', 'bikes', 'yoga-mats'],
            furniture: ['sofas', 'office-chairs', 'desks', 'lamps'],
            garden: ['power-tools', 'lawn-mowers', 'garden-furniture'],
        };
        const categoryGlyphs = new Set(['headphones', 'smartphones', 'laptops', 'smartwatches', 'speakers', 'bikes', 'backpacks', 'lamps', 'office-chairs', 'desks']);
        const departmentOf = Object.fromEntries(Object.entries(departments).flatMap(([d, cats]) => cats.map(c => [c, d])));

        const colors = {
            black: '#22262d', white: '#f3f3ef', grey: '#8d939c', silver: '#c4c9d0', blue: '#2f6fdb', navy: '#22396a',
            red: '#d63d3d', green: '#2f9e5c', olive: '#7b803b', beige: '#d8c6a5', brown: '#7b5234', pink: '#ea8db2',
            yellow: '#f3c94c', orange: '#ef8a3c',
        };

        return {
            q: '', locale: 'en', sort: 'relevance', page: 1, perPage: 24, inStock: false, debug: false,
            selected: Object.fromEntries(multi.map(k => [k, []])),
            price: { min: null, max: null },
            result: null, lastQuery: '', loading: false, error: null, controller: null,
            suggestions: null, suggestFor: '', cursor: -1,
            expanded: {}, collapsed: {}, facetQuery: {},
            filtersOpen: false, queryOpen: false, copied: false, dark: false,

            locales: [{ code: 'en', name: 'English' }, { code: 'de', name: 'Deutsch' }, { code: 'pl', name: 'Polski' }],
            facetOrder: [
                { key: 'department', title: 'Department' }, { key: 'category', title: 'Category' },
                { key: 'brand', title: 'Brand' }, { key: 'price', title: 'Price' },
                { key: 'color', title: 'Colour' }, { key: 'material', title: 'Material' },
            ],
            examples: [
                { q: 'couch', locale: 'en', why: 'synonym' },
                { q: 'wireles hedphones', locale: 'en', why: 'typos' },
                { q: 'Schuhe', locale: 'de', why: 'compounds' },
                { q: 'sluchawki', locale: 'pl', why: 'no diacritics' },
            ],

            init() {
                this.dark = this.isDark();
                matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => { this.dark = this.isDark(); });
                window.addEventListener('popstate', () => this.restore());
                this.restore();
            },

            restore() {
                const p = new URLSearchParams(location.search);
                this.q = p.get('q') || '';
                this.locale = this.locales.some(l => l.code === p.get('locale')) ? p.get('locale') : 'en';
                this.sort = p.get('sort') || 'relevance';
                this.page = Math.max(1, +p.get('page') || 1);
                this.inStock = p.get('in_stock') === '1';
                this.debug = p.get('debug') === '1';
                this.queryOpen = this.debug;
                multi.forEach(k => this.selected[k] = p.getAll(k + '[]'));
                this.price = { min: p.has('price_min') ? +p.get('price_min') : null, max: p.has('price_max') ? +p.get('price_max') : null };
                this.run(false, false);
            },

            params() {
                const p = new URLSearchParams();
                if (this.q.trim()) p.set('q', this.q.trim());
                if (this.locale !== 'en') p.set('locale', this.locale);
                if (this.sort !== 'relevance') p.set('sort', this.sort);
                if (this.page > 1) p.set('page', this.page);
                if (this.inStock) p.set('in_stock', '1');
                if (this.debug) p.set('debug', '1');
                multi.forEach(k => this.selected[k].forEach(v => p.append(k + '[]', v)));
                if (this.price.min !== null) p.set('price_min', this.price.min);
                if (this.price.max !== null) p.set('price_max', this.price.max);
                return p;
            },

            async run(resetPage = true, push = true) {
                if (resetPage) this.page = 1;
                this.closeSuggest();
                const params = this.params();
                if (push) history.pushState(null, '', params.size ? '?' + params : location.pathname);

                this.controller?.abort();
                this.controller = new AbortController();
                this.loading = true;
                try {
                    const res = await fetch('/api/search?' + params, { signal: this.controller.signal, headers: { Accept: 'application/json' } });
                    const body = await res.json();
                    if (!res.ok) {
                        this.error = res.status === 503
                            ? 'Elasticsearch is not reachable right now. It may still be starting; try again in a few seconds.'
                            : body.message || 'The search request failed.';
                        return;
                    }
                    this.error = null;
                    this.result = body;
                    this.lastQuery = this.q.trim();
                } catch (e) {
                    if (e.name !== 'AbortError') this.error = 'The search request failed. Is the app running?';
                } finally {
                    this.loading = false;
                }
            },

            reset() {
                this.q = '';
                this.sort = 'relevance';
                this.inStock = false;
                this.clearSelection();
                this.run();
            },

            submit() {
                const item = this.suggestItems()[this.cursor];
                if (item && this.suggestOpen()) return this.choose(item);
                this.run();
            },

            goTo(n) {
                this.page = Math.max(1, Math.min(this.pages(), n));
                this.run(false);
                document.getElementById('results').scrollIntoView({ behavior: 'smooth', block: 'start' });
                window.scrollBy(0, -90);
            },

            setLocale(code) {
                if (this.locale === code) return;
                this.locale = code;
                this.suggestions = null;
                this.run();
            },

            tryExample(ex) {
                this.locale = ex.locale;
                this.q = ex.q;
                this.clearSelection();
                this.run();
            },

            /* ---------- Autocomplete ---------- */

            async suggest() {
                const q = this.q.trim();
                if (q.length < 2) { this.suggestions = null; return; }
                if (q === this.suggestFor && this.suggestions) return;
                this.cursor = -1;
                const res = await fetch('/api/autocomplete?' + new URLSearchParams({ q, locale: this.locale, limit: 6 }), { headers: { Accept: 'application/json' } });
                if (res.ok && this.q.trim() === q) {
                    this.suggestions = await res.json();
                    this.suggestFor = q;
                }
            },

            closeSuggest() {
                this.suggestions = null;
                this.suggestFor = '';
                this.cursor = -1;
            },

            suggestItems() {
                const s = this.suggestions;
                if (!s) return [];
                return [
                    ...s.products.map(p => ({ type: 'product', key: 'p' + p.id, label: p.name, meta: this.money(p.price), icon: '#i-tag', value: p.name })),
                    ...s.brands.map(b => ({ type: 'brand', key: 'b' + b.value, label: b.label, meta: this.compact(b.count), icon: '#i-search', value: b.value })),
                    ...s.categories.map(c => ({ type: 'category', key: 'c' + c.value, label: c.label, meta: this.compact(c.count), icon: '#i-grid', value: c.value })),
                ].map((item, index) => ({ ...item, index }));
            },

            suggestGroups() {
                const items = this.suggestItems();
                return [
                    { title: 'Products', items: items.filter(i => i.type === 'product') },
                    { title: 'Brands', items: items.filter(i => i.type === 'brand') },
                    { title: 'Categories', items: items.filter(i => i.type === 'category') },
                ].filter(g => g.items.length);
            },

            suggestOpen() {
                return this.suggestItems().length > 0;
            },

            move(step) {
                if (!this.suggestOpen()) return this.suggest();
                // Cycle through -1 (the text field itself) and every suggestion.
                const n = this.suggestItems().length;
                this.cursor = (this.cursor + 1 + step + n + 1) % (n + 1) - 1;
            },

            choose(item) {
                if (item.type === 'product') {
                    this.q = item.value;
                } else {
                    this.q = '';
                    this.clearSelection();
                    this.selected[item.type] = [item.value];
                }
                this.run();
                this.$refs.q.blur();
            },

            emphasise(label) {
                const safe = this.escape(label);
                const words = this.q.trim().split(/\s+/).filter(w => w.length > 0).map(w => w.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'));
                if (!words.length) return safe;
                return safe.replace(new RegExp('(^|[\\s,(-])(' + words.join('|') + ')', 'giu'), '$1<b>$2</b>');
            },

            /* ---------- Facets ---------- */

            buckets(key) {
                return this.result?.facets[key] || [];
            },

            limit(key) {
                return key === 'price' ? 99 : 8;
            },

            visibleBuckets(key) {
                const all = this.buckets(key);
                const needle = (this.facetQuery[key] || '').trim().toLowerCase();
                if (needle) return all.filter(b => b.label.toLowerCase().includes(needle));
                if (this.expanded[key]) return all;
                const top = all.slice(0, this.limit(key));
                return [...top, ...all.slice(this.limit(key)).filter(b => b.selected)];
            },

            selectedCount(key) {
                if (key === 'price') return this.price.min !== null || this.price.max !== null ? 1 : 0;
                return this.selected[key]?.length || 0;
            },

            share(key, bucket) {
                const max = Math.max(1, ...this.buckets(key).map(b => b.count));
                return Math.round(bucket.count / max * 100) + '%';
            },

            toggle(facet, bucket) {
                if (facet === 'price') {
                    this.price = bucket.selected ? { min: null, max: null } : { min: bucket.from ?? null, max: bucket.to ?? null };
                } else {
                    const list = this.selected[facet];
                    this.selected[facet] = list.includes(bucket.value) ? list.filter(v => v !== bucket.value) : [...list, bucket.value];
                }
                this.run();
            },

            activeFilters() {
                const out = [];
                const titles = Object.fromEntries(this.facetOrder.map(f => [f.key, f.title]));
                const label = (key, value) => this.buckets(key).find(b => b.value === value)?.label || value;
                multi.forEach(k => this.selected[k].forEach(v => out.push({ key: k, facet: titles[k], value: v, label: label(k, v) })));
                if (this.price.min !== null || this.price.max !== null) {
                    const bucket = this.buckets('price').find(b => b.selected);
                    out.push({ key: 'price', facet: 'Price', value: '', label: bucket?.label || (this.money(this.price.min ?? 0) + ' – ' + (this.price.max !== null ? this.money(this.price.max) : 'any')) });
                }
                if (this.inStock) out.push({ key: 'in_stock', facet: '', value: '', label: 'In stock' });
                return out;
            },

            removeFilter(f) {
                if (f.key === 'price') this.price = { min: null, max: null };
                else if (f.key === 'in_stock') this.inStock = false;
                else this.selected[f.key] = this.selected[f.key].filter(v => v !== f.value);
                this.run();
            },

            clearSelection() {
                multi.forEach(k => this.selected[k] = []);
                this.price = { min: null, max: null };
                this.facetQuery = {};
            },

            clearFilters() {
                this.clearSelection();
                this.inStock = false;
                this.run();
            },

            /* ---------- Paging ---------- */

            pages() {
                const reachable = Math.min(this.result?.meta.total || 0, 10000);
                return Math.max(1, Math.floor((reachable - 1) / this.perPage) + 1);
            },

            pageList() {
                const last = this.pages(), p = this.page;
                const wanted = [...new Set([1, p - 1, p, p + 1, last])].filter(n => n >= 1 && n <= last).sort((a, b) => a - b);
                return wanted.flatMap((n, i) => i && n - wanted[i - 1] > 1 ? [null, n] : [n]);
            },

            totalLabel() {
                const meta = this.result?.meta;
                if (!meta) return '';
                return meta.total.toLocaleString(this.numberLocale()) + (meta.total_is_exact ? '' : '+') + (this.lastQuery ? (meta.total === 1 ? ' result' : ' results') : ' products');
            },

            /* ---------- ES query drawer ---------- */

            openQuery() {
                this.queryOpen = true;
                if (!this.debug) {
                    this.debug = true;
                    this.run(false, false);
                }
                history.replaceState(null, '', '?' + this.params());
            },

            closeQuery() {
                if (!this.queryOpen) return;
                this.queryOpen = false;
                this.debug = false;
                const params = this.params();
                history.replaceState(null, '', params.size ? '?' + params : location.pathname);
            },

            async copyQuery() {
                try {
                    await navigator.clipboard.writeText(JSON.stringify(this.result?.debug?.request ?? {}, null, 2));
                    this.copied = true;
                    setTimeout(() => this.copied = false, 1500);
                } catch (e) {}
            },

            highlight(json) {
                if (!json) return '<span style="opacity:.6">Loading…</span>';
                const text = JSON.stringify(json, null, 2);
                const token = /("(?:\\.|[^"\\])*")(\s*:)?|\b(true|false|null)\b|-?\b\d+(?:\.\d+)?(?:[eE][+-]?\d+)?\b/g;
                let html = '', last = 0;
                for (const m of text.matchAll(token)) {
                    const kind = m[1] ? (m[2] ? 'k' : 's') : m[3] ? 'l' : 'n';
                    html += this.escape(text.slice(last, m.index)) + `<span class="${kind}">${this.escape(m[1] ?? m[0])}</span>` + (m[2] ?? '');
                    last = m.index + m[0].length;
                }
                return html + this.escape(text.slice(last));
            },

            /* ---------- Theme and keys ---------- */

            isDark() {
                const forced = document.documentElement.dataset.theme;
                return forced ? forced === 'dark' : matchMedia('(prefers-color-scheme: dark)').matches;
            },

            toggleTheme() {
                const next = this.dark ? 'light' : 'dark';
                document.documentElement.dataset.theme = next;
                try { localStorage.setItem('theme', next); } catch (e) {}
                this.dark = next === 'dark';
            },

            hotkey(e) {
                const typing = ['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName);
                if (e.key === '/' && !typing) {
                    e.preventDefault();
                    this.$refs.q.focus();
                    this.$refs.q.select();
                }
            },

            /* ---------- Formatting ---------- */

            placeholder() {
                return { en: 'Search a million products…', de: 'Eine Million Produkte durchsuchen…', pl: 'Szukaj wśród miliona produktów…' }[this.locale];
            },

            numberLocale() {
                return { en: 'en-IE', de: 'de-DE', pl: 'pl-PL' }[this.locale];
            },

            money(value) {
                return value == null ? '' : new Intl.NumberFormat(this.numberLocale(), { style: 'currency', currency: 'EUR' }).format(value);
            },

            compact(n) {
                return new Intl.NumberFormat(this.numberLocale(), { notation: 'compact', maximumFractionDigits: 1 }).format(n);
            },

            colorHex(key) {
                return colors[key] || '#9aa3b2';
            },

            glyph(category) {
                return categoryGlyphs.has(category) ? '#c-' + category : '#d-' + (departmentOf[category] || 'home');
            },

            escape(text) {
                const div = document.createElement('div');
                div.textContent = text ?? '';
                return div.innerHTML;
            },
        };
    }
</script>
</body>
</html>
