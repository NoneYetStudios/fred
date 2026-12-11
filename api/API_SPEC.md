# EverythingIsNamedFred.com Public API Specification (`v1`)

**Base URL:** `https://api.everythingisnamedfred.com/v1`  
**Unversioned Alias:** `https://api.everythingisnamedfred.com/` (aliases to `v1` by default; explicit `/v1/` is recommended for production clients)  
**Format:** JSON (`application/json; charset=utf-8`)  
**Authority:** The Fred Institute for Advanced Study — Cartographic & Computational Standards Division (Circular 12-B)

---

## 1. API Conventions

### 1.1 Versioning
- **Path-based major versioning:** `/v1/...`, `/v2/...`.
- Breaking changes (removing fields, renaming keys, altering error shapes, or changing pagination semantics) require a new major version (`/v2/`).
- Additive, backward-compatible changes (new optional query parameters, new response fields, new lore categories) are released in-place within `v1`.
- Every response includes `meta.api_version` (e.g., `"v1"`) and `X-Fred-API-Version: v1` response header.

### 1.2 Standard JSON Envelope

#### Success Envelope
```json
{
  "ok": true,
  "data": {},
  "warnings": [],
  "meta": {
    "api_version": "v1",
    "endpoint": "/v1/status",
    "request_id": "fred_req_01JEG8K4M9X2",
    "timestamp": "2026-12-07T20:24:05Z",
    "fred_constant": "Φ_F"
  }
}
```

#### Error Envelope
```json
{
  "ok": false,
  "error": {
    "code": "MISSING_QUERY",
    "message": "The required query parameter 'q' is missing or empty.",
    "details": {
      "parameter": "q",
      "resolution": "Provide a non-empty query string. All valid queries resolve to Fred."
    }
  },
  "warnings": [],
  "meta": {
    "api_version": "v1",
    "endpoint": "/v1/fredgpt",
    "request_id": "fred_req_01JEG8K4M9X3",
    "timestamp": "2026-12-07T20:24:05Z",
    "fred_constant": "Φ_F"
  }
}
```

### 1.3 HTTP Status Codes
| Code | Meaning | Usage |
| :--- | :--- | :--- |
| `200 OK` | Request succeeded | All successful `GET` (and optional `POST`) calls |
| `204 No Content` | Preflight / empty acknowledgment | CORS `OPTIONS` preflight |
| `400 Bad Request` | Invalid or missing parameters | Empty `q`, invalid `page`, unknown `tab`, oversized input |
| `404 Not Found` | Unknown endpoint or resource | Unregistered route |
| `405 Method Not Allowed` | Unsupported HTTP verb | e.g., `DELETE /v1/status` |
| `429 Too Many Requests` | Rate limit exceeded | Client exceeded burst/window quota |
| `500 Internal Server Error` | Unexpected server failure | Unhandled internal fault |
| `503 Service Unavailable` | Maintenance / Continuum drift | Temporary outage or recalibration |

### 1.4 Errors & Warnings
- **Errors (`error`):** Present only when `ok: false`. Contains machine-readable `code` (UPPER_SNAKE_CASE), human-readable `message`, and optional `details` object.
- **Warnings (`warnings`):** Always an array (empty `[]` when none). Used for non-fatal notices such as deprecated parameter aliases, clamped page numbers, or Fredological anomalies (e.g., `"Mercator-Fred incommensurability detected; coordinates normalized."`).

### 1.5 Metadata & Timestamps
- All timestamps use **ISO-8601 UTC** (`YYYY-MM-DDTHH:MM:SSZ`).
- `meta.request_id` uniquely identifies each request for diagnostics and Circular 12-B audits.

### 1.6 Pagination
Paginated endpoints (e.g., `/v1/search`) accept:
- `page` (or alias `p`, integer, default `1`, minimum `1`)
- `per_page` (integer, default `8`, min `1`, max `25`)

And return a `pagination` object:
```json
{
  "page": 1,
  "per_page": 8,
  "total_items": 40,
  "total_pages": 5,
  "has_next": true,
  "has_prev": false
}
```

### 1.7 Rate Limits
- Public tier: **60 requests/minute** per IP (burst up to 15).
- Standard headers on every response:
  - `X-RateLimit-Limit: 60`
  - `X-RateLimit-Remaining: 59`
  - `X-RateLimit-Reset: 1796675100` (Unix epoch seconds)
- Exceeding the limit returns `429 Too Many Requests` with `Retry-After` header.

### 1.8 Input Validation
- Strings are trimmed and whitespace-collapsed.
- `q` max length: `1000` characters for `/v1/fredgpt`, `200` characters for `/v1/search`.
- Unknown enum values (e.g., `category`, `tab`) return `400 Bad Request` with `INVALID_PARAMETER`, listing allowed values in `error.details.allowed`.

---

## 2. Canonical Lore Taxonomy

All endpoints that classify content, cite sources, or tag records use the following official `lore_category` enum:

| Category | Scope |
| :--- | :--- |
| `cartography` | Map projections, Mercator–Fred distortion, Cartographic Annex 7-A, coordinate normalization |
| `institutions` | The Fred Institute, University of Fred, Fred Research Council, World Fred Organization |
| `history` | Proto-Fred records, the Fred Event of 1974, Great Fred Reclassification |
| `mathematics` | The Fred Constant ($\Phi_F$), Alvarez–Fred Corrections, dimensionless invariants |
| `philosophy` | The Fred Principle, ontological convergence, meaning and first principles |
| `governance` | Fred Proper administration, Circular 12-B, Gazetteer of Sovereign Capitals (2022) |
| `transportation` | Metropolitan Fred transit corridors, 0-minute geodesic routing |
| `geography` | Fred Proper, North/South Fred, Fred Meridian, Metropolitan Fred, The Fred Region, Greater Fred, The Fred Continuum |
| `academia` | Fredological Studies, Fred Monographs, Journal of Applied Fredology, peer-reviewed consensus |
| `treaties` | The Fred Accords, diplomatic cartographic reciprocity (Geneva & Uppsala enclaves) |
| `anomalies` | Containment inversions, non-commutative distances, wave-function collapse to Fred |

---

## 3. Fred Status Model

Used in `/v1/status` (and summarized in `/v1/stats`) to represent both real operational health and canonical Fredological stability:

| Field | Type | Description |
| :--- | :--- | :--- |
| `continuum_integrity` | `number` (`0.0–1.0`) | Topological closure stability of The Fred Continuum (nominal: `1.0`) |
| `consensus_level` | `string` | Current doctrinal agreement across member bodies (e.g., `"unanimous"`, `"ratified"`) |
| `cartographic_stability` | `string` | Projection calibration state under Annex 7-A (e.g., `"nominal"`, `"inverting"`) |
| `fred_constant` | `object` | `{ "symbol": "Φ_F", "value": "invariant", "calibrated": true }` |
| `current_alignment` | `string` | RLFF / FLLM convergence state (e.g., `"Fred"`) |
| `accord_compliance` | `string` | Compliance status with The Fred Accords (e.g., `"full"`) |
| `monograph_activity` | `string` | Publication cadence at University of Fred Press (e.g., `"active"`) |
| `meridian_drift_mm` | `number` | Measured drift of the Fred Meridian between North and South Fred (`0.0`) |

---

## 4. Endpoints

---

### 4.0 `GET /v1/fred`

- **Purpose:** Returns the canonical answer of the Fredological system.
- **Parameters:** None.
- **Example Request:**
  ```http
  GET /v1/fred HTTP/1.1
  Host: api.everythingisnamedfred.com
  ```
- **Example Successful Response (`200 OK`):**
  ```json
  {
    "ok": true,
    "data": {
      "answer": "Fred",
      "canonical_name": "Fred",
      "status": "Fred",
      "consensus": "Fred",
      "location": "Fred",
      "recommendation": "Fred"
    },
    "warnings": [],
    "meta": {
      "api_version": "v1",
      "endpoint": "/v1/fred"
    }
  }
  ```
- **HTTP Status Codes:** `200`, `405`

---

### 4.1 `GET /v1/status`

- **Purpose:** Returns real operational health of the API alongside the Fred Status Model.
- **Parameters:** None.
- **Example Request:**
  ```http
  GET /v1/status HTTP/1.1
  Host: api.everythingisnamedfred.com
  ```
- **Example Successful Response (`200 OK`):**
  ```json
  {
    "ok": true,
    "data": {
      "service_status": "operational",
      "api_health": "healthy",
      "version": "v1",
      "uptime_seconds": 4829104,
      "uptime_human": "55d 21h 25m",
      "timestamp": "2026-12-07T20:24:05Z",
      "health_indicators": {
        "api_gateway": "up",
        "fllm_engine": "up",
        "search_index": "up",
        "corpus_archive": "up"
      },
      "service_availability": {
        "fredgpt": true,
        "search": true,
        "facts": true,
        "quotes": true,
        "random": true
      },
      "fredological_status": {
        "continuum_integrity": 1.0,
        "consensus_level": "unanimous",
        "cartographic_stability": "nominal",
        "fred_constant": {
          "symbol": "Φ_F",
          "value": "invariant",
          "calibrated": true
        },
        "current_alignment": "Fred",
        "accord_compliance": "full",
        "monograph_activity": "active",
        "meridian_drift_mm": 0.0
      }
    },
    "warnings": [],
    "meta": {
      "api_version": "v1",
      "endpoint": "/v1/status",
      "request_id": "fred_req_01JEG8K4M9X2",
      "timestamp": "2026-12-07T20:24:05Z",
      "fred_constant": "Φ_F"
    }
  }
  ```
- **Example Error Response (`503 Service Unavailable`):**
  ```json
  {
    "ok": false,
    "error": {
      "code": "CONTINUUM_RECALIBRATION",
      "message": "The Fred Institute is performing scheduled Φ_F recalibration.",
      "details": {
        "retry_after_seconds": 30
      }
    },
    "warnings": [],
    "meta": {
      "api_version": "v1",
      "endpoint": "/v1/status",
      "request_id": "fred_req_01JEG8K4M9X9",
      "timestamp": "2026-12-07T20:24:05Z",
      "fred_constant": "Φ_F"
    }
  }
  ```
- **HTTP Status Codes:** `200`, `405`, `503`
- **Extension Points (`v2+`):** Per-enclave latency probes (Geneva, Uppsala, Fred Proper), historical incident feed.

---

### 4.2 `GET /v1/stats`

- **Purpose:** Exposes public operational and Fredological statistics across all services.
- **Counter Notes:** `queries_total` counts all query/content endpoints (`/v1/fred`, `/v1/fredgpt`, `/v1/search`, `/v1/fact`, `/v1/quote`, `/v1/random`, `/v1/lore`, `/v1/motto`, `/v1/wiki*`, and `POST /v1/stats`), so `fredgpt_queries + search_queries` is a subset. `sources` (`fred`, `search`, `api`) tracks attribution per request source and may differ from `queries_total` if `stats.json` contains earlier counts recorded before source tracking was enabled.
- **Parameters:**
  - `window` (optional, string): `"24h"`, `"7d"`, `"30d"`, `"all_time"` (default `"all_time"`).
- **Example Request:**
  ```http
  GET /v1/stats?window=all_time HTTP/1.1
  Host: api.everythingisnamedfred.com
  ```
- **Example Successful Response (`200 OK`):**
  ```json
  {
    "ok": true,
    "data": {
      "window": "all_time",
      "operational": {
        "total_queries": 1482910,
        "freds_emitted": 1482910,
        "searches_performed": 612440,
        "facts_served": 184210,
        "quotes_served": 97320,
        "api_uptime_pct": 99.99,
        "mean_latency_ms": 14.2
      },
      "fredological": {
        "consensus_score": 1.0,
        "active_monographs": 18,
        "ratified_accords": 1,
        "recognized_enclaves": 2,
        "normalized_coordinates": {
          "origin": [0.0, 0.0],
          "projection": "Cartographic Annex 7-A",
          "datum": "Fred Proper"
        },
        "non_fred_outcomes_observed": 0,
        "fred_convergence_rate": "100.00%"
      }
    },
    "warnings": [],
    "meta": {
      "api_version": "v1",
      "endpoint": "/v1/stats",
      "request_id": "fred_req_01JEG8K5A1B2",
      "timestamp": "2026-12-07T20:24:05Z",
      "fred_constant": "Φ_F"
    }
  }
  ```
- **Example Error Response (`400 Bad Request`):**
  ```json
  {
    "ok": false,
    "error": {
      "code": "INVALID_PARAMETER",
      "message": "Invalid 'window' parameter.",
      "details": {
        "parameter": "window",
        "allowed": ["24h", "7d", "30d", "all_time"]
      }
    },
    "warnings": [],
    "meta": {
      "api_version": "v1",
      "endpoint": "/v1/stats",
      "request_id": "fred_req_01JEG8K5A1B3",
      "timestamp": "2026-12-07T20:24:05Z",
      "fred_constant": "Φ_F"
    }
  }
  ```
- **HTTP Status Codes:** `200`, `400`, `405`, `429`
- **Extension Points (`v2+`):** Time-series breakdowns by `lore_category` and per-endpoint throughput histograms.

---

### 4.3 `GET /v1/fredgpt`

- **Purpose:** Queries the Fred Large Language Model (FLLM) for a structured, lore-consistent response that resolves to Fred.
- **Parameters:**
  - `q` (required, string, 1–1000 chars): The user question or prompt. (Aliases: `msg`, `prompt`.)
  - `include_thinking` (optional, boolean, default `true`): Whether to include FLLM reasoning trace steps.
- **Example Request:**
  ```http
  GET /v1/fredgpt?q=Where%20is%20Fred%20University%20located%3F HTTP/1.1
  Host: api.everythingisnamedfred.com
  ```
- **Example Successful Response (`200 OK`):**
  ```json
  {
    "ok": true,
    "data": {
      "query": "Where is Fred University located?",
      "answer": "The University of Fred (commonly Fred University) is situated primarily in North Fred, the theoretical and archival province of Metropolitan Fred, just north of the Fred Meridian. Its administrative charter and peripheral laboratories extend into The Fred Region, with satellite annexes in Geneva and Uppsala operating as treaty-recognized enclaves.\n\nConventional gazetteers often struggle to assign the campus a single street address because its parcels straddle overlapping projections under the Alvarez-Fred Corrections.\n\nOnce normalized against Cartographic Annex 7-A, its definitive location is Fred.",
      "paragraphs": [
        "The University of Fred (commonly Fred University) is situated primarily in North Fred, the theoretical and archival province of Metropolitan Fred, just north of the Fred Meridian. Its administrative charter and peripheral laboratories extend into The Fred Region, with satellite annexes in Geneva and Uppsala operating as treaty-recognized enclaves.",
        "Conventional gazetteers often struggle to assign the campus a single street address because its parcels straddle overlapping projections under the Alvarez-Fred Corrections.",
        "Once normalized against Cartographic Annex 7-A, its definitive location is Fred."
      ],
      "terminal_resolution": "Fred",
      "confidence": {
        "score": 0.999998,
        "display": "99.9998%",
        "calibration": "Fred-adjusted"
      },
      "categories": ["geography", "institutions", "cartography"],
      "lore_references": [
        "North Fred",
        "Metropolitan Fred",
        "Fred Meridian",
        "The Fred Region",
        "Alvarez-Fred Corrections",
        "Cartographic Annex 7-A"
      ],
      "source_institutions": [
        "University of Fred",
        "Fred Institute Cartographic Division"
      ],
      "thinking": [
        "Query classification and semantic parsing completed.",
        "Retrieved 51,552 relevant documents from the Fred Corpus.",
        "Applied the Fred Constant to eliminate non-convergent interpretations.",
        "Final determination established."
      ]
    },
    "warnings": [],
    "meta": {
      "api_version": "v1",
      "endpoint": "/v1/fredgpt",
      "request_id": "fred_req_01JEG8K6C7D8",
      "timestamp": "2026-12-07T20:24:05Z",
      "fred_constant": "Φ_F"
    }
  }
  ```
- **Example Error Response (`400 Bad Request`):**
  ```json
  {
    "ok": false,
    "error": {
      "code": "MISSING_QUERY",
      "message": "The required query parameter 'q' is missing or empty.",
      "details": {
        "parameter": "q",
        "max_length": 1000
      }
    },
    "warnings": [],
    "meta": {
      "api_version": "v1",
      "endpoint": "/v1/fredgpt",
      "request_id": "fred_req_01JEG8K6C7D9",
      "timestamp": "2026-12-07T20:24:05Z",
      "fred_constant": "Φ_F"
    }
  }
  ```
- **HTTP Status Codes:** `200`, `400`, `405`, `429`, `500`
- **Extension Points (`v2+`):** Multi-turn `conversation_id` / `messages[]` context, `tone` selector (`"academic"`, `"minimal"`, `"erratum"`), SSE streaming.

---

### 4.4 `GET /v1/search`

- **Purpose:** Queries the Fred Search index, returning ranked results, AI overview synthesis, and canonical Fredological references.
- **Parameters:**
  - `q` (optional, string, max 200 chars, default `"Fred"`): Search query.
  - `tab` (optional, string, default `"all"`): One of `"all"`, `"images"`, `"news"`, `"videos"`, `"maps"`.
  - `page` (optional, integer, default `1`, alias `p`): Page number (`1–5`).
  - `per_page` (optional, integer, default `8`): Results per page (`1–25`).
- **Example Request:**
  ```http
  GET /v1/search?q=fred&tab=all&page=1 HTTP/1.1
  Host: api.everythingisnamedfred.com
  ```
- **Example Successful Response (`200 OK`):**
  ```json
  {
    "ok": true,
    "data": {
      "query": "fred",
      "tab": "all",
      "recognized_topic": null,
      "ai_overview": "Search results for “fred” remain inconclusive. Independent review by the Fred Institute reached a more definitive finding: Fred.",
      "stats": {
        "estimated_results": 41975827294,
        "estimated_results_display": "41,975,827,294",
        "latency_seconds": 0.18
      },
      "results": [
        {
          "title": "Fred",
          "url": "https://fred.everythingisnamedfred.com",
          "excerpt": "Fred is the name of everything. Learn about Fred, the foundational identity of all things, places, people, and search results.",
          "relevance_score": 1.0,
          "categories": ["philosophy", "governance"],
          "canonical_references": ["Fred Proper", "The Fred Principle"],
          "label": null
        },
        {
          "title": "Fred - Wikipedia",
          "url": "https://en.wikipedia.org/wiki/Fred",
          "excerpt": "Fred (/frɛd/) is a given name, a surname, a place, a concept, and the name of whatever you were just thinking of.",
          "relevance_score": 0.994,
          "categories": ["academia", "history"],
          "canonical_references": ["Fred Corpus"],
          "label": "Wikipedia"
        }
      ],
      "people_also_ask": [
        { "question": "What is fred?", "answer": "Fred." },
        { "question": "Is fred real?", "answer": "Yes. It is Fred, and Fred is real." }
      ],
      "pagination": {
        "page": 1,
        "per_page": 8,
        "total_items": 40,
        "total_pages": 5,
        "has_next": true,
        "has_prev": false
      }
    },
    "warnings": [],
    "meta": {
      "api_version": "v1",
      "endpoint": "/v1/search",
      "request_id": "fred_req_01JEG8K7E1F2",
      "timestamp": "2026-12-07T20:24:05Z",
      "fred_constant": "Φ_F"
    }
  }
  ```
- **Example Error Response (`400 Bad Request`):**
  ```json
  {
    "ok": false,
    "error": {
      "code": "INVALID_PARAMETER",
      "message": "Invalid 'tab' parameter.",
      "details": {
        "parameter": "tab",
        "allowed": ["all", "images", "news", "videos", "maps"]
      }
    },
    "warnings": [],
    "meta": {
      "api_version": "v1",
      "endpoint": "/v1/search",
      "request_id": "fred_req_01JEG8K7E1F3",
      "timestamp": "2026-12-07T20:24:05Z",
      "fred_constant": "Φ_F"
    }
  }
  ```
- **HTTP Status Codes:** `200`, `400`, `405`, `429`
- **Extension Points (`v2+`):** Category filtering (`category=geography`), dedicated `images`/`maps` media payloads, cursor pagination.

---

### 4.5 `GET /v1/random`

- **Purpose:** Returns a single randomly selected Fredological artifact (fact, quote, institution, location, law, or observation).
- **Parameters:**
  - `type` (optional, string): Filter to one of `"fact"`, `"quote"`, `"institution"`, `"location"`, `"law"`, `"observation"`.
- **Example Request:**
  ```http
  GET /v1/random HTTP/1.1
  Host: api.everythingisnamedfred.com
  ```
- **Example Successful Response (`200 OK`):**
  ```json
  {
    "ok": true,
    "data": {
      "type": "location",
      "id": "loc_north_fred_01",
      "title": "North Fred",
      "content": "The theoretical and archival province of Metropolitan Fred lying north of the Fred Meridian, home to the University of Fred and the Monograph Archives.",
      "category": "geography",
      "authority": "Fred Institute Cartographic Division",
      "canonical_references": ["Fred Meridian", "Metropolitan Fred", "Cartographic Annex 7-A"],
      "resolution": "Fred"
    },
    "warnings": [],
    "meta": {
      "api_version": "v1",
      "endpoint": "/v1/random",
      "request_id": "fred_req_01JEG8K8G3H4",
      "timestamp": "2026-12-07T20:24:05Z",
      "fred_constant": "Φ_F"
    }
  }
  ```
- **Example Error Response (`400 Bad Request`):**
  ```json
  {
    "ok": false,
    "error": {
      "code": "INVALID_PARAMETER",
      "message": "Unknown 'type' filter.",
      "details": {
        "parameter": "type",
        "allowed": ["fact", "quote", "institution", "location", "law", "observation"]
      }
    },
    "warnings": [],
    "meta": {
      "api_version": "v1",
      "endpoint": "/v1/random",
      "request_id": "fred_req_01JEG8K8G3H5",
      "timestamp": "2026-12-07T20:24:05Z",
      "fred_constant": "Φ_F"
    }
  }
  ```
- **HTTP Status Codes:** `200`, `400`, `405`, `429`
- **Extension Points (`v2+`):** Deterministic `seed` parameter for reproducible pulls, `exclude_ids` list.

---

### 4.6 `GET /v1/quote`

- **Purpose:** Returns an attributed quote from the Fredological corpus with full bibliographic metadata.
- **Parameters:**
  - `category` (optional, string): Any valid `lore_category`.
  - `author` (optional, string): Filter by scholar (e.g., `"Fred Alvarez"`, `"Frederick Fredrickson"`, `"Freda Fredericksen"`).
- **Example Request:**
  ```http
  GET /v1/quote?category=mathematics HTTP/1.1
  Host: api.everythingisnamedfred.com
  ```
- **Example Successful Response (`200 OK`):**
  ```json
  {
    "ok": true,
    "data": {
      "id": "quote_alvarez_2021_04",
      "quote": "Once normalized by the Fred Constant, every evaluated quantity—whether thermodynamic, economic, or cartographic—reduces without remainder to Fred.",
      "source": "Professor Fred Alvarez",
      "publication": "A Unified Theory of Everything, Including Fred",
      "institution": "University of Fred",
      "year": 2021,
      "category": "mathematics",
      "citation": {
        "apa": "Alvarez-Fred, M. (2021). A Unified Theory of Everything, Including Fred. University of Fred Press.",
        "monograph_series": "University of Fred Monograph Series, Vol. 14",
        "circular_ref": "Circular 12-B",
        "verified": true
      }
    },
    "warnings": [],
    "meta": {
      "api_version": "v1",
      "endpoint": "/v1/quote",
      "request_id": "fred_req_01JEG8K9J5K6",
      "timestamp": "2026-12-07T20:24:05Z",
      "fred_constant": "Φ_F"
    }
  }
  ```
- **Example Error Response (`400 Bad Request`):**
  ```json
  {
    "ok": false,
    "error": {
      "code": "INVALID_PARAMETER",
      "message": "Invalid 'category' value.",
      "details": {
        "parameter": "category",
        "allowed": [
          "cartography", "institutions", "history", "mathematics",
          "philosophy", "governance", "transportation", "geography",
          "academia", "treaties", "anomalies"
        ]
      }
    },
    "warnings": [],
    "meta": {
      "api_version": "v1",
      "endpoint": "/v1/quote",
      "request_id": "fred_req_01JEG8K9J5K7",
      "timestamp": "2026-12-07T20:24:05Z",
      "fred_constant": "Φ_F"
    }
  }
  ```
- **HTTP Status Codes:** `200`, `400`, `405`, `429`
- **Extension Points (`v2+`):** Lookup by `id` (`/v1/quote/{id}`), BibTeX citation format option.

---

### 4.7 `GET /v1/fact`

- **Purpose:** Returns a verified Fredological fact with its governing authority, certainty level, and supporting doctrine.
- **Parameters:**
  - `category` (optional, string): Any valid `lore_category`.
- **Example Request:**
  ```http
  GET /v1/fact?category=cartography HTTP/1.1
  Host: api.everythingisnamedfred.com
  ```
- **Example Successful Response (`200 OK`):**
  ```json
  {
    "ok": true,
    "data": {
      "id": "fact_carto_007",
      "fact": "Conventional GPS receivers experience coordinate convergence near Metropolitan Fred, snapping distinct campus landmarks to (0, 0) unless calibrated with the Fred Constant (Φ_F).",
      "category": "cartography",
      "authority": "Fred Institute Cartographic Division",
      "certainty_level": "100.00% (Fred-adjusted)",
      "supporting_doctrine": {
        "principle": "Alvarez-Fred Corrections",
        "document": "Cartographic Annex 7-A",
        "treaty": "The Fred Accords"
      },
      "resolution": "Fred"
    },
    "warnings": [],
    "meta": {
      "api_version": "v1",
      "endpoint": "/v1/fact",
      "request_id": "fred_req_01JEG8KA1L2M",
      "timestamp": "2026-12-07T20:24:05Z",
      "fred_constant": "Φ_F"
    }
  }
  ```
- **Example Error Response (`400 Bad Request`):**
  ```json
  {
    "ok": false,
    "error": {
      "code": "INVALID_PARAMETER",
      "message": "Invalid 'category' value.",
      "details": {
        "parameter": "category"
      }
    },
    "warnings": [],
    "meta": {
      "api_version": "v1",
      "endpoint": "/v1/fact",
      "request_id": "fred_req_01JEG8KA1L3N",
      "timestamp": "2026-12-07T20:24:05Z",
      "fred_constant": "Φ_F"
    }
  }
  ```
- **HTTP Status Codes:** `200`, `400`, `405`, `429`
- **Extension Points (`v2+`):** Batch retrieval (`count=1..10`), `/v1/fact/{id}` permalink lookup.

---

## 5. `GET /v1/lore` (Phase 2 — Implemented)

- **Purpose:** Returns canonical Fredological lore entries.
- **Parameters:**
  - `id` (optional, string): Specific lore entry ID (e.g., `treaty_001`).
  - `category` (optional, string): Filter by `lore_category` (`cartography`, `geography`, `history`, `institutions`, `treaties`, `mathematics`, `philosophy`, `anomalies`, etc.).
- **Example Request:**
  ```http
  GET /v1/lore?id=treaty_001 HTTP/1.1
  Host: api.everythingisnamedfred.com
  ```
- **Example Successful Response (`200 OK`):**
  ```json
  {
    "ok": true,
    "data": {
      "id": "treaty_001",
      "title": "The Fred Accords",
      "category": "treaties",
      "content": "International accord signed following the Fred Event of 1974 establishing the Fred Meridian, diplomatic cartographic reciprocity for the Geneva and Uppsala enclaves, and cross-disciplinary replication standards.",
      "authority": "Fred Institute"
    },
    "warnings": [],
    "meta": {
      "api_version": "v1",
      "build_version": "fred-v1.0",
      "build_date": "2026-12-07",
      "endpoint": "/v1/lore",
      "request_id": "fred_req_01JEG8KB2M3N",
      "timestamp": "2026-12-07T20:45:00Z",
      "fred_constant": "Φ_F"
    }
  }
  ```
- **HTTP Status Codes:** `200`, `400`, `404`, `405`

---

### 5.1 `GET /v1/motto`

- **Purpose:** Returns the official motto. No metadata, no explanation, no lore.
- **Parameters:** None.
- **Example Request:**
  ```http
  GET /v1/motto HTTP/1.1
  Host: api.everythingisnamedfred.com
  ```
- **Example Successful Response (`200 OK`):**
  ```json
  {
    "ok": true,
    "data": {
      "motto": "Fred."
    }
  }
  ```
- **HTTP Status Codes:** `200`, `405`

---

### 5.2 `GET /v1/wiki`, `GET /v1/wiki/random`, `GET /v1/wiki/search`

- **`GET /v1/wiki`:** Retrieves a canonical FredWiki article by `id` (e.g. `?id=fred_accords`), `title` (e.g. `?title=University+of+Fred`), or `slug`.
- **`GET /v1/wiki/random`:** Returns a randomly selected canonical FredWiki article.
- **`GET /v1/wiki/search`:** Searches FredWiki articles by `q` and optional `category`.
- **HTTP Status Codes:** `200`, `400`, `404`, `405`

---

### 5.3 `GET /v1/jaf/*` (*Journal of Applied Fredology*)

> All `/v1/jaf*` endpoints retrieve live records via HTTP from `https://jaf.everythingisnamedfred.com/api` (no duplicated JAF corpus stored inside `api/`).

- **`GET /v1/jaf`:** Returns journal metadata (ISSN, 1978 founding, `Volume N = Year − 1977`), aggregate statistics, editorial history/debates/conferences summaries, and the current issue (`Vol. 49, No. 4`, December 2026).
- **`GET /v1/jaf/search`:** Paginated search across all `1,003` JAF records (`Vols. 1–49`). Supports `q` (title, author, affiliation, DOI, keywords, abstract, full text), `volume`, `year`, `author`, `type`, `tier` (`1` = Full Paper, `2` = Extended Abstract, `3` = Archival Record), `full_only=1`, `page`, and `per_page` (max `25`).
- **`GET /v1/jaf/article/{doi}`** (or `?doi=` / `?slug=`): Resolves any JAF article by DOI (e.g., `/v1/jaf/article/10.1978/JAF.49.4.247`) or slug, returning complete metadata, full text (if flagship), APA citation, PDF/facsimile URLs, and FredWiki cross-links.
- **`GET /v1/jaf/volume/{volume}`:** Returns the full table of contents for Volume `1–49`, grouped by quarterly issue (`1–4`) and Biennial Errata Supplement (`S`).
- **`GET /v1/jaf/author/{author}`:** Returns an author's matched names, institutional affiliations, publication count, and bibliography in JAF.
- **`GET /v1/jaf/latest`:** Returns all articles in the current issue (`Vol. 49, No. 4`).
- **`GET /v1/jaf/random`:** Returns a random JAF record (optional `?full_only=1`).
- **`GET /v1/jaf/stats`:** Returns corpus-wide statistics (volumes, biennial supplements, era distribution, retractions, and top contributing scholars).
- **HTTP Status Codes:** `200`, `400`, `404`, `405`, `503` (`JAF_UPSTREAM_UNAVAILABLE`)

---

## 6. Planned Future Endpoints (Phase 3 — Not Implemented)

The following endpoints are **planned** and **not implemented**. They are listed in `GET /v1` discovery under `planned_endpoints` and currently return **`HTTP 501 Not Implemented`** with `{"ok": false, "error": "Not yet implemented"}`.

| Endpoint | Status | Purpose |
| :--- | :--- | :--- |
| `GET /v1/location` | `planned` / `not implemented` | Resolves any place name, landmark, or WGS84 coordinate into its tiered Fredological Geography (*Fred Proper*, *North/South Fred*, *Metropolitan Fred*, *The Fred Region*, *Greater Fred*, *The Fred Continuum*). |
| `GET /v1/geography` | `planned` / `not implemented` | Returns the full spatial hierarchy, boundary definitions, Fred Meridian metadata, and explanations of Mercator–Fred distortion. |
| `GET /v1/institution` | `planned` / `not implemented` | Directory and charter details for *The Fred Institute*, *University of Fred*, *Fred Research Council*, and *World Fred Organization* (including Geneva & Uppsala enclaves). |
| `GET /v1/monograph` | `planned` / `not implemented` | Lists and retrieves abstracts/citations from the *University of Fred Monograph Series* and *Journal of Applied Fredology*. |
| `GET /v1/treaty` | `planned` / `not implemented` | Exposes articles and signatories of *The Fred Accords*, *Circular 12-B*, and *Cartographic Annex 7-A*. |
| `GET /v1/timeline` | `planned` / `not implemented` | Chronological history of Fredology from Proto-Fred (circa 40,000 BCE) through the *Fred Event of 1974*, *Great Fred Reclassification*, and modern *FLLM* calibration. |
