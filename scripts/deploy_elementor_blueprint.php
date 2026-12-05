<?php
/**
 * WP Elementor Architect — Universal Dependency-Ordered Elementor Pro Blueprint Deployer.
 *
 * Usage via WP-CLI (Mode A — Full Server Automation):
 *   wp --path=/var/www/site eval-file deploy_elementor_blueprint.php /path/to/manifest.json /path/to/raw-data
 *
 * Deploys templates in strict dependency order so dynamic placeholder IDs always resolve cleanly:
 *   1. base_loops       (loop-item templates without popup links)
 *   2. popups           (popups resolving base_loops IDs, with real Elementor Popup style keys)
 *   3. dependent_loops  (loop-item templates referencing __POPUP_*__ placeholders)
 *   4. theme_builder    (header, footer, single-post, product, archive, product-archive, search-results, error-404)
 *   5. pages            (WordPress pages with elementor_header_footer template & optional WP/Woo wiring)
 *   6. Regenerates Elementor Pro Theme Builder & Popup conditions cache + clears Elementor CSS cache.
 */

if ( ! defined( 'ABSPATH' ) || ! defined( 'WP_CLI' ) ) {
	exit( "Run this blueprint deployer via WP-CLI eval-file.\n" );
}

$clean_args    = ( isset( $args[0] ) && '--' === $args[0] ) ? array_slice( $args, 1 ) : $args;
$manifest_path = $clean_args[0] ?? '';
$raw_dir       = rtrim( (string) ( $clean_args[1] ?? '' ), "/\\" );

if ( '' === $manifest_path || ! file_exists( $manifest_path ) ) {
	WP_CLI::error( 'Missing or unreadable manifest.json path (arg 1).' );
}
if ( '' === $raw_dir || ! is_dir( $raw_dir ) ) {
	WP_CLI::error( 'Missing or unreadable raw-data directory path (arg 2).' );
}

$manifest = json_decode( (string) file_get_contents( $manifest_path ), true );
if ( ! is_array( $manifest ) ) {
	WP_CLI::error( 'Failed to decode manifest.json.' );
}

$el_version = defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : '3.25.0';
$id_map     = array();

$load_raw = static function ( string $file_stem, array $replacements = array() ) use ( $raw_dir ): string {
	$path = $raw_dir . '/' . $file_stem . '.json';
	if ( ! file_exists( $path ) ) {
		WP_CLI::error( "Template raw JSON missing: {$path}" );
	}
	$raw = (string) file_get_contents( $path );
	if ( ! empty( $replacements ) ) {
		$raw = strtr( $raw, $replacements );
	}
	return $raw;
};

$upsert_library = static function ( array $spec, string $raw_json ) use ( $el_version ): int {
	$slug       = sanitize_title( (string) $spec['slug'] );
	$title      = (string) ( $spec['title'] ?? $slug );
	$tpl_type   = (string) ( $spec['type'] ?? 'section' );
	$existing   = get_page_by_path( $slug, OBJECT, 'elementor_library' );
	$postarr    = array(
		'post_type'    => 'elementor_library',
		'post_status'  => 'publish',
		'post_name'    => $slug,
		'post_title'   => $title,
		'post_content' => '',
	);

	if ( $existing instanceof WP_Post ) {
		$postarr['ID'] = $existing->ID;
		$pid           = (int) wp_update_post( $postarr );
	} else {
		$pid = (int) wp_insert_post( $postarr );
	}

	if ( $pid <= 0 ) {
		WP_CLI::error( "Failed to upsert elementor_library template '{$slug}'." );
	}

	wp_set_object_terms( $pid, $tpl_type, 'elementor_library_type' );
	update_post_meta( $pid, '_elementor_edit_mode', 'builder' );
	update_post_meta( $pid, '_elementor_template_type', $tpl_type );
	update_post_meta( $pid, '_elementor_version', $el_version );
	update_post_meta( $pid, '_elementor_data', wp_slash( $raw_json ) );

	if ( ! empty( $spec['source'] ) ) {
		update_post_meta( $pid, '_elementor_source', (string) $spec['source'] );
	}
	if ( isset( $spec['conditions'] ) && is_array( $spec['conditions'] ) ) {
		update_post_meta( $pid, '_elementor_conditions', $spec['conditions'] );
	}
	if ( isset( $spec['page_settings'] ) && is_array( $spec['page_settings'] ) ) {
		update_post_meta( $pid, '_elementor_page_settings', $spec['page_settings'] );
	}

	delete_post_meta( $pid, '_elementor_css' );
	delete_post_meta( $pid, '_elementor_element_cache' );
	delete_post_meta( $pid, '_elementor_page_assets' );

	WP_CLI::log( "Deployed library template '{$slug}' [{$tpl_type}] (ID: {$pid})" );
	return $pid;
};

// Stage 1-4: Strict Dependency Order for Library Templates
foreach ( array( 'base_loops', 'popups', 'dependent_loops', 'theme_builder' ) as $stage ) {
	if ( empty( $manifest[ $stage ] ) || ! is_array( $manifest[ $stage ] ) ) {
		continue;
	}
	foreach ( $manifest[ $stage ] as $item ) {
		$raw_json = $load_raw( (string) $item['file'], $id_map );
		$pid      = $upsert_library( $item, $raw_json );
		if ( ! empty( $item['placeholder'] ) ) {
			$id_map[ (string) $item['placeholder'] ] = (string) $pid;
		}
	}
}

// Stage 5: Standard WordPress Pages
$page_ids = array();
if ( ! empty( $manifest['pages'] ) && is_array( $manifest['pages'] ) ) {
	foreach ( $manifest['pages'] as $pg ) {
		$slug     = sanitize_title( (string) $pg['slug'] );
		$title    = (string) ( $pg['title'] ?? $slug );
		$existing = get_page_by_path( $slug, OBJECT, 'page' );
		$postarr  = array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_name'    => $slug,
			'post_title'   => $title,
			'post_content' => '',
		);

		if ( $existing instanceof WP_Post ) {
			$postarr['ID'] = $existing->ID;
			$pid           = (int) wp_update_post( $postarr );
		} else {
			$pid = (int) wp_insert_post( $postarr );
		}

		$raw_json = $load_raw( (string) $pg['file'], $id_map );
		update_post_meta( $pid, '_wp_page_template', 'elementor_header_footer' );
		update_post_meta( $pid, '_elementor_edit_mode', 'builder' );
		update_post_meta( $pid, '_elementor_template_type', 'wp-page' );
		update_post_meta( $pid, '_elementor_version', $el_version );
		update_post_meta( $pid, '_elementor_data', wp_slash( $raw_json ) );
		delete_post_meta( $pid, '_elementor_css' );
		delete_post_meta( $pid, '_elementor_element_cache' );
		delete_post_meta( $pid, '_elementor_page_assets' );

		$page_ids[ $slug ] = $pid;
		WP_CLI::log( "Deployed page /{$slug}/ (ID: {$pid})" );
	}
}

// Optional Front Page & WooCommerce Page Wiring
if ( ! empty( $manifest['wiring'] ) && is_array( $manifest['wiring'] ) ) {
	$w = $manifest['wiring'];
	if ( ! empty( $w['front_page_slug'] ) && ! empty( $page_ids[ $w['front_page_slug'] ] ) ) {
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $page_ids[ $w['front_page_slug'] ] );
	}
	if ( ! empty( $w['woocommerce_cart_slug'] ) && ! empty( $page_ids[ $w['woocommerce_cart_slug'] ] ) ) {
		update_option( 'woocommerce_cart_page_id', $page_ids[ $w['woocommerce_cart_slug'] ] );
	}
	if ( ! empty( $w['woocommerce_checkout_slug'] ) && ! empty( $page_ids[ $w['woocommerce_checkout_slug'] ] ) ) {
		update_option( 'woocommerce_checkout_page_id', $page_ids[ $w['woocommerce_checkout_slug'] ] );
	}
	if ( ! empty( $w['disable_woocommerce_coming_soon'] ) ) {
		update_option( 'woocommerce_coming_soon', 'no' );
	}
}

// Stage 6: Regenerate Elementor Pro Conditions Cache & Clear CSS Cache
if ( class_exists( '\ElementorPro\Modules\ThemeBuilder\Module' ) ) {
	$cm = \ElementorPro\Modules\ThemeBuilder\Module::instance()->get_conditions_manager();
	do_action( 'elementor/theme/register_conditions', $cm );
	$cm->get_cache()->regenerate();
	WP_CLI::log( 'Regenerated Elementor Pro Theme Builder & Popup conditions cache.' );
}

if ( class_exists( '\Elementor\Plugin' ) ) {
	\Elementor\Plugin::$instance->files_manager->clear_cache();
	WP_CLI::log( 'Cleared Elementor CSS cache.' );
}

WP_CLI::log( 'RESOLVED_IDS=' . wp_json_encode( $id_map ) );
WP_CLI::success( 'Blueprint deployment complete.' );
