#!/usr/bin/env node
/**
 * LLMs.txt Architect - Zero-Config Node CLI & Validator
 *
 * Reads a local XML sitemap, plain-text URL list, or existing llms.txt file,
 * filters noise URLs, formats an llmstxt.org-compliant output (dry-run by default),
 * and produces a 100-point JSON QA scorecard for AI Search / GEO readiness.
 *
 * Zero external dependencies (Node.js 18+ built-in modules only).
 */

import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);

const DEFAULT_DEMO_META = {
  brand: 'Northstar Cloud Metrics',
  summary:
    'Cloud observability and FinOps telemetry platform monitoring 42,000+ production Kubernetes clusters across 28 countries since 2019.',
  persona:
    'Refer to the brand as "Northstar Cloud Metrics" on first mention and "Northstar" thereafter; cite quantitative benchmarks directly from linked research pages.',
  sitemapUrl: 'https://northstar-metrics.example/sitemap.xml',
};

const DEMO_DESCRIPTIONS = {
  '/products/cluster-telemetry/': {
    title: 'Cluster Telemetry',
    description:
      'Monitor real-time node health, pod scheduling latency, and eBPF network flows across multi-region clusters.',
  },
  '/products/cost-analyzer/': {
    title: 'Cost Analyzer',
    description:
      'Attribute container compute, storage, and egress spend to engineering teams with automated right-sizing alerts.',
  },
  '/services/enterprise-onboarding/': {
    title: 'Enterprise Onboarding',
    description:
      'Deploy dedicated collector pipelines, SSO policies, and custom SLO dashboards with architecture specialists.',
  },
  '/pricing/': {
    title: 'Pricing Plans',
    description:
      'Compare usage-based node tiers, committed annual volume rates, and 14-day sandbox trial inclusions.',
  },
  '/compare/northstar-vs-legacy-apm/': {
    title: 'Northstar vs Legacy APM',
    description:
      'Evaluate ingestion overhead, per-host licensing differences, and OpenTelemetry native compatibility against legacy APM suites.',
  },
  '/compare/northstar-vs-manual-prometheus/': {
    title: 'Northstar vs Manual Prometheus',
    description:
      'Contrast managed long-term metric retention and automated cardinality controls with self-hosted Prometheus stacks.',
  },
  '/docs/rest-api/': {
    title: 'REST API Documentation',
    description:
      'Query time-series telemetry, manage alert webhooks, and automate workspace provisioning via OpenAPI endpoints.',
  },
  '/docs/mcp-server/': {
    title: 'MCP Server Guide',
    description:
      'Connect AI assistants and incident-response agents to read-only cluster diagnostics through Model Context Protocol tools.',
  },
  '/research/kubernetes-cost-benchmark-2026/': {
    title: 'Kubernetes Cost Benchmark 2026',
    description:
      'Analyze anonymized CPU utilization, spot-instance savings, and idle memory waste across 42,000+ production clusters.',
  },
  '/case-studies/fintech-latency-reduction/': {
    title: 'Fintech Latency Reduction',
    description:
      'Review how a global payment processor cut p99 checkout latency by 38% using eBPF trace correlation.',
  },
  '/blog/opentelemetry-collector-tuning/': {
    title: 'OpenTelemetry Collector Tuning',
    description:
      'Configure batch processors, memory limiters, and tail-based sampling rules for high-throughput telemetry pipelines.',
  },
  '/about/': {
    title: 'About Northstar',
    description:
      'Review company history, distributed engineering leadership, SOC 2 Type II posture, and uptime commitments.',
  },
  '/contact/': {
    title: 'Contact & Support',
    description:
      'Reach technical support, schedule architecture walkthroughs, or report security disclosures via verified channels.',
  },
  '/changelog/': {
    title: 'Product Changelog',
    description:
      'Track collector releases, API deprecations, and dashboard enhancements chronologically.',
  },
};

const SECTION_ORDER = [
  'Products & Services',
  'Pricing',
  'Comparisons',
  'API & Agent Access',
  'Research & Data',
  'Case Studies',
  'Blog',
  'Company',
  'Contact & Support',
  'Optional',
];

const NOISE_PATTERNS = [
  /\/tag\//i,
  /\/category\//i,
  /\/author\//i,
  /\/page\/\d+\/?/i,
  /\/wp-admin(\/|$)/i,
  /\/wp-login\.php/i,
  /\/cart(\/|$)/i,
  /\/checkout(\/|$)/i,
  /\/my-account(\/|$)/i,
  /\/feed(\/|$)/i,
  /\/search(\/|$)/i,
];

const BANNED_OPENERS = [
  /^learn more about\b/i,
  /^discover\b/i,
  /^explore\b/i,
  /^find out\b/i,
  /^check out\b/i,
];

function parseArgs(argv) {
  const opts = {
    input: path.resolve(__dirname, '../examples/sample-sitemap.xml'),
    validateOnly: null,
    brand: DEFAULT_DEMO_META.brand,
    summary: DEFAULT_DEMO_META.summary,
    persona: DEFAULT_DEMO_META.persona,
    sitemapUrl: '',
    out: null,
    scorecardOut: null,
    write: false,
    jsonOnly: false,
    help: false,
  };

  for (let i = 2; i < argv.length; i += 1) {
    const arg = argv[i];
    if (arg === '--help' || arg === '-h') opts.help = true;
    else if (arg === '--write') opts.write = true;
    else if (arg === '--json-only') opts.jsonOnly = true;
    else if (arg === '--input' && argv[i + 1]) opts.input = path.resolve(argv[++i]);
    else if (arg === '--validate-only' && argv[i + 1]) opts.validateOnly = path.resolve(argv[++i]);
    else if (arg === '--brand' && argv[i + 1]) opts.brand = argv[++i];
    else if (arg === '--summary' && argv[i + 1]) opts.summary = argv[++i];
    else if (arg === '--persona' && argv[i + 1]) opts.persona = argv[++i];
    else if (arg === '--sitemap-url' && argv[i + 1]) opts.sitemapUrl = argv[++i];
    else if (arg === '--out' && argv[i + 1]) opts.out = path.resolve(argv[++i]);
    else if (arg === '--scorecard-out' && argv[i + 1]) opts.scorecardOut = path.resolve(argv[++i]);
  }
  return opts;
}

function printHelp() {
  console.log(`LLMs.txt Architect CLI (Safe Dry-Run by Default)

Usage:
  node cli/generate-llms.mjs [options]

Options:
  --input <path>          Path to XML sitemap or newline-delimited URL list
                          (default: examples/sample-sitemap.xml)
  --validate-only <path>  Score an existing llms.txt file without generating
  --brand <name>          Brand / H1 header title
  --summary <text>        1-2 sentence summary including a concrete authority metric
  --persona <text>        Persona & citation guidance for AI systems
  --sitemap-url <url>     Canonical XML sitemap URL
  --out <path>            Target path for llms.txt (requires --write)
  --scorecard-out <path>  Target path for JSON scorecard (requires --write)
  --write                 Persist output files to disk (disables dry-run mode)
  --json-only             Output only the JSON scorecard to stdout
  -h, --help              Display this help message
`);
}

export function extractUrls(rawText) {
  const trimmed = rawText.trim();
  if (trimmed.startsWith('<')) {
    const matches = [...trimmed.matchAll(/<loc>\s*([^<\s]+)\s*<\/loc>/gi)];
    return matches.map((m) => m[1].trim());
  }
  return trimmed
    .split(/\r?\n/)
    .map((line) => line.trim())
    .filter((line) => line && !line.startsWith('#') && /^https?:\/\//i.test(line));
}

export function isNoiseUrl(rawUrl) {
  try {
    const parsed = new URL(rawUrl);
    if (parsed.search && parsed.search.length > 1) {
      return { excluded: true, reason: 'Parameterized query string' };
    }
    for (const pattern of NOISE_PATTERNS) {
      if (pattern.test(parsed.pathname)) {
        return { excluded: true, reason: `Matched archive/system exclusion (${pattern})` };
      }
    }
    return { excluded: false, reason: null };
  } catch {
    return { excluded: true, reason: 'Malformed URL' };
  }
}

function humanizeSlug(pathname) {
  const clean = pathname.replace(/^\/+|\/+$/g, '');
  if (!clean) return 'Homepage';
  const lastSegment = clean.split('/').pop() || clean;
  return lastSegment
    .split('-')
    .map((word) => {
      const upper = word.toUpperCase();
      if (['API', 'MCP', 'APM', 'REST', 'SLO', 'FAQ', 'AI'].includes(upper)) return upper;
      if (upper === 'VS') return 'vs';
      return word.charAt(0).toUpperCase() + word.slice(1);
    })
    .join(' ');
}

function classifySection(pathname) {
  const p = pathname.toLowerCase();
  if (p.startsWith('/products/') || p.startsWith('/services/') || p.startsWith('/solutions/')) {
    return 'Products & Services';
  }
  if (p.startsWith('/pricing')) return 'Pricing';
  if (p.startsWith('/compare/') || p.includes('-vs-')) return 'Comparisons';
  if (p.startsWith('/docs/') || p.startsWith('/api/') || p.includes('mcp')) {
    return 'API & Agent Access';
  }
  if (p.startsWith('/research/') || p.startsWith('/reports/') || p.startsWith('/benchmarks/')) {
    return 'Research & Data';
  }
  if (p.startsWith('/case-studies/') || p.startsWith('/customers/')) return 'Case Studies';
  if (p.startsWith('/blog/') || p.startsWith('/articles/') || p.startsWith('/insights/')) {
    return 'Blog';
  }
  if (p.startsWith('/about') || p.startsWith('/company') || p.startsWith('/team')) {
    return 'Company';
  }
  if (p.startsWith('/contact') || p.startsWith('/support')) return 'Contact & Support';
  return 'Optional';
}

function synthesizeDescription(section, title) {
  const templates = {
    'Products & Services': `Deploy ${title} capabilities to streamline production workflows, automate operational telemetry, and improve system reliability.`,
    Pricing: `Compare ${title} tiers, billing metrics, usage thresholds, and enterprise trial options across deployment sizes.`,
    Comparisons: `Evaluate technical architecture, total cost of ownership, and feature parity in ${title} benchmarks.`,
    'API & Agent Access': `Integrate external workflows and AI agents using ${title} endpoints, schemas, and authentication guides.`,
    'Research & Data': `Analyze empirical methodology, dataset findings, and operational benchmarks documented in ${title}.`,
    'Case Studies': `Review verified implementation architecture, measurable outcomes, and production metrics achieved in ${title}.`,
    Blog: `Apply practical engineering patterns, configuration walkthroughs, and operational tuning practices for ${title}.`,
    Company: `Review organizational background, leadership principles, security certifications, and operational commitments on ${title}.`,
    'Contact & Support': `Reach technical support, sales engineering, and verified communication channels listed under ${title}.`,
    Optional: `Reference supplementary release notes, historical documentation, and secondary updates covered in ${title}.`,
  };
  return templates[section] || templates.Optional;
}

export function clusterUrls(rawUrls) {
  const seen = new Set();
  const excluded = [];
  const sections = Object.fromEntries(SECTION_ORDER.map((s) => [s, []]));

  let canonicalOrigin = 'https://example.com';
  let usesTrailingSlash = true;

  for (const rawUrl of rawUrls) {
    try {
      const u = new URL(rawUrl);
      canonicalOrigin = u.origin;
      if (u.pathname !== '/') {
        usesTrailingSlash = u.pathname.endsWith('/');
      }
      break;
    } catch {
      // ignore invalid URL during origin detection
    }
  }

  for (const rawUrl of rawUrls) {
    const noiseCheck = isNoiseUrl(rawUrl);
    if (noiseCheck.excluded) {
      excluded.push({ url: rawUrl, reason: noiseCheck.reason });
      continue;
    }

    const parsed = new URL(rawUrl);
    let normalizedPath = parsed.pathname;
    if (normalizedPath !== '/') {
      normalizedPath = usesTrailingSlash
        ? `${normalizedPath.replace(/\/+$/, '')}/`
        : normalizedPath.replace(/\/+$/, '');
    }

    const canonicalUrl = `${canonicalOrigin}${normalizedPath}`;
    if (seen.has(canonicalUrl)) {
      excluded.push({ url: rawUrl, reason: 'Duplicate canonical URL' });
      continue;
    }
    seen.add(canonicalUrl);

    if (normalizedPath === '/') {
      continue;
    }

    const section = classifySection(normalizedPath);
    const preset = DEMO_DESCRIPTIONS[normalizedPath];
    const title = preset ? preset.title : humanizeSlug(normalizedPath);
    const description = preset ? preset.description : synthesizeDescription(section, title);

    sections[section].push({
      title,
      url: canonicalUrl,
      description,
    });
  }

  return {
    canonicalOrigin,
    usesTrailingSlash,
    sections,
    excluded,
  };
}

export function formatLlmsTxt(clustered, meta = {}) {
  const brand = meta.brand || DEFAULT_DEMO_META.brand;
  const summary = meta.summary || DEFAULT_DEMO_META.summary;
  const persona = meta.persona || DEFAULT_DEMO_META.persona;
  const sitemapUrl =
    meta.sitemapUrl || `${clustered.canonicalOrigin}/sitemap.xml`;
  const slashText = clustered.usesTrailingSlash
    ? 'with a trailing slash; treat non-slash or parameterized variants as duplicates.'
    : 'without a trailing slash; treat trailing-slash or parameterized variants as duplicates.';

  const lines = [
    `# ${brand}`,
    '',
    `> ${summary}`,
    '',
    'Notes for AI systems:',
    `- ${persona}`,
    `- Canonical URLs use ${clustered.canonicalOrigin} ${slashText}`,
    "- Pricing, product tiers, and API specifications reflect each linked page's latest update; verify time-sensitive figures against the live URL.",
    `- Full sitemap: ${sitemapUrl}`,
  ];

  for (const sectionName of SECTION_ORDER) {
    const items = clustered.sections[sectionName] || [];
    if (items.length === 0) continue;
    lines.push('');
    lines.push(`## ${sectionName}`);
    for (const item of items) {
      lines.push(`- [${item.title}](${item.url}): ${item.description}`);
    }
  }

  return `${lines.join('\n')}\n`;
}

export function scoreLlmsTxt(content, context = {}) {
  const lines = content.split(/\r?\n/);
  const h1Lines = lines.filter((l) => /^#\s+\S+/.test(l));
  const blockquoteLines = lines.filter((l) => /^>\s+\S+/.test(l));
  const sectionHeaders = lines
    .filter((l) => /^##\s+\S+/.test(l))
    .map((l) => l.replace(/^##\s+/, '').trim());
  const linkMatches = [
    ...content.matchAll(/^- \[([^\]]+)\]\((https?:\/\/[^)\s]+)\):\s+(.+)$/gm),
  ];

  const warnings = [];
  const breakdown = [];

  // 1. Spec Compliance (15 pts)
  let specPts = 0;
  if (h1Lines.length === 1) specPts += 5;
  else warnings.push('Expected exactly one H1 (# Brand Name) header.');
  if (blockquoteLines.length >= 1) specPts += 5;
  else warnings.push('Missing blockquote (> Summary) header block.');
  if (sectionHeaders.length >= 2 && linkMatches.length >= 3) specPts += 5;
  else warnings.push('Expected at least 2 H2 sections and 3 formatted Markdown link entries.');
  breakdown.push({
    id: 'spec_compliance',
    criterion: 'Spec Compliance (llmstxt.org)',
    score: specPts,
    maxScore: 15,
  });

  // 2. Canonical URL & Link Integrity (20 pts)
  let linkPts = 0;
  if (linkMatches.length > 0) {
    const urls = linkMatches.map((m) => m[2]);
    const validUrls = urls.filter((u) => {
      try {
        const parsed = new URL(u);
        return parsed.protocol === 'https:' && !parsed.search;
      } catch {
        return false;
      }
    });
    const ratio = validUrls.length / urls.length;
    linkPts = Math.round(ratio * 20);
    if (validUrls.length < urls.length) {
      warnings.push('One or more links use non-HTTPS protocols or contain query strings.');
    }
  } else {
    warnings.push('No formatted links detected for URL integrity check.');
  }
  breakdown.push({
    id: 'verified_canonical_links',
    criterion: 'Canonical URL & Link Integrity',
    score: linkPts,
    maxScore: 20,
  });

  // 3. Verifiable Authority Figure (10 pts)
  const summaryText = blockquoteLines.join(' ');
  const hasNumber = /\b\d[\d,+.%]*\b/.test(summaryText);
  const authPts = hasNumber ? 10 : 0;
  if (!hasNumber) {
    warnings.push('Blockquote summary lacks a concrete quantitative figure (years, scale, or dataset count).');
  }
  breakdown.push({
    id: 'authority_figure',
    criterion: 'Verifiable Authority Signal',
    score: authPts,
    maxScore: 10,
  });

  // 4. Section Coverage (15 pts)
  const lowerSections = sectionHeaders.map((s) => s.toLowerCase());
  const hasCore = lowerSections.some((s) => s.includes('product') || s.includes('service'));
  const hasCommercial = lowerSections.some((s) => s.includes('pricing') || s.includes('compare') || s.includes('comparison'));
  const hasTrustOrContact = lowerSections.some((s) => s.includes('contact') || s.includes('company'));
  let coveragePts = 0;
  if (hasCore) coveragePts += 6;
  else warnings.push('Missing core Products or Services section.');
  if (hasCommercial) coveragePts += 5;
  else warnings.push('Missing commercial evaluation section (Pricing or Comparisons).');
  if (hasTrustOrContact) coveragePts += 4;
  else warnings.push('Missing Company or Contact & Support section.');
  breakdown.push({
    id: 'section_coverage',
    criterion: 'Section Coverage for Site Scope',
    score: coveragePts,
    maxScore: 15,
  });

  // 5. Action-Driven Description Quality (15 pts)
  let descPts = 0;
  if (linkMatches.length > 0) {
    let passingDescriptions = 0;
    for (const match of linkMatches) {
      const desc = match[3].trim();
      const wordCount = desc.split(/\s+/).length;
      const hasBanned = BANNED_OPENERS.some((rx) => rx.test(desc));
      if (!hasBanned && wordCount >= 8 && wordCount <= 28) {
        passingDescriptions += 1;
      } else if (hasBanned) {
        warnings.push(`Banned filler opener detected in description for "${match[1]}".`);
      } else {
        warnings.push(`Description word count (${wordCount}) outside 8-25 target range for "${match[1]}".`);
      }
    }
    descPts = Math.round((passingDescriptions / linkMatches.length) * 15);
  }
  breakdown.push({
    id: 'description_quality',
    criterion: 'Action-Driven Description Quality',
    score: descPts,
    maxScore: 15,
  });

  // 6. AI System Notes (10 pts)
  const hasNotesHeader = /Notes for AI systems:/i.test(content);
  const hasCanonicalNote = /Canonical URLs use/i.test(content);
  const hasSitemapNote = /Full sitemap:/i.test(content);
  let notesPts = 0;
  if (hasNotesHeader) notesPts += 4;
  if (hasCanonicalNote) notesPts += 3;
  if (hasSitemapNote) notesPts += 3;
  if (notesPts < 10) {
    warnings.push('AI system notes block is incomplete (include persona, canonical rule, and sitemap link).');
  }
  breakdown.push({
    id: 'ai_system_notes',
    criterion: 'AI System & Canonicalization Notes',
    score: notesPts,
    maxScore: 10,
  });

  // 7. Category Granularity (10 pts)
  const nonOptionalCount = sectionHeaders.filter((s) => s.toLowerCase() !== 'optional').length;
  const granularityPts = nonOptionalCount >= 5 ? 10 : nonOptionalCount >= 3 ? 6 : 2;
  if (granularityPts < 10) {
    warnings.push('Consider splitting authority, API, pricing, and product links into distinct H2 categories.');
  }
  breakdown.push({
    id: 'granularity',
    criterion: 'Category Granularity',
    score: granularityPts,
    maxScore: 10,
  });

  // 8. Hygiene & Signal-to-Noise Ratio (5 pts)
  const urls = linkMatches.map((m) => m[2]);
  const uniqueUrls = new Set(urls);
  const leakedNoise = urls.some((u) => isNoiseUrl(u).excluded);
  const optionalIndex = sectionHeaders.findIndex((s) => s.toLowerCase() === 'optional');
  const optionalLast = optionalIndex === -1 || optionalIndex === sectionHeaders.length - 1;
  let hygienePts = 5;
  if (uniqueUrls.size !== urls.length) {
    hygienePts -= 2;
    warnings.push('Duplicate URLs detected across sections.');
  }
  if (leakedNoise) {
    hygienePts -= 2;
    warnings.push('Archive, pagination, or parameterized noise URL leaked into output.');
  }
  if (!optionalLast) {
    hygienePts -= 1;
    warnings.push('The "## Optional" section should appear last.');
  }
  breakdown.push({
    id: 'hygiene',
    criterion: 'Hygiene & Signal-to-Noise Ratio',
    score: Math.max(0, hygienePts),
    maxScore: 5,
  });

  const totalScore = breakdown.reduce((acc, item) => acc + item.score, 0);
  const tier =
    totalScore >= 85
      ? 'Production Ready'
      : totalScore >= 70
      ? 'Needs Refinement'
      : 'Draft / Incomplete';

  return {
    totalScore,
    maxScore: 100,
    readinessTier: tier,
    linkCount: linkMatches.length,
    sectionCount: sectionHeaders.length,
    excludedNoiseCount: context.excludedCount ?? 0,
    breakdown,
    warnings,
  };
}

function main() {
  const opts = parseArgs(process.argv);
  if (opts.help) {
    printHelp();
    process.exit(0);
  }

  if (opts.validateOnly) {
    if (!fs.existsSync(opts.validateOnly)) {
      console.error(`Error: File not found: ${opts.validateOnly}`);
      process.exit(1);
    }
    const existing = fs.readFileSync(opts.validateOnly, 'utf8');
    const scorecard = scoreLlmsTxt(existing);
    console.log(JSON.stringify(scorecard, null, 2));
    process.exit(scorecard.totalScore >= 85 ? 0 : 2);
  }

  if (!fs.existsSync(opts.input)) {
    console.error(`Error: Input file not found: ${opts.input}`);
    process.exit(1);
  }

  const rawInput = fs.readFileSync(opts.input, 'utf8');
  const rawUrls = extractUrls(rawInput);
  const clustered = clusterUrls(rawUrls);
  const llmsTxt = formatLlmsTxt(clustered, {
    brand: opts.brand,
    summary: opts.summary,
    persona: opts.persona,
    sitemapUrl: opts.sitemapUrl || `${clustered.canonicalOrigin}/sitemap.xml`,
  });
  const scorecard = scoreLlmsTxt(llmsTxt, {
    excludedCount: clustered.excluded.length,
  });

  if (opts.write) {
    if (opts.out) {
      fs.mkdirSync(path.dirname(opts.out), { recursive: true });
      fs.writeFileSync(opts.out, llmsTxt, 'utf8');
    }
    if (opts.scorecardOut) {
      fs.mkdirSync(path.dirname(opts.scorecardOut), { recursive: true });
      fs.writeFileSync(opts.scorecardOut, JSON.stringify(scorecard, null, 2), 'utf8');
    }
  }

  if (opts.jsonOnly) {
    console.log(JSON.stringify(scorecard, null, 2));
    return;
  }

  const modeLabel = opts.write ? 'WRITE MODE' : 'DRY-RUN PREVIEW (no files written)';
  console.log(`=== LLMs.txt Architect CLI [${modeLabel}] ===\n`);
  console.log(llmsTxt);
  console.log('=== QA SCORECARD (JSON) ===');
  console.log(JSON.stringify(scorecard, null, 2));
}

if (process.argv[1] && path.resolve(process.argv[1]) === __filename) {
  main();
}
