# LLMs.txt Architect for WordPress (`llms-txt-architect-wp`)

[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg)](LICENSE)
[![WordPress](https://img.shields.io/badge/WordPress-6.2%2B-21759B.svg)](llms-txt-architect.php)
[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4.svg)](includes/class-llms-generator.php)
[![Node CLI](https://img.shields.io/badge/Node_CLI-18%2B_(Zero_Deps)-339933.svg)](cli/generate-llms.mjs)

Lightweight, provider-agnostic WordPress plugin and zero-dependency Node.js CLI/validator to generate, normalize, and score [`llms.txt`](https://llmstxt.org/) files for **AI Search & Generative Engine Optimization (GEO / AEO)**.

Designed with **safe dry-run defaults**: no external API keys, no vendor lock-in, and zero automatic writes to disk or public endpoints until explicitly enabled by an administrator.

---

## Key Capabilities

- **Safe Dry-Run Preview by Default:** Inspect generated `llms.txt` Markdown and QA diagnostics inside WP Admin (`Tools -> LLMs.txt Architect`) or stdout before exposing a live route or downloading the file.
- **Automatic Sitemap Hygiene:** Strips taxonomy archives (`/tag/`, `/category/`, `/author/`), pagination (`/page/2/`), cart/login routes, and parameterized URLs so AI agents index high-signal canonical URLs.
- **100-Point GEO / AEO QA Scorecard:** Evaluates spec compliance, canonical link integrity, quantitative authority signals, commercial section coverage, verb-led descriptions, AI system notes, category granularity, and URL hygiene.
- **Zero-Config Node CLI & Validator:** Run offline checks against any XML sitemap, newline URL list, or existing `llms.txt` file using standard Node 18+ built-in modules (`node:fs`, `node:path`, `node:url`).

---

## How to Test in 60 Seconds

### Option A: Zero-Config Node CLI (No Install Required)

Run the CLI directly with Node.js 18+. With no arguments, it parses `examples/sample-sitemap.xml` in **dry-run mode**, filters 4 intentional noise URLs, prints the formatted `llms.txt`, and outputs the 100-point JSON scorecard:

```bash
node cli/generate-llms.mjs
```

Validate an existing `llms.txt` file and return a JSON scorecard (exits `0` when score >= 85):

```bash
node cli/generate-llms.mjs --validate-only examples/expected-llms.txt
```

### Option B: WordPress Admin Plugin (Safe Dry-Run Preview)

1. Compress or upload the repository folder into `wp-content/plugins/llms-txt-architect-wp/` and activate **LLMs.txt Architect** in WordPress.
2. Open **Tools -> LLMs.txt Architect**.
3. Review the preloaded demo fixture (or switch **URL Source** to *Published WordPress Pages & Posts* or *Custom Pasted Sitemap XML*), inspect the **QA Scorecard**, and click **Download llms.txt File** — or uncheck **Dry-Run Mode** when ready to serve `/llms.txt` dynamically as `text/plain; charset=utf-8`.

---

## Architecture Overview

```text
llms-txt-architect-wp/
├── README.md                         # Executive overview, quickstart, and EN/ES guide
├── LICENSE                           # MIT License
├── llms-txt-architect.php            # WP plugin bootstrap, nonces, capability checks, admin UI
├── includes/
│   └── class-llms-generator.php      # Sitemap XML parser, noise filter, formatter, QA engine
├── cli/
│   └── generate-llms.mjs             # Zero-dependency Node 18+ CLI generator & validator
├── examples/
│   ├── sample-sitemap.xml            # Fictional demo sitemap (15 canonical + 4 noise URLs)
│   └── expected-llms.txt             # Deterministic reference output (100/100 QA score)
└── docs/
    └── qa-scorecard.md               # 100-point GEO/AEO scoring rubric & JSON schema
```

### Security & Engineering Principles

- **Strict WordPress Guards:** Enforces `ABSPATH` checks, `current_user_can( 'manage_options' )`, `check_admin_referer()` nonces, `LIBXML_NONET` XML parsing, input sanitization, and output escaping.
- **Provider-Agnostic Determinism:** Uses deterministic URL clustering and verb-led templates without calling paid LLM APIs or storing credentials.
- **Non-Destructive Delivery:** Virtual `/llms.txt` routing remains off while Dry-Run Mode is checked, avoiding unexpected root filesystem mutations.

---

## QA Scorecard Summary

Detailed pass conditions and JSON schemas are documented in [`docs/qa-scorecard.md`](docs/qa-scorecard.md). Weights represent reference targets across 8 dimensions:

| Dimension | Max Points | Focus Area |
|-----------|------------|------------|
| Spec Compliance | 15 | Single `# H1`, `>` summary, `##` sections, `- [Title](URL): Desc` syntax |
| Canonical Link Integrity | 20 | Clean `https://` URLs, consistent trailing slashes, no query parameters |
| Verifiable Authority Signal | 10 | Concrete quantitative metric in the summary blockquote |
| Section Coverage | 15 | Core offerings, Pricing/Comparisons, and Company/Contact coverage |
| Description Quality | 15 | Concise 8–25 word verb-first outcomes without filler openers |
| AI System Notes | 10 | Persona guidance, canonical host rule, freshness note, sitemap URL |
| Category Granularity | 10 | Distinct H2 grouping across commercial, technical, and proof pages |
| Hygiene & Signal-to-Noise | 5 | Deduplicated links, zero archive/cart noise, `## Optional` placed last |

---

## Bilingual Support / Soporte Bilingüe (EN/ES)

- **English (Primary):** Code identifiers, CLI flags, inline documentation, and default templates are maintained in English for universal developer compatibility and standard `llmstxt.org` parsing.
- **Español (Compatible):** El plugin es totalmente compatible con sitios WordPress en español o bilingües (EN/ES). Puedes redactar el título de marca (`H1`), el resumen con métricas verificables, las notas de sistema para IA y los extractos de páginas directamente en español desde **Herramientas -> LLMs.txt Architect** (modo *Dry-Run* seguro activo por defecto, sin claves API ni bloqueo de proveedor), además de localizar cadenas de interfaz mediante el `Text Domain: llms-txt-architect`.

---

## Author & License

Created by **NessOjeda** — Web Manager & AI-Native Web Developer.  
Released under the [MIT License](LICENSE).
