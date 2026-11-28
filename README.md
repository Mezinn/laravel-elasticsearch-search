# Product search with Laravel and Elasticsearch

[![CI](https://github.com/mezinn/laravel-elasticsearch-search/actions/workflows/ci.yml/badge.svg)](https://github.com/mezinn/laravel-elasticsearch-search/actions/workflows/ci.yml)

Product search for a multilingual shop: a million products in English, German and Polish,
faceted search, typo tolerance, autocomplete, and an index that can be rebuilt while the site
keeps serving traffic. It's the kind of search I've built and tuned for a large European
e-commerce site, cut down to something you can read in an evening and start with one command.

The code is organised around two bounded contexts, **Catalog** and **Search**, each split into
domain, application and infrastructure layers. The boundaries are enforced by tools rather than
by convention, and every commit in the history passes the full check suite.

![Search page](docs/screenshots/search.png)

On one million products, single-node Elasticsearch in Docker on a laptop answers a typical text
query in **3–5 ms** (p50) inside Elasticsearch and **10–12 ms** end to end through nginx and
Laravel. [Numbers and method below.](#benchmarks)

## What's in here

- **Per-language analysis.** English, German and Polish analyzers with stemming, search-time
  synonyms (`couch` finds sofas), German compound splitting (`Schuhe` finds `Laufschuhe`) and
  diacritic-insensitive Polish (`sluchawki` finds `słuchawki`).
- **Relevance that holds up.** An exact cross-field clause and a phrase bonus, a typo-tolerant
  retry only when nothing matches as typed, and a mild boost for products that are in stock
  and that people actually buy.
- **Multi-select facets done properly.** Picking a brand doesn't make the other brands vanish
  from the brand facet, while the colour and price facets narrow to that brand.
- **Autocomplete** on edge n-grams, with brand and category suggestions in the same request.
- **An immutable query DSL** instead of hand-written nested arrays.
- **Zero-downtime reindex** into a new index version behind an alias, with rollback.
- **Event-driven index sync.** Catalog changes become domain events; Search reacts through a
  queue, safe against the usual race with a running reindex.
- **Strict by construction.** `declare(strict_types=1)` and `final` everywhere, PHPStan at max
  level with strict rules, Deptrac guarding layers and contexts, Pest architecture tests.

## Run it

You need Docker with about 3 GB of memory to spare.

```bash
git clone https://github.com/mezinn/laravel-elasticsearch-search.git
cd laravel-elasticsearch-search
docker compose up -d --build
```

Once the images are built, the first start migrates the database, generates 100,000 products
and indexes them, which takes under a minute (`docker compose logs -f init` to watch). Then open
<http://localhost:8080>.

For the full million: `docker compose down -v`, then `CATALOG_SIZE=1000000 docker compose up -d --build`.
Ports are configurable with `APP_PORT` and `ES_PORT`.

```bash
make check      # coding standard, static analysis, layer rules and tests, in the app container
make bench      # latency benchmark, written to docs/benchmark.md
```

Change the catalogue and watch the index follow (the queue worker picks it up within a second):

```bash
docker compose exec app php artisan catalog:product:price 42 19.99
docker compose exec app php artisan catalog:product:stock 42 0
docker compose exec app php artisan catalog:brand:rename nordvik "Nordvik Home"
docker compose exec app php artisan search:reindex             # or --rollback, --unlock
```

## Architecture

### Bounded contexts

```mermaid
flowchart LR
    subgraph Catalog["Catalog context (source of truth)"]
        CU["Use cases<br>ChangeProductPrice, RenameBrand, ..."] --> CD["Product and Brand aggregates"]
        CD -->|"record"| CE(["ProductChanged<br>ProductRemoved<br>BrandRenamed"])
        CU --> CR[("Postgres")]
    end

    subgraph Search["Search context"]
        SL["ScheduleProductSync<br>ScheduleBrandResync"] --> Q[["Redis queue"]]
        Q --> SY["SyncProducts"]
        SY --> IX["SearchIndex"]
        SP["SearchProducts<br>SuggestProducts"] --> EN["ProductSearchEngine"]
        IX --> ES[("Elasticsearch<br>alias: products")]
        EN --> ES
        IX -. "reads tables through<br>its own CatalogReader" .-> CR
    end

    CE -->|"published after commit"| SL
    API["HTTP API, console"] --> CU
    API --> SP
```

**Catalog** owns products, brands and categories, and is the source of truth. **Search** owns a
denormalised copy in Elasticsearch. The two meet in exactly two places:

- Search subscribes to Catalog's **domain events**. Their payloads are scalars, so Search depends
  on the event classes and nothing else in Catalog.
- Search reads catalogue rows through its own **`CatalogReader`**, an anti-corruption layer that
  turns a join over the tables into Search's `ProductSnapshot`. A full reindex never hydrates
  Catalog aggregates, which is also what keeps it fast.

**Shared** holds the kernel both contexts use (`Locale`, `LocalizedText`, `Money`, `Slug`, the
`EventBus` port) and an Elasticsearch toolkit that knows nothing about products: the query DSL,
the request builder with disjunctive facets, and the index lifecycle.

### Layers

```
src/
├── Catalog/
│   ├── Domain/          Product and Brand aggregates, value objects, repository ports, events
│   ├── Application/     ChangeProductPrice, ChangeProductStock, RemoveProduct, RenameBrand
│   └── Infrastructure/  Eloquent repositories, catalogue generator, console commands
├── Search/
│   ├── Domain/          SearchCriteria, result read models, ProductSearchEngine and SearchIndex ports
│   ├── Application/     SearchProducts, SuggestProducts, RebuildIndex, SyncProducts and listeners
│   └── Infrastructure/  Elasticsearch adapters, CatalogReader, HTTP API, queue job, console commands
└── Shared/
    ├── Domain/          Locale, LocalizedText, Money, Slug, AggregateRoot, DomainEvent
    ├── Application/     EventBus port
    └── Infrastructure/  Laravel event bus, Elasticsearch DSL, request builder, index manager
```

The rules, all checked by `make check` and in CI:

| Rule | Enforced by |
| --- | --- |
| Domain depends only on the shared kernel; application on its domain; infrastructure on the rest | Deptrac, [`deptrac.yaml`](deptrac.yaml) |
| Search sees Catalog only through its events; neither context touches the other's internals | Deptrac |
| No Laravel or Elasticsearch classes in domain or application code | Deptrac |
| Collaborators come through constructors: no facades, no `app()`, `config()`, `event()` in `src/` | Pest architecture test |
| `declare(strict_types=1)`, `final` classes, no protected methods, strict comparisons | Pest `strict` preset, Pint |
| No `mt_rand()`, `md5()` and similar in `src/` (the generator uses a seeded `Random\Randomizer`) | Pest `security` preset |
| Types | PHPStan at max level with Larastan, strict and deprecation rules, over `src/` and `database/` |

A few conventions that make the code read the same everywhere:

- **Value objects with invariants** have a private constructor, named constructors and accessors
  (`Money::fromCents()`, `Page::of()`). **Commands, queries, events and read models** are plain
  `final readonly` classes with public properties.
- **One use case, one handler**, invoked with `__invoke(Command)`. Console commands and
  controllers only translate input into a command and the result into output.
- **Ports live with the layer that needs them**: repositories and engines in the domain,
  `SyncScheduler` and `CatalogProductIds` in Search's application layer.
- **Builders are named builders.** The DSL nodes are immutable; `SearchRequestBuilder` is the
  one mutable, fluent object, and it says so in its name.

## How the search works

### The index

Every product name exists in three languages, and each language gets two analyzers, one for
indexing and one for searching. Only the search one has synonyms: `synonym_graph` produces a
token graph that can't be indexed correctly, and keeping synonyms out of the index means changing
them needs a reindex into a new version, not a mapping change.

| Field | Index analyzer | Search analyzer adds | Effect |
| --- | --- | --- | --- |
| `name.en` | lowercase, ASCII folding, stop words, light English stemmer | synonyms | `headphone` = `headphones`, `couch` = `sofa` |
| `name.de` | lowercase, **dictionary decompounder**, stop words, German normalisation, light German stemmer | synonyms | `Laufschuhe` is indexed as `laufschuhe` + `lauf` + `schuhe`; `kopfhorer` = `Kopfhörer` |
| `name.pl` | lowercase, Polish stop words, **Stempel** stemmer | synonyms | `słuchawka` = `słuchawki` |
| `name.pl.folded` | lowercase, ASCII folding | | Polish is often typed without diacritics; Stempel needs them, so folding gets its own field |
| `name.*.autocomplete` | lowercase, ASCII folding, edge n-grams 2–20 | (plain lowercase) | Prefix matching without a `prefix` query at search time |

German decompounding uses a short word list in [`config/search.php`](config/search.php) rather
than a hyphenation grammar. For a catalogue with a known vocabulary it's predictable and easy to
extend; for open-ended text you'd want the grammar. The mapping is `dynamic: strict`: a field the
mapping doesn't know is a bug in `ProductDocument`, so it fails instead of being guessed.

### The query

[`ElasticsearchProductSearchEngine`](src/Search/Infrastructure/Elasticsearch/ElasticsearchProductSearchEngine.php)
builds a `bool` of `should` clauses, at least one of which has to match:

1. **exact**: `cross_fields` over name, brand, category and description with `operator: and`.
   Every word must appear, but they can be spread across fields, so "nordvik sofa grey" works.
2. **phrase**: `match_phrase` with `slop: 1`, a bonus for words in the right order.
3. **SKU**: a term query with a big boost, for people pasting a product number.
4. **fuzzy**, in the second pass only: `best_fields` on name and brand with `fuzziness: AUTO`
   and `prefix_length: 1`.

The fuzzy clause is a second pass rather than part of every query because it's by far the most
expensive clause (see [Benchmarks](#benchmarks)). [`SearchProductsHandler`](src/Search/Application/SearchProducts/SearchProductsHandler.php)
runs the exact query first and retries with fuzziness only when nothing matched; the response
then says `"fuzzy": true` and the page shows a note.

The query is wrapped in a `function_score` with additive boosts on top of 1.0: +0.5 for products
in stock and up to about +1 for sales (`log1p(sales_count) × 0.25`). The sum multiplies the text
score. Additive matters here: with the usual `multiply` score mode, a product with no sales gets
`log1p(0) = 0` and its score collapses to nothing. When the user sorts by price, date or rating,
the boosts are dropped, since scores aren't used.

### Facets

Faceted navigation has one classic trap. Put the selected brand into the main query and the brand
facet only shows that brand, so the user can't tick a second one.
[`SearchRequestBuilder`](src/Shared/Infrastructure/Elasticsearch/Search/SearchRequestBuilder.php)
does what's usually called disjunctive faceting:

- facet selections go into `post_filter`, which filters hits but not aggregations;
- each facet's aggregation is wrapped in a `filter` aggregation with the **other** facets'
  selections, but not its own.

```php
(new SearchRequestBuilder)
    ->query($textQuery)
    ->filter(new Term('in_stock', true))   // hard filter: narrows hits and every facet
    ->facet(new TermsFacet('brand', 'brand.slug', selected: ['nordvik', 'altura']))
    ->facet(new TermsFacet('color', 'color', selected: ['black']))
    ->facet(new RangeFacet('price', 'price', [25, 50, 100, 250], max: 100.0))
    ->boostWhere(new Term('in_stock', true), 0.5)
    ->boostByField('sales_count', 0.25, FieldModifier::Log1p)
    ->page(2, 24)
    ->build();
```

produces (trimmed):

```json
{
  "query": { "function_score": { "query": { "bool": { "must": ["…"], "filter": [{ "term": { "in_stock": true } }] } }, "…": "…" } },
  "post_filter": { "bool": { "filter": [
    { "terms": { "brand.slug": ["nordvik", "altura"] } },
    { "terms": { "color": ["black"] } },
    { "range": { "price": { "lte": 100.0 } } }
  ] } },
  "aggs": {
    "brand": {
      "filter": { "bool": { "filter": [{ "terms": { "color": ["black"] } }, { "range": { "price": { "lte": 100.0 } } }] } },
      "aggs": { "brand": { "terms": { "field": "brand.slug", "size": 20 } } }
    },
    "color": { "filter": { "bool": { "filter": [{ "terms": { "brand.slug": ["…"] } }, { "range": "…" }] } }, "aggs": { "…": "…" } },
    "price": { "…": "…" }
  }
}
```

Press "ES query" on the demo page to see the full request behind any search. A selected value that
falls outside the top N buckets is still returned, so it can always be unticked.

![The Elasticsearch request behind a search](docs/screenshots/debug.png)

### Autocomplete

Edge n-grams on the name fields and the brand name, with whole-word matches boosted on top: "nord"
lists Nordvik products by popularity, "nordvik pulse" goes straight to that model. The same request
returns up to three matching brands and categories as aggregations, so the dropdown needs one round trip.

## Keeping the index in sync

```mermaid
sequenceDiagram
    participant C as Catalog use case
    participant DB as Postgres
    participant B as EventBus
    participant L as Search listener
    participant Q as Queue worker
    participant ES as Elasticsearch
    C->>DB: save aggregate (transaction)
    C->>B: publish recorded events
    B-->>L: ProductChanged, after commit
    L->>Q: SyncProductsJob [ids] on the "search" queue
    Q->>DB: CatalogReader: re-read the products
    alt product exists
        Q->>ES: _bulk index, version = updated_at (µs), external_gte
    else product is gone
        Q->>ES: _bulk delete, version = now
    end
```

- **Events are published after commit.** The `EventBus` adapter holds them until the transaction
  commits and drops them on rollback, so a worker never reads a row that isn't visible yet.
- **The job carries ids, not data.** It re-reads the catalogue when it runs, so retries and
  out-of-order execution are harmless: whichever run comes last writes the latest state.
- **Brand renames** re-sync the brand's products in chunks of 1,000 ids, so several workers can
  share a big brand, and flush the cached facet labels.
- **No index, no write.** Before the first reindex the alias doesn't exist, and writing to it would
  make Elasticsearch auto-create a plain index under that name and block the alias.

### Zero-downtime reindex

`php artisan search:reindex`:

1. creates `products_20261127_191510_123` with refresh and replicas off (much faster bulk loading);
2. marks it as "being built" in Redis, and refuses to start if another rebuild holds the mark;
3. streams the catalogue in chunks of 2,000 into `_bulk`;
4. turns refresh and replicas back on, refreshes, force-merges to 5 segments, waits for health;
5. moves the `products` alias in a single `_aliases` call;
6. keeps one previous version for `search:reindex --rollback` and deletes anything older.

Readers never see a half-built index. Writers are the interesting part. While step 3 runs, a
product can change and its sync job write the new version after the rebuild already read the
old row. Two things handle that:

- while the "being built" mark is set, sync jobs write to **both** the alias and the new version;
- every write uses the product's `updated_at` in microseconds as an **external version** with
  `version_type: external_gte`. If the rebuild flushes a stale copy after the sync job wrote the
  new one, Elasticsearch rejects it with a 409, and the rebuild counts it as skipped.

[`ProductDocumentWriterTest`](tests/Integration/Search/ProductDocumentWriterTest.php) reproduces
exactly that interleaving.

Known limit: a delete is protected by its tombstone only for `index.gc_deletes` (60 s by default).
A rebuild holding a stale copy of a deleted product for longer than that could bring it back in the
new version. Here a batch is flushed within a second of being read, so the window doesn't come up;
with a slower pipeline you'd raise `gc_deletes` for the duration of the rebuild.

## API

`GET /api/search`

| Param | Example | Notes |
| --- | --- | --- |
| `q` | `wireless headphones` | optional; without it you get a browse ordered by stock and popularity |
| `locale` | `en`, `de`, `pl` | which language to search and return |
| `department[]`, `category[]`, `brand[]`, `color[]`, `material[]` | `brand[]=nordvik&brand[]=altura` | OR within a facet, AND across facets |
| `price_min`, `price_max` | `50`, `200` | euros, inclusive |
| `in_stock` | `1` | |
| `sort` | `relevance`, `price_asc`, `price_desc`, `newest`, `rating` | |
| `page`, `per_page` | `2`, `24` | `page × per_page` is capped at 10,000, the reachable results |
| `debug` | `1` | adds the Elasticsearch request body when `APP_DEBUG` is on |

```bash
curl -s 'localhost:8080/api/search?q=kopfhorer&locale=de&brand[]=nordvik&price_max=200' | jq '.data[0], .meta'
```

```json
{
  "id": 217073,
  "sku": "NOR-0217073",
  "name": "Nordvik Mosaic Max Kopfhörer mit Geräuschunterdrückung, Rosa",
  "name_highlighted": "Nordvik Mosaic Max <mark>Kopfhörer</mark> mit Geräuschunterdrückung, Rosa",
  "brand": {
    "slug": "nordvik",
    "name": "Nordvik"
  },
  "category": {
    "slug": "headphones",
    "name": "Kopfhörer"
  },
  "color": "pink",
  "material": "plastic",
  "price": 49.99,
  "currency": "EUR",
  "in_stock": true,
  "stock": 43,
  "rating": 4.4,
  "review_count": 1822,
  "score": 104.04
}
{
  "total": 6061,
  "total_is_exact": true,
  "page": 1,
  "per_page": 24,
  "fuzzy": false,
  "took_ms": 36,
  "server_ms": 42.3
}
```

`GET /api/autocomplete?q=kestr&locale=en&limit=8` returns `products`, `brands` and `categories`.

Validation errors come back as 422 with field errors. If Elasticsearch is unreachable, the API
answers 503 with `Retry-After` instead of a stack trace.

![Typo fallback in German](docs/screenshots/typo.png)

## Benchmarks

`make bench`, i.e. `php artisan search:benchmark --http=http://nginx --iterations=500 --warmup=50`
([source](src/Search/Infrastructure/Console/BenchmarkCommand.php), raw output in [`docs/benchmark.md`](docs/benchmark.md)).
Times in milliseconds.

| Scenario | ES p50 | ES p95 | Service p50 | Service p95 | Service p99 | HTTP p50 | HTTP p95 | HTTP p99 |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Single word ("headphones") | 5.0 | 11 | 6.1 | 12 | 16 | 12 | 19 | 25 |
| Several words ("wireless headphones black") | 3.0 | 6.0 | 4.6 | 7.8 | 12 | 9.9 | 15 | 20 |
| Typo ("hedphones") | 17 | 39 | 19 | 42 | 51 | 25 | 47 | 55 |
| Text, brand, price and stock filters | 6.0 | 18 | 8.0 | 21 | 34 | 13 | 25 | 39 |
| Category browse by price, pages 1–40 | 7.0 | 8.0 | 8.6 | 10 | 12 | 13 | 17 | 20 |
| German compound part ("schuhe") | 8.0 | 19 | 9.3 | 20 | 24 | 14 | 26 | 30 |
| Autocomplete, 3–6 characters | 1.0 | 5.0 | 2.2 | 6.0 | 8.5 | 6.6 | 11 | 13 |

- **ES** is `took` as reported by Elasticsearch. **Service** is the use case called in-process:
  building the request, HTTP to Elasticsearch, decoding and mapping to read models. **HTTP** is
  `GET /api/...` through nginx and php-fpm, so it includes booting Laravel for the request.
- 1,000,000 products, one shard, 656 MB on disk, Elasticsearch 8.19 with a 1 GB heap, on an
  Apple M3 laptop with Docker Desktop (8 GB, 8 CPUs for all containers). Concurrency 1: this
  measures latency, not throughput.
- Every iteration is a different query generated from the indexed catalogue (words, brands,
  typos, price ranges, pages), after 50 unmeasured warm-up queries per scenario. The filesystem
  cache is warm, which is the normal state for an index this size.
- Every search includes all six facet aggregations and, for text queries, highlighting and the
  scoring function.

**What moved the numbers.** An earlier version put the fuzzy clause into every text query.
Taking one query ("headphones") apart showed where the time went:

| Variant of the same query | ES `took` p50 |
| --- | --- |
| everything, fuzzy clause included | 28 ms |
| without aggregations | 23 ms |
| without `function_score` | 24 ms |
| `track_total_hits: false` | 27 ms |
| fuzzy with `max_expansions: 10`, `prefix_length: 2` | 24 ms |
| **without the fuzzy clause** | **5 ms** |

So typo tolerance became a second pass that runs only when the exact query finds nothing.
Correctly spelled queries went from about 20 ms to 3–5 ms at p50; misspelled ones pay for two
round trips, which is the typo row above. That row uses single words; a two-word query with
two typos, like the German one in the screenshot further up, takes around 90 ms, because each
long word may differ by two edits and the expansions multiply.

Where the rest goes: the Service column sits 1–2 ms above Elasticsearch (JSON decoding and
mapping into typed read models), and HTTP another 5–6 ms above that, which is nginx, php-fpm and
the Laravel bootstrap. Laravel Octane would remove most of the latter; it's left out to keep the
stack plain. A profiling pass also caught facet labels being read from Redis once per facet
bucket, about 70 times per search; they're now read once per request.

## Tests

```bash
make check       # Pint, PHPStan, Deptrac and the four test suites
```

| Suite | What it covers | Needs |
| --- | --- | --- |
| Architecture | strict types, final classes, no facades or global helpers, security preset | nothing |
| Unit | value objects, aggregates, use case handlers with in-memory doubles, the DSL, the request builder, response parsing, the mapping | nothing, not even Laravel |
| Integration | Eloquent repositories, the event bus, the generator, the index lifecycle, the search engine's relevance (typos, synonyms, compounds, diacritics, facets), index sync and the stale-write race | SQLite, Elasticsearch |
| Feature | the HTTP API, validation, the 503 path, console commands, the demo page | SQLite, Elasticsearch |

Each Elasticsearch-backed test gets a random index prefix, so tests never touch the demo index and
can run next to it. Without a reachable node they're skipped locally; CI sets
`SEARCH_TESTS_REQUIRE_ES=1`, so there they fail instead. `phpunit.xml` uses `<server>` rather than
`<env>` overrides: inside the containers the real connection settings are already in `$_SERVER`,
and `<env>` would silently lose to them. A guard in `TestCase` refuses to run on anything but
in-memory SQLite.

## Decisions and trade-offs

- **DDD without ceremony where it buys nothing.** The Catalog aggregates exist because there are
  real invariants and real events; the catalogue *generator* writes rows directly, because pushing
  a million synthetic products through aggregates would only be slower.
- **Search reads tables, not Catalog's API.** A join in Search's own `CatalogReader` is the
  anti-corruption layer. The alternative, a published query API in Catalog, would be cleaner on
  paper and an order of magnitude slower for a full reindex.
- **One shard.** The million-product index is 656 MB; one shard is fastest at this size and
  keeps scoring statistics exact. Somewhere past 20–40 GB per shard I'd split.
- **`track_total_hits` capped at 10,000.** Counting every match of a broad query costs real time,
  and "10,000+ results" is what users see anyway. Paging past 10,000 would need `search_after`.
- **Facet labels resolved in PHP.** The index stores slugs and keys; labels come from a cached map.
  Renaming a brand doesn't change facet keys, and responses stay small.
- **Synonyms inline in the index settings.** Versioned with the code; changing them means a reindex,
  which is zero-downtime anyway. A merchandising team editing synonyms daily would get the synonyms
  API (ES 8.10+) and reloadable search analyzers instead.
- **No Scout.** Laravel Scout is great for "make this model searchable", but it hides exactly the
  parts this project is about: per-language analyzers, disjunctive facets, external versioning and
  the alias lifecycle.
- **Security is off in docker-compose** to keep the demo to one command. A real cluster runs with
  TLS and an API key, which the client supports with two more builder calls.

## The data

[`catalog:generate`](src/Catalog/Infrastructure/Console/GenerateCatalogCommand.php) builds the
catalogue from [`CatalogVocabulary`](src/Catalog/Infrastructure/Generator/CatalogVocabulary.php):
60 made-up brands, 7 departments, 29 categories and 94 product types, written the way shops in each
country name them, plus colours, materials and features. Prices are log-uniform within each
category's range, sales and reviews follow a long tail, and about 22% of products are out of stock.
It's seeded, so the same command gives the same catalogue. Rows go in through the query builder in
batches of 1,000 and skip model events, so nothing gets queued; the first start then builds the index.

## Licence

MIT
