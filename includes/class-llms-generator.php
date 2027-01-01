<?php
/**
 * Core Sitemap/URL Parser, llms.txt Formatter, and QA Scorecard Engine.
 *
 * @package LLMsTxtArchitect
 */

if ( ! defined( 'ABSPATH' ) && PHP_SAPI !== 'cli' ) {
	exit;
}

if ( ! class_exists( 'LLMS_Txt_Generator' ) ) {

	/**
	 * Generates, normalizes, and scores llmstxt.org files with safe defaults.
	 */
	class LLMS_Txt_Generator {

		/**
		 * Ordered canonical section headings per llmstxt.org conventions.
		 *
		 * @var string[]
		 */
		private $section_order = array(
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
		);

		/**
		 * Regex patterns for low-signal or system URLs excluded automatically.
		 *
		 * @var string[]
		 */
		private $noise_patterns = array(
			'#/tag/#i',
			'#/category/#i',
			'#/author/#i',
			'#/page/[0-9]+/?#i',
			'#/wp-admin(/|$)#i',
			'#/wp-login\.php#i',
			'#/cart(/|$)#i',
			'#/checkout(/|$)#i',
			'#/my-account(/|$)#i',
			'#/feed(/|$)#i',
			'#/search(/|$)#i',
		);

		/**
		 * Filler openers discouraged in AI-facing link descriptions.
		 *
		 * @var string[]
		 */
		private $banned_openers = array(
			'/^learn more about\b/i',
			'/^discover\b/i',
			'/^explore\b/i',
			'/^find out\b/i',
			'/^check out\b/i',
		);

		/**
		 * Returns fictional demo metadata and sample URLs for zero-setup testing.
		 *
		 * @return array<string,mixed>
		 */
		public function get_demo_fixture() {
			return array(
				'brand'       => 'Northstar Cloud Metrics',
				'summary'     => 'Cloud observability and FinOps telemetry platform monitoring 42,000+ production Kubernetes clusters across 28 countries since 2019.',
				'persona'     => 'Refer to the brand as "Northstar Cloud Metrics" on first mention and "Northstar" thereafter; cite quantitative benchmarks directly from linked research pages.',
				'sitemap_url' => 'https://northstar-metrics.example/sitemap.xml',
				'items'       => array(
					array(
						'url'         => 'https://northstar-metrics.example/',
						'title'       => 'Northstar Cloud Metrics',
						'description' => '',
					),
					array(
						'url'         => 'https://northstar-metrics.example/products/cluster-telemetry/',
						'title'       => 'Cluster Telemetry',
						'description' => 'Monitor real-time node health, pod scheduling latency, and eBPF network flows across multi-region clusters.',
					),
					array(
						'url'         => 'https://northstar-metrics.example/products/cost-analyzer/',
						'title'       => 'Cost Analyzer',
						'description' => 'Attribute container compute, storage, and egress spend to engineering teams with automated right-sizing alerts.',
					),
					array(
						'url'         => 'https://northstar-metrics.example/services/enterprise-onboarding/',
						'title'       => 'Enterprise Onboarding',
						'description' => 'Deploy dedicated collector pipelines, SSO policies, and custom SLO dashboards with architecture specialists.',
					),
					array(
						'url'         => 'https://northstar-metrics.example/pricing/',
						'title'       => 'Pricing Plans',
						'description' => 'Compare usage-based node tiers, committed annual volume rates, and 14-day sandbox trial inclusions.',
					),
					array(
						'url'         => 'https://northstar-metrics.example/compare/northstar-vs-legacy-apm/',
						'title'       => 'Northstar vs Legacy APM',
						'description' => 'Evaluate ingestion overhead, per-host licensing differences, and OpenTelemetry native compatibility against legacy APM suites.',
					),
					array(
						'url'         => 'https://northstar-metrics.example/compare/northstar-vs-manual-prometheus/',
						'title'       => 'Northstar vs Manual Prometheus',
						'description' => 'Contrast managed long-term metric retention and automated cardinality controls with self-hosted Prometheus stacks.',
					),
					array(
						'url'         => 'https://northstar-metrics.example/docs/rest-api/',
						'title'       => 'REST API Documentation',
						'description' => 'Query time-series telemetry, manage alert webhooks, and automate workspace provisioning via OpenAPI endpoints.',
					),
					array(
						'url'         => 'https://northstar-metrics.example/docs/mcp-server/',
						'title'       => 'MCP Server Guide',
						'description' => 'Connect AI assistants and incident-response agents to read-only cluster diagnostics through Model Context Protocol tools.',
					),
					array(
						'url'         => 'https://northstar-metrics.example/research/kubernetes-cost-benchmark-2026/',
						'title'       => 'Kubernetes Cost Benchmark 2026',
						'description' => 'Analyze anonymized CPU utilization, spot-instance savings, and idle memory waste across 42,000+ production clusters.',
					),
					array(
						'url'         => 'https://northstar-metrics.example/case-studies/fintech-latency-reduction/',
						'title'       => 'Fintech Latency Reduction',
						'description' => 'Review how a global payment processor cut p99 checkout latency by 38% using eBPF trace correlation.',
					),
					array(
						'url'         => 'https://northstar-metrics.example/blog/opentelemetry-collector-tuning/',
						'title'       => 'OpenTelemetry Collector Tuning',
						'description' => 'Configure batch processors, memory limiters, and tail-based sampling rules for high-throughput telemetry pipelines.',
					),
					array(
						'url'         => 'https://northstar-metrics.example/about/',
						'title'       => 'About Northstar',
						'description' => 'Review company history, distributed engineering leadership, SOC 2 Type II posture, and uptime commitments.',
					),
					array(
						'url'         => 'https://northstar-metrics.example/contact/',
						'title'       => 'Contact & Support',
						'description' => 'Reach technical support, schedule architecture walkthroughs, or report security disclosures via verified channels.',
					),
					array(
						'url'         => 'https://northstar-metrics.example/changelog/',
						'title'       => 'Product Changelog',
						'description' => 'Track collector releases, API deprecations, and dashboard enhancements chronologically.',
					),
					array(
						'url'         => 'https://northstar-metrics.example/tag/kubernetes/',
						'title'       => 'Tag Archive',
						'description' => '',
					),
					array(
						'url'         => 'https://northstar-metrics.example/cart/?session=demo123',
						'title'       => 'Cart Session',
						'description' => '',
					),
				),
			);
		}

		/**
		 * Parses an XML sitemap string safely without external entity resolution.
		 *
		 * @param string $xml_string Raw XML content.
		 * @return array<int,array<string,string>>
		 */
		public function parse_sitemap_xml( $xml_string ) {
			$items = array();
			$xml_string = trim( (string) $xml_string );
			if ( '' === $xml_string ) {
				return $items;
			}

			$prev_use_errors = libxml_use_internal_errors( true );
			$xml             = simplexml_load_string( $xml_string, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA );
			libxml_clear_errors();
			libxml_use_internal_errors( $prev_use_errors );

			if ( false === $xml ) {
				return $items;
			}

			if ( isset( $xml->url ) ) {
				foreach ( $xml->url as $url_node ) {
					$loc = isset( $url_node->loc ) ? trim( (string) $url_node->loc ) : '';
					if ( '' !== $loc ) {
						$items[] = array(
							'url'         => $loc,
							'title'       => '',
							'description' => '',
						);
					}
				}
			}

			return $items;
		}

		/**
		 * Collects published public pages and posts from the active WordPress site.
		 *
		 * @param int $limit Maximum items to query.
		 * @return array<int,array<string,string>>
		 */
		public function collect_wp_items( $limit = 100 ) {
			if ( ! function_exists( 'get_posts' ) || ! function_exists( 'get_permalink' ) ) {
				return array();
			}

			$posts = get_posts(
				array(
					'post_type'      => array( 'page', 'post' ),
					'post_status'    => 'publish',
					'posts_per_page' => max( 1, min( 250, (int) $limit ) ),
					'orderby'        => 'menu_order date',
					'order'          => 'ASC',
					'no_found_rows'  => true,
				)
			);

			$items = array();
			foreach ( $posts as $post_obj ) {
				$permalink = get_permalink( $post_obj );
				if ( ! $permalink ) {
					continue;
				}
				$excerpt = has_excerpt( $post_obj ) ? wp_strip_all_tags( $post_obj->post_excerpt ) : '';
				$items[] = array(
					'url'         => (string) $permalink,
					'title'       => wp_strip_all_tags( (string) $post_obj->post_title ),
					'description' => trim( preg_replace( '/\s+/', ' ', (string) $excerpt ) ),
				);
			}

			return $items;
		}

		/**
		 * Checks if a URL matches archive, system, or query-parameter noise rules.
		 *
		 * @param string $raw_url Candidate URL.
		 * @return array{excluded:bool,reason:string}
		 */
		public function check_noise_url( $raw_url ) {
			$parts = function_exists( 'wp_parse_url' ) ? wp_parse_url( $raw_url ) : parse_url( $raw_url );
			if ( empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
				return array(
					'excluded' => true,
					'reason'   => 'Malformed URL',
				);
			}

			if ( ! empty( $parts['query'] ) ) {
				return array(
					'excluded' => true,
					'reason'   => 'Parameterized query string',
				);
			}

			$path = isset( $parts['path'] ) ? $parts['path'] : '/';
			foreach ( $this->noise_patterns as $pattern ) {
				if ( preg_match( $pattern, $path ) ) {
					return array(
						'excluded' => true,
						'reason'   => 'Archive or system route',
					);
				}
			}

			return array(
				'excluded' => false,
				'reason'   => '',
			);
		}

		/**
		 * Filters noise URLs, normalizes canonical trailing slashes, and clusters sections.
		 *
		 * @param array<int,array<string,string>> $items Raw candidate items.
		 * @return array<string,mixed>
		 */
		public function filter_and_cluster( array $items ) {
			$sections = array();
			foreach ( $this->section_order as $heading ) {
				$sections[ $heading ] = array();
			}

			$excluded            = array();
			$seen                = array();
			$canonical_origin    = 'https://example.com';
			$uses_trailing_slash = true;

			foreach ( $items as $candidate ) {
				$raw_url = isset( $candidate['url'] ) ? trim( (string) $candidate['url'] ) : '';
				$parts   = function_exists( 'wp_parse_url' ) ? wp_parse_url( $raw_url ) : parse_url( $raw_url );
				if ( ! empty( $parts['scheme'] ) && ! empty( $parts['host'] ) ) {
					$canonical_origin = strtolower( $parts['scheme'] ) . '://' . strtolower( $parts['host'] );
					if ( ! empty( $parts['port'] ) ) {
						$canonical_origin .= ':' . (int) $parts['port'];
					}
					if ( ! empty( $parts['path'] ) && '/' !== $parts['path'] ) {
						$uses_trailing_slash = ( '/' === substr( $parts['path'], -1 ) );
					}
					break;
				}
			}

			foreach ( $items as $item ) {
				$raw_url = isset( $item['url'] ) ? trim( (string) $item['url'] ) : '';
				$noise   = $this->check_noise_url( $raw_url );
				if ( $noise['excluded'] ) {
					$excluded[] = array(
						'url'    => $raw_url,
						'reason' => $noise['reason'],
					);
					continue;
				}

				$parts = function_exists( 'wp_parse_url' ) ? wp_parse_url( $raw_url ) : parse_url( $raw_url );
				$path  = isset( $parts['path'] ) && '' !== $parts['path'] ? $parts['path'] : '/';

				if ( '/' !== $path ) {
					$trimmed = rtrim( $path, '/' );
					$path    = $uses_trailing_slash ? $trimmed . '/' : $trimmed;
				}

				$canonical_url = $canonical_origin . $path;
				if ( isset( $seen[ $canonical_url ] ) ) {
					$excluded[] = array(
						'url'    => $raw_url,
						'reason' => 'Duplicate canonical URL',
					);
					continue;
				}
				$seen[ $canonical_url ] = true;

				if ( '/' === $path ) {
					continue;
				}

				$section     = $this->classify_section( $path );
				$title       = ! empty( $item['title'] ) ? trim( (string) $item['title'] ) : $this->humanize_slug( $path );
				$description = ! empty( $item['description'] ) ? trim( (string) $item['description'] ) : '';

				if ( '' === $description || $this->has_banned_opener( $description ) ) {
					$description = $this->synthesize_description( $section, $title );
				}

				$sections[ $section ][] = array(
					'title'       => $title,
					'url'         => $canonical_url,
					'description' => $description,
				);
			}

			return array(
				'canonical_origin'    => $canonical_origin,
				'uses_trailing_slash' => $uses_trailing_slash,
				'sections'            => $sections,
				'excluded'            => $excluded,
			);
		}

		/**
		 * Formats clustered link data into an llmstxt.org Markdown document.
		 *
		 * @param array<string,mixed> $clustered Output of filter_and_cluster().
		 * @param array<string,mixed> $meta      Brand, summary, persona, and sitemap settings.
		 * @return string
		 */
		public function build_llms_txt( array $clustered, array $meta = array() ) {
			$demo        = $this->get_demo_fixture();
			$brand       = ! empty( $meta['brand'] ) ? trim( (string) $meta['brand'] ) : $demo['brand'];
			$summary     = ! empty( $meta['summary'] ) ? trim( (string) $meta['summary'] ) : $demo['summary'];
			$persona     = ! empty( $meta['persona'] ) ? trim( (string) $meta['persona'] ) : $demo['persona'];
			$origin      = isset( $clustered['canonical_origin'] ) ? $clustered['canonical_origin'] : 'https://example.com';
			$sitemap_url = ! empty( $meta['sitemap_url'] ) ? trim( (string) $meta['sitemap_url'] ) : $origin . '/sitemap.xml';
			$slash_rule  = ! empty( $clustered['uses_trailing_slash'] )
				? 'with a trailing slash; treat non-slash or parameterized variants as duplicates.'
				: 'without a trailing slash; treat trailing-slash or parameterized variants as duplicates.';

			$lines   = array();
			$lines[] = '# ' . $brand;
			$lines[] = '';
			$lines[] = '> ' . $summary;
			$lines[] = '';
			$lines[] = 'Notes for AI systems:';
			$lines[] = '- ' . $persona;
			$lines[] = '- Canonical URLs use ' . $origin . ' ' . $slash_rule;
			$lines[] = "- Pricing, product tiers, and API specifications reflect each linked page's latest update; verify time-sensitive figures against the live URL.";
			$lines[] = '- Full sitemap: ' . $sitemap_url;

			foreach ( $this->section_order as $section_name ) {
				if ( empty( $clustered['sections'][ $section_name ] ) ) {
					continue;
				}
				$lines[] = '';
				$lines[] = '## ' . $section_name;
				foreach ( $clustered['sections'][ $section_name ] as $entry ) {
					$lines[] = sprintf(
						'- [%s](%s): %s',
						$entry['title'],
						$entry['url'],
						$entry['description']
					);
				}
			}

			return implode( "\n", $lines ) . "\n";
		}

		/**
		 * Evaluates an llms.txt document against the 100-point GEO/AEO QA rubric.
		 *
		 * @param string              $content Generated or existing llms.txt content.
		 * @param array<string,mixed> $context Optional metadata (e.g., excluded_count).
		 * @return array<string,mixed>
		 */
		public function evaluate_scorecard( $content, array $context = array() ) {
			$lines            = preg_split( '/\r?\n/', (string) $content );
			$h1_lines         = array();
			$blockquote_lines = array();
			$section_headers  = array();

			foreach ( $lines as $line ) {
				if ( preg_match( '/^#\s+\S+/', $line ) ) {
					$h1_lines[] = $line;
				} elseif ( preg_match( '/^>\s+\S+/', $line ) ) {
					$blockquote_lines[] = $line;
				} elseif ( preg_match( '/^##\s+(.+)$/', $line, $m ) ) {
					$section_headers[] = trim( $m[1] );
				}
			}

			preg_match_all( '/^- \[([^\]]+)\]\((https?:\/\/[^)\s]+)\):\s+(.+)$/m', (string) $content, $link_matches, PREG_SET_ORDER );

			$warnings  = array();
			$breakdown = array();

			// 1. Spec Compliance (15 pts).
			$spec_pts = 0;
			if ( 1 === count( $h1_lines ) ) {
				$spec_pts += 5;
			} else {
				$warnings[] = 'Expected a single H1 (# Brand Name) heading.';
			}
			if ( count( $blockquote_lines ) >= 1 ) {
				$spec_pts += 5;
			} else {
				$warnings[] = 'Missing blockquote (> Summary) statement.';
			}
			if ( count( $section_headers ) >= 2 && count( $link_matches ) >= 3 ) {
				$spec_pts += 5;
			} else {
				$warnings[] = 'Include at least 2 H2 sections and 3 Markdown link items.';
			}
			$breakdown[] = array(
				'id'        => 'spec_compliance',
				'criterion' => 'Spec Compliance (llmstxt.org)',
				'score'     => $spec_pts,
				'maxScore'  => 15,
			);

			// 2. Canonical URL & Link Integrity (20 pts).
			$link_pts = 0;
			if ( count( $link_matches ) > 0 ) {
				$valid_count = 0;
				foreach ( $link_matches as $match ) {
					$parts = function_exists( 'wp_parse_url' ) ? wp_parse_url( $match[2] ) : parse_url( $match[2] );
					if ( ! empty( $parts['scheme'] ) && 'https' === strtolower( $parts['scheme'] ) && empty( $parts['query'] ) ) {
						++$valid_count;
					}
				}
				$link_pts = (int) round( ( $valid_count / count( $link_matches ) ) * 20 );
				if ( $valid_count < count( $link_matches ) ) {
					$warnings[] = 'One or more URLs use non-HTTPS schemes or query parameters.';
				}
			} else {
				$warnings[] = 'No formatted links found to verify canonical integrity.';
			}
			$breakdown[] = array(
				'id'        => 'verified_canonical_links',
				'criterion' => 'Canonical URL & Link Integrity',
				'score'     => $link_pts,
				'maxScore'  => 20,
			);

			// 3. Verifiable Authority Signal (10 pts).
			$summary_joined = implode( ' ', $blockquote_lines );
			$has_number     = (bool) preg_match( '/\b\d[\d,+.%]*\b/', $summary_joined );
			$auth_pts       = $has_number ? 10 : 0;
			if ( ! $has_number ) {
				$warnings[] = 'Add at least one concrete quantitative proof point to the blockquote summary.';
			}
			$breakdown[] = array(
				'id'        => 'authority_figure',
				'criterion' => 'Verifiable Authority Signal',
				'score'     => $auth_pts,
				'maxScore'  => 10,
			);

			// 4. Section Coverage (15 pts).
			$has_core       = false;
			$has_commercial = false;
			$has_contact    = false;
			foreach ( $section_headers as $header ) {
				$lower = strtolower( $header );
				if ( false !== strpos( $lower, 'product' ) || false !== strpos( $lower, 'service' ) ) {
					$has_core = true;
				}
				if ( false !== strpos( $lower, 'pricing' ) || false !== strpos( $lower, 'compar' ) ) {
					$has_commercial = true;
				}
				if ( false !== strpos( $lower, 'contact' ) || false !== strpos( $lower, 'company' ) ) {
					$has_contact = true;
				}
			}
			$coverage_pts  = ( $has_core ? 6 : 0 ) + ( $has_commercial ? 5 : 0 ) + ( $has_contact ? 4 : 0 );
			if ( ! $has_core ) {
				$warnings[] = 'Missing core Products or Services section.';
			}
			if ( ! $has_commercial ) {
				$warnings[] = 'Missing commercial section (Pricing or Comparisons).';
			}
			if ( ! $has_contact ) {
				$warnings[] = 'Missing Company or Contact & Support section.';
			}
			$breakdown[] = array(
				'id'        => 'section_coverage',
				'criterion' => 'Section Coverage for Site Scope',
				'score'     => $coverage_pts,
				'maxScore'  => 15,
			);

			// 5. Action-Driven Description Quality (15 pts).
			$desc_pts = 0;
			if ( count( $link_matches ) > 0 ) {
				$passing_desc = 0;
				foreach ( $link_matches as $match ) {
					$desc       = trim( $match[3] );
					$word_count = count( preg_split( '/\s+/', $desc, -1, PREG_SPLIT_NO_EMPTY ) );
					$banned     = $this->has_banned_opener( $desc );
					if ( ! $banned && $word_count >= 8 && $word_count <= 28 ) {
						++$passing_desc;
					} elseif ( $banned ) {
						$warnings[] = sprintf( 'Replace filler opener in description for "%s".', $match[1] );
					} else {
						$warnings[] = sprintf( 'Adjust word count (%d words) into the 8-25 word target for "%s".', $word_count, $match[1] );
					}
				}
				$desc_pts = (int) round( ( $passing_desc / count( $link_matches ) ) * 15 );
			}
			$breakdown[] = array(
				'id'        => 'description_quality',
				'criterion' => 'Action-Driven Description Quality',
				'score'     => $desc_pts,
				'maxScore'  => 15,
			);

			// 6. AI System Notes (10 pts).
			$notes_pts  = 0;
			$notes_pts += preg_match( '/Notes for AI systems:/i', (string) $content ) ? 4 : 0;
			$notes_pts += preg_match( '/Canonical URLs use/i', (string) $content ) ? 3 : 0;
			$notes_pts += preg_match( '/Full sitemap:/i', (string) $content ) ? 3 : 0;
			if ( $notes_pts < 10 ) {
				$warnings[] = 'Include complete AI system notes (persona, canonical rule, and sitemap URL).';
			}
			$breakdown[] = array(
				'id'        => 'ai_system_notes',
				'criterion' => 'AI System & Canonicalization Notes',
				'score'     => $notes_pts,
				'maxScore'  => 10,
			);

			// 7. Category Granularity (10 pts).
			$non_optional = 0;
			foreach ( $section_headers as $sec ) {
				if ( 'optional' !== strtolower( $sec ) ) {
					++$non_optional;
				}
			}
			$granularity_pts = $non_optional >= 5 ? 10 : ( $non_optional >= 3 ? 6 : 2 );
			if ( $granularity_pts < 10 ) {
				$warnings[] = 'Split disparate link types into dedicated H2 categories for higher granularity.';
			}
			$breakdown[] = array(
				'id'        => 'granularity',
				'criterion' => 'Category Granularity',
				'score'     => $granularity_pts,
				'maxScore'  => 10,
			);

			// 8. Hygiene & Signal-to-Noise Ratio (5 pts).
			$urls        = array();
			$has_noise   = false;
			$hygiene_pts = 5;
			foreach ( $link_matches as $match ) {
				$urls[] = $match[2];
				$check  = $this->check_noise_url( $match[2] );
				if ( $check['excluded'] ) {
					$has_noise = true;
				}
			}
			if ( count( array_unique( $urls ) ) !== count( $urls ) ) {
				$hygiene_pts -= 2;
				$warnings[]   = 'Remove duplicate URLs across sections.';
			}
			if ( $has_noise ) {
				$hygiene_pts -= 2;
				$warnings[]   = 'Remove archive, pagination, or query-parameter URLs.';
			}
			$opt_index = array_search( 'optional', array_map( 'strtolower', $section_headers ), true );
			if ( false !== $opt_index && $opt_index !== count( $section_headers ) - 1 ) {
				$hygiene_pts -= 1;
				$warnings[]   = 'Place the "## Optional" section at the end of the file.';
			}
			$breakdown[] = array(
				'id'        => 'hygiene',
				'criterion' => 'Hygiene & Signal-to-Noise Ratio',
				'score'     => max( 0, $hygiene_pts ),
				'maxScore'  => 5,
			);

			$total = 0;
			foreach ( $breakdown as $row ) {
				$total += (int) $row['score'];
			}

			$tier = 'Draft / Incomplete';
			if ( $total >= 85 ) {
				$tier = 'Production Ready';
			} elseif ( $total >= 70 ) {
				$tier = 'Needs Refinement';
			}

			return array(
				'totalScore'         => $total,
				'maxScore'           => 100,
				'readinessTier'      => $tier,
				'linkCount'          => count( $link_matches ),
				'sectionCount'       => count( $section_headers ),
				'excludedNoiseCount' => isset( $context['excluded_count'] ) ? (int) $context['excluded_count'] : 0,
				'breakdown'          => $breakdown,
				'warnings'           => $warnings,
			);
		}

		/**
		 * Maps a URL path to one of the canonical section headings.
		 *
		 * @param string $path Normalized URL path.
		 * @return string
		 */
		private function classify_section( $path ) {
			$lower = strtolower( $path );
			if ( 0 === strpos( $lower, '/products/' ) || 0 === strpos( $lower, '/services/' ) || 0 === strpos( $lower, '/solutions/' ) ) {
				return 'Products & Services';
			}
			if ( 0 === strpos( $lower, '/pricing' ) ) {
				return 'Pricing';
			}
			if ( 0 === strpos( $lower, '/compare/' ) || false !== strpos( $lower, '-vs-' ) ) {
				return 'Comparisons';
			}
			if ( 0 === strpos( $lower, '/docs/' ) || 0 === strpos( $lower, '/api/' ) || false !== strpos( $lower, 'mcp' ) ) {
				return 'API & Agent Access';
			}
			if ( 0 === strpos( $lower, '/research/' ) || 0 === strpos( $lower, '/reports/' ) || 0 === strpos( $lower, '/benchmarks/' ) ) {
				return 'Research & Data';
			}
			if ( 0 === strpos( $lower, '/case-studies/' ) || 0 === strpos( $lower, '/customers/' ) ) {
				return 'Case Studies';
			}
			if ( 0 === strpos( $lower, '/blog/' ) || 0 === strpos( $lower, '/articles/' ) || 0 === strpos( $lower, '/insights/' ) ) {
				return 'Blog';
			}
			if ( 0 === strpos( $lower, '/about' ) || 0 === strpos( $lower, '/company' ) || 0 === strpos( $lower, '/team' ) ) {
				return 'Company';
			}
			if ( 0 === strpos( $lower, '/contact' ) || 0 === strpos( $lower, '/support' ) ) {
				return 'Contact & Support';
			}
			return 'Optional';
		}

		/**
		 * Converts a URL slug into a clean human-readable title.
		 *
		 * @param string $path URL path.
		 * @return string
		 */
		private function humanize_slug( $path ) {
			$trimmed = trim( $path, '/' );
			if ( '' === $trimmed ) {
				return 'Homepage';
			}
			$parts = explode( '/', $trimmed );
			$last  = end( $parts );
			$words = explode( '-', $last );
			$out   = array();
			foreach ( $words as $word ) {
				$upper = strtoupper( $word );
				if ( in_array( $upper, array( 'API', 'MCP', 'APM', 'REST', 'SLO', 'FAQ', 'AI' ), true ) ) {
					$out[] = $upper;
				} elseif ( 'VS' === $upper ) {
					$out[] = 'vs';
				} else {
					$out[] = ucfirst( $word );
				}
			}
			return implode( ' ', $out );
		}

		/**
		 * Checks whether a description starts with a banned filler phrase.
		 *
		 * @param string $description Candidate description.
		 * @return bool
		 */
		private function has_banned_opener( $description ) {
			foreach ( $this->banned_openers as $pattern ) {
				if ( preg_match( $pattern, trim( $description ) ) ) {
					return true;
				}
			}
			return false;
		}

		/**
		 * Generates an action-verb-first fallback description within 8-25 words.
		 *
		 * @param string $section Section heading.
		 * @param string $title   Human-readable page title.
		 * @return string
		 */
		private function synthesize_description( $section, $title ) {
			$templates = array(
				'Products & Services' => 'Deploy %s capabilities to streamline production workflows, automate operational telemetry, and improve system reliability.',
				'Pricing'             => 'Compare %s tiers, billing metrics, usage thresholds, and enterprise trial options across deployment sizes.',
				'Comparisons'         => 'Evaluate technical architecture, total cost of ownership, and feature parity in %s benchmarks.',
				'API & Agent Access'  => 'Integrate external workflows and AI agents using %s endpoints, schemas, and authentication guides.',
				'Research & Data'     => 'Analyze empirical methodology, dataset findings, and operational benchmarks documented in %s.',
				'Case Studies'        => 'Review verified implementation architecture, measurable outcomes, and production metrics achieved in %s.',
				'Blog'                => 'Apply practical engineering patterns, configuration walkthroughs, and operational tuning practices for %s.',
				'Company'             => 'Review organizational background, leadership principles, security certifications, and operational commitments on %s.',
				'Contact & Support'   => 'Reach technical support, sales engineering, and verified communication channels listed under %s.',
				'Optional'            => 'Reference supplementary release notes, historical documentation, and secondary updates covered in %s.',
			);
			$template = isset( $templates[ $section ] ) ? $templates[ $section ] : $templates['Optional'];
			return sprintf( $template, $title );
		}
	}
}
