<?php
/**
 * Canonical Website Content Store, Caching, Scheduling, and Customizer Migration.
 *
 * @package Advit_EMS
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Provides cached canonical access and updates for website content.
 */
class Advit_Website_Store {

	/**
	 * Primary option storing all website content.
	 */
	public const OPTION_KEY = 'advit_site_settings';

	/**
	 * Single autoloaded cache option so frontend renders in 1 option read.
	 */
	public const CACHE_OPTION = 'advit_site_settings_cache';

	/**
	 * Schema version option.
	 */
	public const SCHEMA_OPTION = 'advit_site_schema_version';

	/**
	 * Migration flag option.
	 */
	public const MIGRATED_OPTION = 'advit_site_customizer_migrated';

	/**
	 * Hook into WP init for first-run migration.
	 *
	 * @return void
	 */
	public static function init(): void {
		add_action( 'init', array( __CLASS__, 'maybe_migrate_legacy_customizer' ), 15 );
		add_action( 'save_post', array( __CLASS__, 'handle_public_post_save' ), 20, 3 );
		add_filter( 'gettext', array( __CLASS__, 'filter_template_text' ), 20, 3 );
		add_filter( 'gettext_with_context', array( __CLASS__, 'filter_template_text_with_context' ), 20, 4 );
		add_filter( 'ngettext', array( __CLASS__, 'filter_template_plural_text' ), 20, 5 );
		add_filter( 'ngettext_with_context', array( __CLASS__, 'filter_template_plural_text_with_context' ), 20, 6 );
	}

	/**
	 * Purge public caches when published website content changes.
	 *
	 * @param int      $post_id Post ID.
	 * @param WP_Post  $post    Post object.
	 * @param bool     $update  Whether this is an existing post update.
	 * @return void
	 */
	public static function handle_public_post_save( int $post_id, $post, bool $update ): void {
		if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) || 'publish' !== ( $post->post_status ?? '' ) ) {
			return;
		}

		$public_post_types = get_post_types( array( 'public' => true ), 'names' );
		if ( in_array( (string) ( $post->post_type ?? '' ), $public_post_types, true ) ) {
			self::purge_public_caches();
		}
	}

	/**
	 * Apply exact text overrides to translated frontend strings.
	 *
	 * @param string $translation Translated text.
	 * @param string $text        Original source text.
	 * @param string $domain      Text domain.
	 * @return string
	 */
	public static function filter_template_text( string $translation, string $text, string $domain = '' ): string {
		if (
			( function_exists( 'is_admin' ) && is_admin() )
			|| ! in_array( $domain, array( 'advit-ems', 'advit-theme' ), true )
		) {
			return $translation;
		}

		static $overrides = null;
		if ( null === $overrides ) {
			$overrides = array();
			$settings  = self::get_all();
			$items     = $settings['template_text']['items'] ?? array();
			if ( is_array( $items ) ) {
				foreach ( $items as $item ) {
					if ( is_array( $item ) && isset( $item['source'], $item['replacement'] ) ) {
						$overrides[ (string) $item['source'] ] = (string) $item['replacement'];
					}
				}
			}
		}

		return $overrides[ $text ] ?? $overrides[ $translation ] ?? $translation;
	}

	/**
	 * Apply exact text overrides to translated frontend strings with context.
	 *
	 * @param string $translation Translated text.
	 * @param string $text        Original source text.
	 * @param string $context     Translation context.
	 * @param string $domain      Text domain.
	 * @return string
	 */
	public static function filter_template_text_with_context( string $translation, string $text, string $context, string $domain = '' ): string {
		return self::filter_template_text( $translation, $text, $domain );
	}

	/**
	 * Apply exact text overrides to translated plural strings.
	 *
	 * @param string $translation Translated text.
	 * @param string $single      Singular source text.
	 * @param string $plural      Plural source text.
	 * @param int    $number      Number used to choose the translated form.
	 * @param string $domain      Text domain.
	 * @return string
	 */
	public static function filter_template_plural_text( string $translation, string $single, string $plural, int $number, string $domain = '' ): string {
		return self::filter_template_text( $translation, 1 === $number ? $single : $plural, $domain );
	}

	/**
	 * Apply exact text overrides to translated plural strings with context.
	 *
	 * @param string $translation Translated text.
	 * @param string $single      Singular source text.
	 * @param string $plural      Plural source text.
	 * @param int    $number      Number used to choose the translated form.
	 * @param string $context     Translation context.
	 * @param string $domain      Text domain.
	 * @return string
	 */
	public static function filter_template_plural_text_with_context( string $translation, string $single, string $plural, int $number, string $context, string $domain = '' ): string {
		return self::filter_template_plural_text( $translation, $single, $plural, $number, $domain );
	}

	/**
	 * Retrieve full website settings from autoloaded cache or rebuild cleanly.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_all(): array {
		$cached = get_option( self::CACHE_OPTION, false );
		if ( is_array( $cached ) && (int) ( $cached['schema_version'] ?? 0 ) === Advit_Website_Schema::SCHEMA_VERSION ) {
			return $cached;
		}

		$defaults = Advit_Website_Schema::get_defaults();
		$stored   = get_option( self::OPTION_KEY, array() );
		$stored_schema_version = is_array( $stored ) ? (int) ( $stored['schema_version'] ?? get_option( self::SCHEMA_OPTION, 0 ) ) : 0;
		if ( is_array( $stored ) && ! empty( $stored ) && $stored_schema_version < Advit_Website_Schema::SCHEMA_VERSION ) {
			$stored['pages'] = isset( $stored['pages'] ) && is_array( $stored['pages'] ) ? $stored['pages'] : array();
			$stored['pages']['about'] = isset( $stored['pages']['about'] ) && is_array( $stored['pages']['about'] ) ? $stored['pages']['about'] : array();
			$about_blocks = $stored['pages']['about']['blocks'] ?? array();
			if ( empty( $about_blocks ) ) {
				$stored['pages']['about']['blocks'] = $defaults['pages']['about']['blocks'];
			}
			$stored['pages']['education_consulting'] = isset( $stored['pages']['education_consulting'] ) && is_array( $stored['pages']['education_consulting'] ) ? $stored['pages']['education_consulting'] : array();
			if ( empty( $stored['pages']['education_consulting']['blocks'] ) ) {
				$stored['pages']['education_consulting']['blocks'] = $defaults['pages']['education_consulting']['blocks'];
			}

			$stored['home_sections'] = isset( $stored['home_sections'] ) && is_array( $stored['home_sections'] ) ? $stored['home_sections'] : array();
			if ( $stored_schema_version < 32 ) {
				$stored['home_sections']['custom_cards'] = isset( $stored['home_sections']['custom_cards'] ) && is_array( $stored['home_sections']['custom_cards'] )
					? $stored['home_sections']['custom_cards']
					: array();
				if ( ! isset( $stored['home_sections']['custom_cards']['image_fit'] ) || 'contain' === $stored['home_sections']['custom_cards']['image_fit'] ) {
					$stored['home_sections']['custom_cards']['image_fit'] = 'full';
				}
			}
			if ( $stored_schema_version < 25 ) {
				$column_defaults = array(
					'teachers' => array( 4, 3 ),
					'wall_of_fame' => array( 4, 3 ),
					'blog_posts' => array( 3, 2 ),
				);
				foreach ( $column_defaults as $section_key => $column_change ) {
					$stored['home_sections'][ $section_key ] = isset( $stored['home_sections'][ $section_key ] ) && is_array( $stored['home_sections'][ $section_key ] ) ? $stored['home_sections'][ $section_key ] : array();
					if ( $column_change[0] === (int) ( $stored['home_sections'][ $section_key ]['columns'] ?? 0 ) ) {
						$stored['home_sections'][ $section_key ]['columns'] = $column_change[1];
					}
				}
			}
			if ( $stored_schema_version < 16 ) {
				foreach ( $stored['home_sections'] as $section_key => $section ) {
					if ( ! is_array( $section ) ) {
						continue;
					}
					foreach ( array( 'heading_design', 'pte_heading_design' ) as $design_key ) {
						if ( ! isset( $section[ $design_key ] ) || ! is_array( $section[ $design_key ] ) ) {
							continue;
						}
						$icon = (string) ( $section[ $design_key ]['icon'] ?? 'graduation-cap' );
						if ( 'graduation-cap' === $icon ) {
							$stored['home_sections'][ $section_key ][ $design_key ]['icon'] = 'auto';
						}
						$stored['home_sections'][ $section_key ][ $design_key ]['text_effect'] = '3d';
					}
				}
			}
			if ( $stored_schema_version < 19 && isset( $stored['home_sections']['booking_requests'] ) && is_array( $stored['home_sections']['booking_requests'] ) ) {
				$booking_section = &$stored['home_sections']['booking_requests'];
				if ( 'PTE Exam-Date & Class Requests' === ( $booking_section['title'] ?? '' ) ) {
					$booking_section['title'] = 'IELTS, PTE & Duolingo Test Dates';
				}
				if ( 'Send a request for PTE exam-date assistance or ask about joining a class. A request is not a confirmed booking; our team will contact you to confirm details.' === ( $booking_section['body'] ?? '' ) ) {
					$booking_section['body'] = 'Request official exam-date assistance or book an available practice mock test. Official test dates are subject to provider confirmation.';
				}
				unset( $booking_section );
			}
			if ( $stored_schema_version < 19 && isset( $stored['pages']['mock_tests'] ) && is_array( $stored['pages']['mock_tests'] ) ) {
				$mock_tests_page = &$stored['pages']['mock_tests'];
				if ( 'PTE & IELTS Mock Tests' === ( $mock_tests_page['title'] ?? '' ) ) {
					$mock_tests_page['title'] = 'PTE, IELTS & Duolingo Mock Tests';
				}
				if ( 'PTE & IELTS Mock Tests | ADVIT Global Education' === ( $mock_tests_page['seo_title'] ?? '' ) ) {
					$mock_tests_page['seo_title'] = 'PTE, IELTS & Duolingo Mock Tests | ADVIT Global Education';
				}
				unset( $mock_tests_page );
			}
			if ( $stored_schema_version < 20 && isset( $stored['home_sections']['booking_requests'] ) && is_array( $stored['home_sections']['booking_requests'] ) ) {
				$booking_section = &$stored['home_sections']['booking_requests'];
				if ( in_array( $booking_section['title'] ?? '', array( 'PTE Exam-Date & Class Requests', 'IELTS, PTE & Duolingo Test Dates' ), true ) ) {
					$booking_section['title'] = 'English Test Dates & Class Requests';
				}
				if ( in_array( $booking_section['body'] ?? '', array(
					'Send a request for PTE exam-date assistance or ask about joining a class. A request is not a confirmed booking; our team will contact you to confirm details.',
					'Request official exam-date assistance or book an available practice mock test. Official test dates are subject to provider confirmation.',
				), true ) ) {
					$booking_section['body'] = 'Request help with PTE, IELTS, or Duolingo test dates, or ask about joining a class. Official test dates require provider confirmation.';
				}
				unset( $booking_section );
			}
			if ( $stored_schema_version < 24 && isset( $stored['pages'] ) && is_array( $stored['pages'] ) ) {
				$countdown_color_defaults = array(
					'class_start_tile_background_color' => array( '#172844', '#fff0f0' ),
					'class_start_tile_text_color' => array( '#ffffff', '#c62828' ),
					'class_start_tile_label_color' => array( '#ffdf79', '#8e1b1b' ),
				);
				foreach ( array( 'pte', 'ielts' ) as $course_key ) {
					if ( ! isset( $stored['pages'][ $course_key ] ) || ! is_array( $stored['pages'][ $course_key ] ) ) {
						continue;
					}
					foreach ( $countdown_color_defaults as $color_key => $colors ) {
						if ( ( $stored['pages'][ $course_key ][ $color_key ] ?? null ) === $colors[0] ) {
							$stored['pages'][ $course_key ][ $color_key ] = $colors[1];
						}
					}
				}
			}

			$stored['schema_version'] = Advit_Website_Schema::SCHEMA_VERSION;
			update_option( self::OPTION_KEY, $stored, false );
			update_option( self::SCHEMA_OPTION, Advit_Website_Schema::SCHEMA_VERSION, false );
		}

		if ( ! is_array( $stored ) || empty( $stored ) ) {
			$merged = self::merge_legacy_customizer_into( $defaults );
		} else {
			$merged = self::deep_merge_defaults( $defaults, $stored );
		}

		$merged['schema_version'] = Advit_Website_Schema::SCHEMA_VERSION;
		update_option( self::CACHE_OPTION, $merged, true );

		return $merged;
	}

	/**
	 * Clear cached settings option and transient.
	 *
	 * @return void
	 */
	public static function clear_cache(): void {
		delete_option( self::CACHE_OPTION );
		delete_transient( self::CACHE_OPTION );
		self::purge_public_caches();
	}

	/**
	 * Clear WordPress object/page caches and known CDN/page-cache integrations.
	 *
	 * @return void
	 */
	public static function purge_public_caches(): void {
		if ( function_exists( 'clean_post_cache' ) ) {
			clean_post_cache( (int) get_option( 'page_on_front', 0 ) );
		}

		if ( function_exists( 'wp_cache_flush' ) ) {
			wp_cache_flush();
		}

		if ( function_exists( 'wp_cache_clear_cache' ) ) {
			wp_cache_clear_cache();
		}

		if ( class_exists( 'LiteSpeed_Cache_API' ) && method_exists( 'LiteSpeed_Cache_API', 'purge_all' ) ) {
			LiteSpeed_Cache_API::purge_all();
		}

		if ( function_exists( 'rocket_clean_domain' ) ) {
			rocket_clean_domain();
		}

		if ( function_exists( 'wp_cache_clean_cache' ) && isset( $GLOBALS['file_prefix'] ) ) {
			wp_cache_clean_cache( $GLOBALS['file_prefix'], true );
		}

		if ( function_exists( 'w3tc_flush_all' ) ) {
			w3tc_flush_all();
		}

		if ( function_exists( 'do_action' ) ) {
			do_action( 'advit_purge_public_caches' );
		}
	}

	/**
	 * Save a single section of website settings with audit diff.
	 *
	 * @param string               $section Section key (announcements, hero, home_sections, pages, contact, brand, menus_footer).
	 * @param array<string, mixed> $new_val Sanitized section value.
	 * @return bool
	 */
	public static function save_section( string $section, array $new_val ): bool {
		$current = get_option( self::OPTION_KEY, array() );
		if ( ! is_array( $current ) || empty( $current ) ) {
			$current = self::get_all();
		}

		$old_val             = $current[ $section ] ?? array();
		$current[ $section ] = $new_val;
		$current['schema_version'] = Advit_Website_Schema::SCHEMA_VERSION;

		update_option( self::OPTION_KEY, $current, false );
		update_option( self::SCHEMA_OPTION, Advit_Website_Schema::SCHEMA_VERSION, false );
		self::clear_cache();

		$diff = self::compute_diff( $section, $old_val, $new_val );
		advit_audit( 'website_section_saved', 'website', 0, $diff );

		return true;
	}

	/**
	 * Replace entire website settings (used by validated JSON import).
	 *
	 * @param array<string, mixed> $settings Validated settings payload.
	 * @return bool
	 */
	public static function replace_all( array $settings ): bool {
		$old = self::get_all();
		$settings['schema_version'] = Advit_Website_Schema::SCHEMA_VERSION;

		update_option( self::OPTION_KEY, $settings, false );
		update_option( self::SCHEMA_OPTION, Advit_Website_Schema::SCHEMA_VERSION, false );
		self::clear_cache();

		$changed_sections = array();
		foreach ( array_keys( Advit_Website_Schema::get_defaults() ) as $key ) {
			if ( 'schema_version' === $key ) {
				continue;
			}
			if ( ( $old[ $key ] ?? null ) !== ( $settings[ $key ] ?? null ) ) {
				$changed_sections[] = $key;
			}
		}

		advit_audit(
			'website_settings_imported',
			'website',
			0,
			array(
				'sections_changed' => implode( ',', $changed_sections ),
			)
		);

		return true;
	}

	/**
	 * Reset a single section back to defaults.
	 *
	 * @param string $section Section key.
	 * @return bool
	 */
	public static function reset_section( string $section ): bool {
		$defaults = Advit_Website_Schema::get_defaults();
		if ( ! array_key_exists( $section, $defaults ) || 'schema_version' === $section ) {
			return false;
		}

		$current             = self::get_all();
		$current[ $section ] = $defaults[ $section ];
		update_option( self::OPTION_KEY, $current, false );
		self::clear_cache();

		advit_audit( 'website_section_reset', 'website', 0, array( 'section' => $section ) );
		return true;
	}

	/**
	 * One-time idempotent migration of legacy Customizer theme_mods into canonical store.
	 *
	 * @return void
	 */
	public static function maybe_migrate_legacy_customizer(): void {
		if ( '1' === get_option( self::MIGRATED_OPTION, '0' ) ) {
			return;
		}

		$existing = get_option( self::OPTION_KEY, array() );
		$base     = is_array( $existing ) && ! empty( $existing )
			? self::deep_merge_defaults( Advit_Website_Schema::get_defaults(), $existing )
			: Advit_Website_Schema::get_defaults();

		$migrated = self::merge_legacy_customizer_into( $base );
		$migrated['schema_version'] = Advit_Website_Schema::SCHEMA_VERSION;

		update_option( self::OPTION_KEY, $migrated, false );
		update_option( self::SCHEMA_OPTION, Advit_Website_Schema::SCHEMA_VERSION, false );
		update_option( self::MIGRATED_OPTION, '1', false );
		self::clear_cache();
	}

	/**
	 * Merge any legacy Customizer values (`advit_*` theme_mods) into a settings array.
	 *
	 * @param array<string, mixed> $settings Target settings array.
	 * @return array<string, mixed>
	 */
	public static function merge_legacy_customizer_into( array $settings ): array {
		if ( ! function_exists( 'get_theme_mod' ) ) {
			return $settings;
		}

		$contact_map = array(
			'advit_phone'     => array( 'contact', 'phone', 'phone' ),
			'advit_email'     => array( 'contact', 'email', 'email' ),
			'advit_address'   => array( 'contact', 'address', 'text' ),
			'advit_whatsapp'  => array( 'contact', 'whatsapp', 'phone' ),
			'advit_facebook'  => array( 'contact', 'facebook', 'url' ),
			'advit_instagram' => array( 'contact', 'instagram', 'url' ),
			'advit_youtube'   => array( 'contact', 'youtube', 'url' ),
			'advit_maps_url'  => array( 'contact', 'maps_url', 'url' ),
		);

		foreach ( $contact_map as $mod_key => $target ) {
			$val = get_theme_mod( $mod_key, null );
			if ( null !== $val && '' !== $val ) {
				$settings[ $target[0] ][ $target[1] ] = Advit_Website_Schema::sanitize_field( $val, $target[2] );
			}
		}

		$navy = get_theme_mod( 'advit_navy_color', null );
		if ( is_string( $navy ) && '' !== $navy ) {
			$settings['brand']['navy_color'] = Advit_Website_Schema::sanitize_field( $navy, 'hex_color', array( 'default' => '#0a1f44' ) );
		}

		$accent = get_theme_mod( 'advit_accent_color', null );
		if ( is_string( $accent ) && '' !== $accent ) {
			$settings['brand']['accent_color'] = Advit_Website_Schema::sanitize_field( $accent, 'hex_color', array( 'default' => '#956b00' ) );
		}

		$toggle_map = array(
			'advit_show_course_cards'     => 'course_cards',
			'advit_show_classroom_online' => 'classroom_online',
			'advit_show_testimonials'     => 'testimonials',
			'advit_show_faq'              => 'faq',
			'advit_show_final_cta'        => 'final_cta',
		);

		foreach ( $toggle_map as $mod_key => $section_key ) {
			$val = get_theme_mod( $mod_key, null );
			if ( null !== $val && isset( $settings['home_sections'][ $section_key ] ) ) {
				$settings['home_sections'][ $section_key ]['enabled'] = (bool) $val;
			}
		}

		$enable_3d = get_theme_mod( 'advit_enable_3d_hero', null );
		if ( null !== $enable_3d ) {
			$settings['hero']['enable_3d'] = (bool) $enable_3d;
		}

		return $settings;
	}

	/**
	 * Filter announcements active at a given Asia/Kathmandu timestamp.
	 *
	 * @param DateTimeInterface|null $now Optional reference time (defaults to current time in Asia/Kathmandu).
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_active_announcements( ?DateTimeInterface $now = null ): array {
		$all   = self::get_all();
		$items = isset( $all['announcements'] ) && is_array( $all['announcements'] ) ? $all['announcements'] : array();
		$tz    = new DateTimeZone( 'Asia/Kathmandu' );

		if ( null === $now ) {
			$now = new DateTimeImmutable( 'now', $tz );
		}

		$now_ts = $now->getTimestamp();
		$active = array();

		foreach ( $items as $item ) {
			if ( empty( $item['enabled'] ) || empty( $item['message'] ) ) {
				continue;
			}

			$start_str = (string) ( $item['start_at'] ?? '' );
			$end_str   = (string) ( $item['end_at'] ?? '' );

			if ( '' !== $start_str ) {
				$start_dt = DateTimeImmutable::createFromFormat( 'Y-m-d\TH:i', $start_str, $tz );
				if ( $start_dt instanceof DateTimeImmutable && $now_ts < $start_dt->getTimestamp() ) {
					continue;
				}
			}

			if ( '' !== $end_str ) {
				$end_dt = DateTimeImmutable::createFromFormat( 'Y-m-d\TH:i', $end_str, $tz );
				if ( $end_dt instanceof DateTimeImmutable && $now_ts > $end_dt->getTimestamp() ) {
					continue;
				}
			}

			$item['version_hash'] = substr( md5( $item['id'] . '|' . $item['message'] . '|' . ( $item['link_url'] ?? '' ) ), 0, 10 );
			$active[]             = $item;
		}

		usort(
			$active,
			static function ( array $a, array $b ): int {
				return (int) ( $a['order'] ?? 1 ) <=> (int) ( $b['order'] ?? 1 );
			}
		);

		return $active;
	}

	/**
	 * Compute concise field-level diff without storing long text bodies.
	 *
	 * @param string $section Section name.
	 * @param mixed  $old_val Previous value.
	 * @param mixed  $new_val Updated value.
	 * @return array<string, mixed>
	 */
	public static function compute_diff( string $section, mixed $old_val, mixed $new_val ): array {
		$changes = array( 'section' => $section );
		if ( ! is_array( $old_val ) || ! is_array( $new_val ) ) {
			$changes['changed'] = $old_val !== $new_val;
			return $changes;
		}

		$changed_fields = array();
		$all_keys       = array_unique( array_merge( array_keys( $old_val ), array_keys( $new_val ) ) );

		foreach ( $all_keys as $k ) {
			$ov = $old_val[ $k ] ?? null;
			$nv = $new_val[ $k ] ?? null;
			if ( $ov === $nv ) {
				continue;
			}
			if ( is_array( $ov ) || is_array( $nv ) ) {
				$changed_fields[ (string) $k ] = array(
					'old_count' => is_array( $ov ) ? count( $ov ) : 0,
					'new_count' => is_array( $nv ) ? count( $nv ) : 0,
				);
			} else {
				$changed_fields[ (string) $k ] = array(
					'old' => is_string( $ov ) && strlen( $ov ) > 80 ? '[len:' . strlen( $ov ) . ']' : $ov,
					'new' => is_string( $nv ) && strlen( $nv ) > 80 ? '[len:' . strlen( $nv ) . ']' : $nv,
				);
			}
		}

		$changes['fields'] = $changed_fields;
		return $changes;
	}

	/**
	 * Deep merge stored associative values over schema defaults without overwriting sequential lists.
	 *
	 * @param array<string, mixed> $defaults Schema defaults.
	 * @param array<string, mixed> $stored   Stored array.
	 * @return array<string, mixed>
	 */
	private static function deep_merge_defaults( array $defaults, array $stored ): array {
		$result = $defaults;
		foreach ( $stored as $key => $val ) {
			if ( ! array_key_exists( $key, $defaults ) ) {
				continue;
			}
			if ( is_array( $defaults[ $key ] ) && is_array( $val ) && ! array_is_list( $defaults[ $key ] ) && ( empty( $val ) || ! array_is_list( $val ) ) ) {
				$result[ $key ] = self::deep_merge_defaults( $defaults[ $key ], $val );
			} else {
				$result[ $key ] = $val;
			}
		}
		return $result;
	}
}

/**
 * Canonical public getter functions consumed by advit-theme.
 */
function advit_get_site_settings(): array {
	return Advit_Website_Store::get_all();
}

function advit_get_active_announcements(): array {
	return Advit_Website_Store::get_active_announcements();
}

function advit_get_hero_settings(): array {
	$all = Advit_Website_Store::get_all();
	return (array) ( $all['hero'] ?? array() );
}

function advit_get_home_sections(): array {
	$all      = Advit_Website_Store::get_all();
	$sections = (array) ( $all['home_sections'] ?? array() );
	uasort(
		$sections,
		static function ( array $a, array $b ): int {
			return (int) ( $a['order'] ?? 99 ) <=> (int) ( $b['order'] ?? 99 );
		}
	);
	return $sections;
}

function advit_get_page_content( string $page_key ): array {
	$all   = Advit_Website_Store::get_all();
	$pages = (array) ( $all['pages'] ?? array() );
	return (array) ( $pages[ $page_key ] ?? array() );
}

function advit_get_contact_settings(): array {
	$all = Advit_Website_Store::get_all();
	return (array) ( $all['contact'] ?? array() );
}

function advit_get_brand_settings(): array {
	$all = Advit_Website_Store::get_all();
	return (array) ( $all['brand'] ?? array() );
}

function advit_get_menus_footer_settings(): array {
	$all = Advit_Website_Store::get_all();
	return (array) ( $all['menus_footer'] ?? array() );
}
