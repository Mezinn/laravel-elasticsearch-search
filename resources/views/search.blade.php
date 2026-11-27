<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Product search · Laravel + Elasticsearch</title>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.9/dist/cdn.min.js"></script>
    <style>
        :root {
            --bg: #f6f7f9; --panel: #fff; --text: #1d2330; --muted: #6b7385; --line: #e3e6ec;
            --accent: #2457d6; --accent-soft: #e8eefc; --ok: #137a43; --warn: #a15c07; --mark: #fff1a8;
        }
        * { box-sizing: border-box; }
        [x-cloak] { display: none !important; }
        body { margin: 0; font: 15px/1.45 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; background: var(--bg); color: var(--text); }
        header { background: var(--panel); border-bottom: 1px solid var(--line); }
        .wrap { max-width: 1240px; margin: 0 auto; padding: 0 20px; }
        .top { display: flex; align-items: center; gap: 16px; padding: 14px 0; }
        .brand { font-weight: 700; white-space: nowrap; }
        .brand small { display: block; font-weight: 400; color: var(--muted); font-size: 12px; }
        .search { position: relative; flex: 1; }
        .search input { width: 100%; padding: 11px 14px; font-size: 16px; border: 1px solid var(--line); border-radius: 8px; background: #fbfcfd; }
        .search input:focus { outline: 2px solid var(--accent-soft); border-color: var(--accent); background: #fff; }
        .suggest { position: absolute; z-index: 10; top: calc(100% + 4px); left: 0; right: 0; background: #fff; border: 1px solid var(--line); border-radius: 8px; box-shadow: 0 8px 24px rgba(20,30,60,.12); overflow: hidden; }
        .suggest h4 { margin: 0; padding: 8px 12px 4px; font-size: 11px; text-transform: uppercase; letter-spacing: .04em; color: var(--muted); }
        .suggest button { display: flex; justify-content: space-between; width: 100%; border: 0; background: none; padding: 7px 12px; text-align: left; font: inherit; cursor: pointer; }
        .suggest button:hover, .suggest button.active { background: var(--accent-soft); }
        .suggest .meta { color: var(--muted); font-size: 13px; }
        select, .toggle { font: inherit; padding: 8px 10px; border: 1px solid var(--line); border-radius: 8px; background: #fff; }
        main { display: grid; grid-template-columns: 250px 1fr; gap: 24px; padding: 20px 0 40px; }
        aside section { background: var(--panel); border: 1px solid var(--line); border-radius: 10px; padding: 12px 14px; margin-bottom: 12px; }
        aside h3 { margin: 0 0 8px; font-size: 13px; text-transform: uppercase; letter-spacing: .04em; color: var(--muted); }
        aside label { display: flex; align-items: center; gap: 8px; padding: 3px 0; cursor: pointer; font-size: 14px; }
        aside label .count { margin-left: auto; color: var(--muted); font-size: 12px; font-variant-numeric: tabular-nums; }
        aside label.zero { color: #b0b5c0; }
        .more { border: 0; background: none; color: var(--accent); padding: 4px 0 0; cursor: pointer; font: inherit; font-size: 13px; }
        .bar { display: flex; align-items: center; gap: 12px; margin-bottom: 14px; flex-wrap: wrap; }
        .bar .stats { margin-right: auto; color: var(--muted); }
        .bar .stats strong { color: var(--text); }
        .chips { display: flex; gap: 6px; flex-wrap: wrap; margin-bottom: 12px; }
        .chip { border: 1px solid var(--accent); color: var(--accent); background: var(--accent-soft); border-radius: 999px; padding: 2px 10px; font-size: 13px; cursor: pointer; }
        .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 12px; }
        .card { background: var(--panel); border: 1px solid var(--line); border-radius: 10px; padding: 14px; display: flex; flex-direction: column; gap: 6px; }
        .card .name { font-weight: 600; }
        .card .name mark { background: var(--mark); padding: 0 1px; border-radius: 2px; }
        .card .sub { color: var(--muted); font-size: 13px; }
        .card .row { display: flex; align-items: baseline; justify-content: space-between; margin-top: auto; padding-top: 6px; }
        .price { font-size: 18px; font-weight: 700; }
        .stock { font-size: 12px; font-weight: 600; }
        .stock.in { color: var(--ok); } .stock.out { color: var(--warn); }
        .stars { color: #e3a008; font-size: 13px; letter-spacing: 1px; }
        .stars span { color: var(--muted); letter-spacing: 0; }
        .pager { display: flex; gap: 8px; justify-content: center; align-items: center; margin-top: 20px; color: var(--muted); }
        .pager button { font: inherit; padding: 6px 14px; border: 1px solid var(--line); border-radius: 8px; background: #fff; cursor: pointer; }
        .pager button:disabled { opacity: .4; cursor: default; }
        .note { margin: 0 0 12px; padding: 8px 12px; background: #fff8e6; border: 1px solid #f3dca4; border-radius: 8px; font-size: 14px; }
        .empty { background: var(--panel); border: 1px dashed var(--line); border-radius: 10px; padding: 40px; text-align: center; color: var(--muted); }
        pre.debug { background: #0f1424; color: #cfd6e6; border-radius: 10px; padding: 14px; font-size: 12px; max-height: 420px; overflow: auto; }
        .loading { opacity: .55; transition: opacity .15s; }
        @media (max-width: 800px) { main { grid-template-columns: 1fr; } .top { flex-wrap: wrap; } }
    </style>
</head>
<body x-data="search()" x-init="init()">
<header>
    <div class="wrap top">
        <div class="brand">Product search<small>Laravel 12 · Elasticsearch 8</small></div>

        <div class="search" @click.outside="suggestions = null">
            <input type="search" x-model="q" placeholder="Search products, brands, categories…"
                   @input.debounce.150ms="suggest()" @keydown.enter.prevent="submit()"
                   @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)" @keydown.escape="suggestions = null"
                   autocomplete="off" autofocus>
            <div class="suggest" x-show="suggestions && hasSuggestions()" x-cloak>
                <template x-if="suggestions?.products.length">
                    <div>
                        <h4>Products</h4>
                        <template x-for="(p, i) in suggestions.products" :key="p.id">
                            <button :class="{ active: cursor === i }" @click="q = p.name; submit()">
                                <span x-text="p.name"></span><span class="meta" x-text="money(p.price)"></span>
                            </button>
                        </template>
                    </div>
                </template>
                <template x-if="suggestions?.brands.length">
                    <div>
                        <h4>Brands</h4>
                        <template x-for="b in suggestions.brands" :key="b.value">
                            <button @click="pick('brand', b.value)"><span x-text="b.label"></span><span class="meta" x-text="b.count + ' products'"></span></button>
                        </template>
                    </div>
                </template>
                <template x-if="suggestions?.categories.length">
                    <div>
                        <h4>Categories</h4>
                        <template x-for="c in suggestions.categories" :key="c.value">
                            <button @click="pick('category', c.value)"><span x-text="c.label"></span><span class="meta" x-text="c.count"></span></button>
                        </template>
                    </div>
                </template>
            </div>
        </div>

        <select x-model="locale" @change="run()" aria-label="Catalogue language">
            <option value="en">English</option>
            <option value="de">Deutsch</option>
            <option value="pl">Polski</option>
        </select>
    </div>
</header>

<div class="wrap">
    <main>
        <aside>
            <template x-for="facet in facetOrder" :key="facet.key">
                <section x-show="(result?.facets[facet.key] || []).length">
                    <h3 x-text="facet.title"></h3>
                    <template x-for="b in visibleBuckets(facet.key)" :key="b.value">
                        <label :class="{ zero: b.count === 0 }">
                            <input type="checkbox" :checked="b.selected" @change="toggle(facet.key, b)">
                            <span x-text="b.label"></span>
                            <span class="count" x-text="b.count.toLocaleString()"></span>
                        </label>
                    </template>
                    <button class="more" x-show="(result?.facets[facet.key] || []).length > 8"
                            @click="expanded[facet.key] = !expanded[facet.key]"
                            x-text="expanded[facet.key] ? 'Show less' : 'Show all ' + result.facets[facet.key].length"></button>
                </section>
            </template>
        </aside>

        <div :class="{ loading }">
            <div class="bar">
                <div class="stats" x-show="result">
                    <strong x-text="(result?.meta.total || 0).toLocaleString() + (result?.meta.total_is_exact ? '' : '+')"></strong> results ·
                    <span x-text="result?.meta.took_ms"></span> ms in Elasticsearch ·
                    <span x-text="result?.meta.server_ms"></span> ms in PHP
                </div>
                <label class="toggle"><input type="checkbox" x-model="inStock" @change="run()"> In stock only</label>
                <select x-model="sort" @change="run()" aria-label="Sort">
                    <option value="relevance">Best match</option>
                    <option value="price_asc">Price, low to high</option>
                    <option value="price_desc">Price, high to low</option>
                    <option value="newest">Newest</option>
                    <option value="rating">Top rated</option>
                </select>
                <label class="toggle"><input type="checkbox" x-model="debug" @change="run()"> ES query</label>
            </div>

            <p class="note" x-show="result?.meta.fuzzy && result?.data.length">
                Nothing matched “<span x-text="lastQuery"></span>” exactly, so these are results for similar spellings.
            </p>

            <div class="chips" x-show="activeFilters().length">
                <template x-for="f in activeFilters()" :key="f.key + f.value">
                    <span class="chip" @click="removeFilter(f)" x-text="f.label + ' ×'"></span>
                </template>
            </div>

            <pre class="debug" x-show="debug && result?.debug" x-text="JSON.stringify(result?.debug?.request, null, 2)"></pre>

            <div class="grid" x-show="result?.data.length">
                <template x-for="p in result?.data || []" :key="p.id">
                    <article class="card">
                        <div class="name" x-html="p.name_highlighted || escape(p.name)"></div>
                        <div class="sub"><span x-text="p.brand.name"></span> · <span x-text="p.category.name"></span> · <span x-text="p.sku"></span></div>
                        <div class="stars" x-show="p.rating">
                            <span x-text="'★'.repeat(Math.round(p.rating)) + '☆'.repeat(5 - Math.round(p.rating))" style="color:#e3a008"></span>
                            <span x-text="p.rating?.toFixed(1) + ' (' + p.review_count.toLocaleString() + ')'"></span>
                        </div>
                        <div class="row">
                            <span class="price" x-text="money(p.price)"></span>
                            <span class="stock" :class="p.in_stock ? 'in' : 'out'" x-text="p.in_stock ? 'In stock' : 'Out of stock'"></span>
                        </div>
                    </article>
                </template>
            </div>

            <div class="empty" x-show="result && !result.data.length">
                Nothing found for “<span x-text="q"></span>”. Try fewer filters or another spelling.
            </div>

            <div class="pager" x-show="result && pages() > 1">
                <button :disabled="page <= 1" @click="page--; run(false)">← Previous</button>
                <span x-text="'Page ' + page + ' of ' + pages().toLocaleString()"></span>
                <button :disabled="page >= pages()" @click="page++; run(false)">Next →</button>
            </div>
        </div>
    </main>
</div>

<script>
    function search() {
        const multi = ['department', 'category', 'brand', 'color', 'material'];

        return {
            q: '', locale: 'en', sort: 'relevance', page: 1, perPage: 24, inStock: false, debug: false,
            selected: Object.fromEntries(multi.map(k => [k, []])),
            price: { min: null, max: null },
            result: null, lastQuery: '', loading: false, suggestions: null, cursor: -1, expanded: {}, controller: null,
            facetOrder: [
                { key: 'department', title: 'Department' }, { key: 'category', title: 'Category' },
                { key: 'brand', title: 'Brand' }, { key: 'price', title: 'Price' },
                { key: 'color', title: 'Colour' }, { key: 'material', title: 'Material' },
            ],

            init() {
                const p = new URLSearchParams(location.search);
                this.q = p.get('q') || '';
                this.locale = p.get('locale') || 'en';
                this.sort = p.get('sort') || 'relevance';
                this.page = +p.get('page') || 1;
                this.inStock = p.get('in_stock') === '1';
                this.debug = p.get('debug') === '1';
                multi.forEach(k => this.selected[k] = p.getAll(k + '[]'));
                this.price = { min: p.get('price_min') ? +p.get('price_min') : null, max: p.get('price_max') ? +p.get('price_max') : null };
                window.addEventListener('popstate', () => { this.init(); });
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
                this.suggestions = null;
                const params = this.params();
                if (push) history.pushState(null, '', '?' + params);

                this.controller?.abort();
                this.controller = new AbortController();
                this.loading = true;
                try {
                    const res = await fetch('/api/search?' + params, { signal: this.controller.signal, headers: { Accept: 'application/json' } });
                    this.result = await res.json();
                    this.lastQuery = this.q.trim();
                } catch (e) {
                    if (e.name !== 'AbortError') console.error(e);
                } finally {
                    this.loading = false;
                }
            },

            submit() {
                if (this.cursor >= 0 && this.suggestions?.products[this.cursor]) this.q = this.suggestions.products[this.cursor].name;
                this.cursor = -1;
                this.run();
            },

            async suggest() {
                this.cursor = -1;
                if (this.q.trim().length < 2) { this.suggestions = null; return; }
                const res = await fetch('/api/autocomplete?' + new URLSearchParams({ q: this.q.trim(), locale: this.locale, limit: 6 }));
                if (res.ok) this.suggestions = await res.json();
            },

            hasSuggestions() {
                const s = this.suggestions;
                return s && (s.products.length || s.brands.length || s.categories.length);
            },

            move(step) {
                if (!this.suggestions) return;
                const n = this.suggestions.products.length;
                this.cursor = Math.max(-1, Math.min(n - 1, this.cursor + step));
            },

            pick(facet, value) {
                this.q = '';
                multi.forEach(k => this.selected[k] = []);
                this.selected[facet] = [value];
                this.run();
            },

            toggle(facet, bucket) {
                if (facet === 'price') {
                    this.price = bucket.selected ? { min: null, max: null } : { min: bucket.from, max: bucket.to };
                } else {
                    const list = this.selected[facet];
                    this.selected[facet] = list.includes(bucket.value) ? list.filter(v => v !== bucket.value) : [...list, bucket.value];
                }
                this.run();
            },

            visibleBuckets(key) {
                const buckets = this.result?.facets[key] || [];
                return this.expanded[key] ? buckets : buckets.slice(0, 8);
            },

            activeFilters() {
                const out = [];
                const label = (key, value) => (this.result?.facets[key] || []).find(b => b.value === value)?.label || value;
                multi.forEach(k => this.selected[k].forEach(v => out.push({ key: k, value: v, label: label(k, v) })));
                if (this.price.min !== null || this.price.max !== null) {
                    out.push({ key: 'price', value: '', label: '€' + (this.price.min ?? 0) + ' – ' + (this.price.max !== null ? '€' + this.price.max : 'any') });
                }
                return out;
            },

            removeFilter(f) {
                if (f.key === 'price') this.price = { min: null, max: null };
                else this.selected[f.key] = this.selected[f.key].filter(v => v !== f.value);
                this.run();
            },

            pages() {
                const total = Math.min(this.result?.meta.total || 0, 10000);
                return Math.ceil(total / this.perPage);
            },

            money(value) {
                return value == null ? '' : new Intl.NumberFormat(this.locale === 'pl' ? 'pl-PL' : this.locale === 'de' ? 'de-DE' : 'en-IE', { style: 'currency', currency: 'EUR' }).format(value);
            },

            escape(text) {
                const div = document.createElement('div');
                div.textContent = text;
                return div.innerHTML;
            },
        };
    }
</script>
</body>
</html>
