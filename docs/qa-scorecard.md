# AI Search & GEO Readiness QA Scorecard

`llms-txt-architect-wp` evaluates generated or existing `llms.txt` files against a deterministic **100-point rubric** aligned with the [llmstxt.org](https://llmstxt.org/) specification and Generative Engine Optimization (GEO / AEO) retrieval patterns.

Rubric weights below represent target reference thresholds implemented identically across the WordPress PHP engine (`includes/class-llms-generator.php`) and the zero-config Node CLI (`cli/generate-llms.mjs`).

---

## 1. Scoring Rubric (100 Points Total)

| # | Criterion | Max Pts | Pass Condition |
|---|-----------|---------|----------------|
| 1 | **Spec Compliance (`spec_compliance`)** | 15 | Contains a single `# H1` brand header, a `>` blockquote summary, at least two `## H2` category headings, and valid `- [Title](URL): Description` items. |
| 2 | **Canonical URL & Link Integrity (`verified_canonical_links`)** | 20 | Links use valid `https://` URLs with consistent host and trailing-slash formatting and omit session or tracking query parameters. |
| 3 | **Verifiable Authority Signal (`authority_figure`)** | 10 | Blockquote summary includes at least one concrete quantitative metric (e.g., years in operation, active deployments, dataset scale) rather than vague superlatives. |
| 4 | **Section Coverage (`section_coverage`)** | 15 | Covers core offerings (`Products & Services`), commercial evaluation (`Pricing` or `Comparisons`), and organizational trust (`Company` or `Contact & Support`). |
| 5 | **Action-Driven Description Quality (`description_quality`)** | 15 | Descriptions stay concise (target 8–25 words, accepted up to 28 words), lead with an action verb + concrete outcome, and avoid filler openers. |
| 6 | **AI System & Canonicalization Notes (`ai_system_notes`)** | 10 | Includes a `Notes for AI systems:` block specifying brand/persona rules, canonical URL handling, freshness guidance, and the full XML sitemap URL. |
| 7 | **Category Granularity (`granularity`)** | 10 | Separates distinct intents (Products, Pricing, Comparisons, API/MCP Docs, Research, Case Studies) into at least 5 dedicated non-optional `##` sections. |
| 8 | **Hygiene & Signal-to-Noise Ratio (`hygiene`)** | 5 | Free of duplicate links and archive/system noise routes; places `## Optional` as the final section when secondary links are present. |

---

## 2. Readiness Tiers

- **85 – 100 (`Production Ready`):** Suitable for publishing at `https://<domain>/llms.txt` as `text/plain; charset=utf-8`.
- **70 – 84 (`Needs Refinement`):** Structurally valid Markdown, though typically missing quantitative authority proof, commercial pages, or concise verb-led descriptions.
- **0 – 69 (`Draft / Incomplete`):** Requires structural fixes, canonical cleanup, or broader section coverage before deployment.

---

## 3. Description Quality Rules

### Discouraged Filler Openers (Automatically Flagged)
- `Learn more about...`
- `Discover...`
- `Explore...`
- `Find out...`
- `Check out...`

### Recommended Pattern: `[Action Verb] + [Concrete Object / Outcome]`
- **Good:** `Compare usage-based node tiers, committed annual volume rates, and 14-day sandbox trial inclusions.`
- **Good:** `Connect AI assistants and incident-response agents to read-only cluster diagnostics through Model Context Protocol tools.`

---

## 4. Automatic Noise Exclusion Rules

During sitemap ingestion, both the WordPress generator and Node CLI automatically exclude low-signal paths so LLM context windows stay focused on canonical evergreen pages:

- Taxonomy & author archives (`/tag/*`, `/category/*`, `/author/*`)
- Paginated index views (`/page/2/`, `/blog/page/3/`)
- WordPress admin, auth, and feed routes (`/wp-admin/*`, `/wp-login.php`, `/feed/*`)
- Transactional or session routes (`/cart/*`, `/checkout/*`, `/my-account/*`)
- Parameterized URLs containing query strings (`?session=...`, `?utm_source=...`)

---

## 5. Sample JSON Scorecard Output

Running `node cli/generate-llms.mjs --json-only` against `examples/sample-sitemap.xml` outputs:

```json
{
  "totalScore": 100,
  "maxScore": 100,
  "readinessTier": "Production Ready",
  "linkCount": 14,
  "sectionCount": 10,
  "excludedNoiseCount": 4,
  "breakdown": [
    { "id": "spec_compliance", "criterion": "Spec Compliance (llmstxt.org)", "score": 15, "maxScore": 15 },
    { "id": "verified_canonical_links", "criterion": "Canonical URL & Link Integrity", "score": 20, "maxScore": 20 },
    { "id": "authority_figure", "criterion": "Verifiable Authority Signal", "score": 10, "maxScore": 10 },
    { "id": "section_coverage", "criterion": "Section Coverage for Site Scope", "score": 15, "maxScore": 15 },
    { "id": "description_quality", "criterion": "Action-Driven Description Quality", "score": 15, "maxScore": 15 },
    { "id": "ai_system_notes", "criterion": "AI System & Canonicalization Notes", "score": 10, "maxScore": 10 },
    { "id": "granularity", "criterion": "Category Granularity", "score": 10, "maxScore": 10 },
    { "id": "hygiene", "criterion": "Hygiene & Signal-to-Noise Ratio", "score": 5, "maxScore": 5 }
  ],
  "warnings": []
}
```
