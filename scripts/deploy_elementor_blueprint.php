<?php
/**
 * WP Elementor Architect — Universal Dependency-Ordered Elementor Pro Blueprint Deployer.
 *
 * Usage via WP-CLI (Mode A — Full Server Automation):
 *   wp --path=/var/www/site eval-file deploy_elementor_blueprint.php /path/to/manifest.json /path/to/raw-data [--dry-run] [--i-have-a-backup] [--overwrite-pages]
 *   wp --path=/var/www/site eval-file deploy_elementor_blueprint.php --rollback=/path/to/elementor-deploy-YYYYMMDD-HHMMSS.json
 *
 * Safety guards:
 *   - Pre-validates every raw JSON file and checks for unresolved placeholders BEFORE any DB write.
 *   - Preserves existing post_content and post_status on updates (status only changes if manifest declares "status").
 *   - Requires --dry-run, --i-have-a-backup, or a detected recent backup before mutating the database.
 *   - Writes a rollback journal to wp-content/uploads/elementor-deploy-<timestamp>.json on real runs.
 *   - Refuses to guess an Elementor version if ELEMENTOR_VERSION is undefined.
 */

if ( ! defined( 'ABSPATH' ) || ! defined( 'WP_CLI' ) ) {
	exit( "Run this blueprint deployer via WP-CLI eval-file.\n" );
}

$raw_args        = isset( $args ) && is_array( $args ) ? $args : array();
$clean_args      = ( isset( $raw_args[0] ) && '--' === $raw_args[0] ) ? array_slice( $raw_args, 1 ) : $raw_args;
$positional      = array();
$dry_run         = false;
$has_backup_flag = false;
$overwrite_pages = false;
$rollback_path   = '';

foreach ( $clean_args as $arg ) {
	if ( '--dry-run' === $arg ) {
		$dry_run = true;
	} elseif ( '--i-have-a-backup' === $arg ) {
		$has_backup_flag = true;
	} elseif ( '--overwrite-pages' === $arg ) {
		$overwrite_pages = true;
	} elseif ( 0 === strpos( $arg, '--rollback=' ) ) {
		$rollback_path = substr( $arg, strlen( '--rollback=' ) );
	} else {
		$positional[] = $arg;
	}
}

// Rollback mode
if ( '' !== $rollback_path ) {
	if ( ! file_exists( $rollback_path ) ) {
		WP_CLI::error( "Rollback journal not found: {$rollback_path}" );
	}
	$journal = json_decode( (string) file_get_contents( $rollback_path ), true );
	if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $journal ) ) {
		WP_CLI::error( "Invalid rollback journal JSON: {$rollback_path}" );
	}
	if ( isset( $journal['site_url'] ) && rtrim( (string) $journal['site_url'], '/' ) !== rtrim( home_url(), '/' ) ) {
		WP_CLI::error( 'Journal site_url does not match home_url(); refusing cross-site rollback.' );
	}
	foreach ( (array) ( $journal['items'] ?? array() ) as $entry ) {
		$pid = (int) ( $entry['post_id'] ?? 0 );
		if ( $pid <= 0 ) {
			continue;
		}
		$post = get_post( $pid );
		if ( ! ( $post instanceof WP_Post ) ) {
			continue;
		}
		if ( 'create' === ( $entry['action'] ?? '' ) ) {
			wp_trash_post( $pid );
			WP_CLI::log( "Trashed created post ID {$pid} ({$entry['slug']})" );
		} else {
			$prev_hash = (string) ( $entry['previous_post_content_hash'] ?? '' );
			$curr_hash = hash( 'sha256', (string) $post->post_content );
			if ( '' !== $prev_hash && $prev_hash !== $curr_hash ) {
				WP_CLI::error( "Post ID {$pid} ({$entry['slug']}) changed after deploy; refusing rollback." );
			}
			$prev_status = (string) ( $entry['previous_post_status'] ?? '' );
			if ( '' !== $prev_status && $post->post_status !== $prev_status ) {
				wp_update_post( array( 'ID' => $pid, 'post_status' => $prev_status ) );
			}
			WP_CLI::log( "Restored status for updated post ID {$pid} ({$entry['slug']})" );
		}
	}
	WP_CLI::success( 'Rollback complete.' );
	return;
}

$manifest_path = $positional[0] ?? '';
$raw_dir       = rtrim( (string) ( $positional[1] ?? '' ), "/\\" );

if ( '' === $manifest_path || ! file_exists( $manifest_path ) ) {
	WP_CLI::error( 'Missing or unreadable manifest.json path (arg 1).' );
}
if ( '' === $raw_dir || ! is_dir( $raw_dir ) ) {
	WP_CLI::error( 'Missing or unreadable raw-data directory path (arg 2).' );
}

$manifest = json_decode( (string) file_get_contents( $manifest_path ), true );
if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $manifest ) ) {
	WP_CLI::error( 'Failed to decode manifest.json: ' . json_last_error_msg() );
}

// Refuse to invent an Elementor version
if ( ! defined( 'ELEMENTOR_VERSION' ) ) {
	WP_CLI::error( 'Elementor is not active; refusing to write _elementor_version.' );
}
$el_version = ELEMENTOR_VERSION;

$validate_json_file = static function ( string $file_stem ) use ( $raw_dir ): string {
	$path = $raw_dir . '/' . $file_stem . '.json';
	if ( ! file_exists( $path ) ) {
		WP_CLI::error( "Template raw JSON missing: {$path}" );
	}
	$raw     = (string) file_get_contents( $path );
	$decoded = json_decode( $raw, true );
	if ( JSON_ERROR_NONE !== json_last_error() || null === $decoded ) {
		WP_CLI::error( "Invalid JSON in {$path}: " . json_last_error_msg() );
	}
	return $raw;
};

$check_placeholders = static function ( string $raw, string $file_stem, bool $abort ) : ?string {
	if ( preg_match( '/__(?:POPUP|LOOP|TPL)_[A-Z0-9_]+__/', $raw, $m ) ) {
		$msg = "Unresolved placeholder {$m[0]} in {$file_stem}.json; check the manifest placeholder map.";
		if ( $abort ) {
			WP_CLI::error( $msg );
		}
		return $msg;
	}
	return null;
};

$build_postarr = static function ( array $spec, string $post_type, ?WP_Post $existing ): array {
	$slug  = sanitize_title( (string) $spec['slug'] );
	$title = (string) ( $spec['title'] ?? $slug );
	if ( $existing instanceof WP_Post ) {
		$postarr = array(
			'ID'         => $existing->ID,
			'post_title' => $title,
		);
		if ( ! empty( $spec['status'] ) ) {
			$postarr['post_status'] = (string) $spec['status'];
		}
		return $postarr;
	}
	return array(
		'post_type'    => $post_type,
		'post_status'  => (string) ( $spec['status'] ?? 'publish' ),
		'post_name'    => $slug,
		'post_title'   => $title,
		'post_content' => '',
	);
};

// Pre-validate every template & page BEFORE any write
$stages      = array( 'base_loops', 'popups', 'dependent_loops', 'theme_builder' );
$declared_ph = array();
$plan        = array();
$raw_cache   = array();

foreach ( $stages as $stage ) {
	foreach ( (array) ( $manifest[ $stage ] ?? array() ) as $item ) {
		$stem = (string) $item['file'];
		$raw  = $validate_json_file( $stem );
		$raw_cache[ $stem ] = $raw;
		if ( ! empty( $item['placeholder'] ) ) {
			$declared_ph[ (string) $item['placeholder'] ] = true;
		}
		$slug     = sanitize_title( (string) $item['slug'] );
		$existing = get_page_by_path( $slug, OBJECT, 'elementor_library' );
		$plan[]   = array(
			'stage'    => $stage,
			'slug'     => $slug,
			'action'   => ( $existing instanceof WP_Post ) ? 'update' : 'create',
			'target'   => ( $existing instanceof WP_Post ) ? $existing->ID : 'new',
			'existing' => $existing,
			'spec'     => $item,
		);
	}
}

foreach ( (array) ( $manifest['pages'] ?? array() ) as $pg ) {
	$stem = (string) $pg['file'];
	$raw  = $validate_json_file( $stem );
	$raw_cache[ $stem ] = $raw;
	$slug     = sanitize_title( (string) $pg['slug'] );
	$existing = get_page_by_path( $slug, OBJECT, 'page' );
	if ( $existing instanceof WP_Post ) {
		$has_content = '' !== trim( (string) $existing->post_content );
		$edit_mode   = (string) get_post_meta( $existing->ID, '_elementor_edit_mode', true );
		if ( $has_content && 'builder' !== $edit_mode && ! $overwrite_pages ) {
			WP_CLI::error( "Page /{$slug}/ (ID {$existing->ID}) has non-Elementor content. Re-run with --overwrite-pages to proceed." );
		}
	}
	$plan[] = array(
		'stage'    => 'pages',
		'slug'     => $slug,
		'action'   => ( $existing instanceof WP_Post ) ? 'update' : 'create',
		'target'   => ( $existing instanceof WP_Post ) ? $existing->ID : 'new',
		'existing' => $existing,
		'spec'     => $pg,
	);
}

// Check that every placeholder token referenced anywhere is declared in the manifest
$sim_map = array();
foreach ( array_keys( $declared_ph ) as $ph ) {
	$sim_map[ $ph ] = '0';
}
foreach ( $raw_cache as $stem => $raw ) {
	$sim = empty( $sim_map ) ? $raw : strtr( $raw, $sim_map );
	$err = $check_placeholders( $sim, $stem, ! $dry_run );
	if ( null !== $err ) {
		WP_CLI::warning( $err );
	}
}

// Backup gate
$detected_backup = ( false !== get_option( 'updraftplus_backupinterval' ) )
	|| ( false !== get_option( 'wpvivid_last_backup_time' ) )
	|| ( false !== get_option( 'wpvivid_backup_list' ) );
if ( ! $dry_run && ! $has_backup_flag && ! $detected_backup ) {
	WP_CLI::error( 'Backup gate: no backup flag (--i-have-a-backup) and no UpdraftPlus/WPvivid backup option detected. Take a verified backup first.' );
}

// Print plan
WP_CLI::log( '=== Deployment Plan ===' );
foreach ( $plan as $p ) {
	$note = '';
	if ( 'update' === $p['action'] && $p['existing'] instanceof WP_Post ) {
		$note = empty( $p['spec']['status'] ) ? " (keeps status={$p['existing']->post_status} & post_content)" : " (sets status={$p['spec']['status']})";
	}
	WP_CLI::log( sprintf( '  %-6s | %-15s | %-28s | ID=%s%s', $p['action'], $p['stage'], $p['slug'], (string) $p['target'], $note ) );
}

if ( $dry_run ) {
	WP_CLI::success( 'dry run: no changes made' );
	return;
}

// Execute writes + record journal
$id_map        = array();
$page_ids      = array();
$journal_items = array();

$upsert_library = static function ( array $spec, string $raw_json ) use ( $el_version, $build_postarr, &$journal_items ): int {
	$slug     = sanitize_title( (string) $spec['slug'] );
	$tpl_type = (string) ( $spec['type'] ?? 'section' );
	$existing = get_page_by_path( $slug, OBJECT, 'elementor_library' );
	$action   = ( $existing instanceof WP_Post ) ? 'update' : 'create';
	$prev_h   = ( $existing instanceof WP_Post ) ? hash( 'sha256', (string) $existing->post_content ) : '';
	$prev_st  = ( $existing instanceof WP_Post ) ? (string) $existing->post_status : '';

	$postarr = $build_postarr( $spec, 'elementor_library', $existing instanceof WP_Post ? $existing : null );
	$pid     = ( $existing instanceof WP_Post ) ? (int) wp_update_post( $postarr ) : (int) wp_insert_post( $postarr );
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

	$journal_items[] = array(
		'slug'                       => $slug,
		'post_id'                    => $pid,
		'action'                     => $action,
		'previous_post_content_hash' => $prev_h,
		'previous_post_status'       => $prev_st,
	);
	WP_CLI::log( "Deployed library template '{$slug}' [{$tpl_type}] (ID: {$pid})" );
	return $pid;
};

foreach ( $stages as $stage ) {
	foreach ( (array) ( $manifest[ $stage ] ?? array() ) as $item ) {
		$stem     = (string) $item['file'];
		$raw_json = empty( $id_map ) ? $raw_cache[ $stem ] : strtr( $raw_cache[ $stem ], $id_map );
		$check_placeholders( $raw_json, $stem, true );
		$pid = $upsert_library( $item, $raw_json );
		if ( ! empty( $item['placeholder'] ) ) {
			$id_map[ (string) $item['placeholder'] ] = (string) $pid;
		}
	}
}

foreach ( (array) ( $manifest['pages'] ?? array() ) as $pg ) {
	$slug     = sanitize_title( (string) $pg['slug'] );
	$stem     = (string) $pg['file'];
	$raw_json = empty( $id_map ) ? $raw_cache[ $stem ] : strtr( $raw_cache[ $stem ], $id_map );
	$check_placeholders( $raw_json, $stem, true );

	$existing = get_page_by_path( $slug, OBJECT, 'page' );
	$action   = ( $existing instanceof WP_Post ) ? 'update' : 'create';
	$prev_h   = ( $existing instanceof WP_Post ) ? hash( 'sha256', (string) $existing->post_content ) : '';
	$prev_st  = ( $existing instanceof WP_Post ) ? (string) $existing->post_status : '';

	$postarr = $build_postarr( $pg, 'page', $existing instanceof WP_Post ? $existing : null );
	$pid     = ( $existing instanceof WP_Post ) ? (int) wp_update_post( $postarr ) : (int) wp_insert_post( $postarr );
	if ( $pid <= 0 ) {
		WP_CLI::error( "Failed to upsert page '/{$slug}/'." );
	}

	update_post_meta( $pid, '_wp_page_template', 'elementor_header_footer' );
	update_post_meta( $pid, '_elementor_edit_mode', 'builder' );
	update_post_meta( $pid, '_elementor_template_type', 'wp-page' );
	update_post_meta( $pid, '_elementor_version', $el_version );
	update_post_meta( $pid, '_elementor_data', wp_slash( $raw_json ) );
	if ( isset( $pg['page_settings'] ) && is_array( $pg['page_settings'] ) ) {
		update_post_meta( $pid, '_elementor_page_settings', $pg['page_settings'] );
	}
	delete_post_meta( $pid, '_elementor_css' );
	delete_post_meta( $pid, '_elementor_element_cache' );
	delete_post_meta( $pid, '_elementor_page_assets' );

	$journal_items[] = array(
		'slug'                       => $slug,
		'post_id'                    => $pid,
		'action'                     => $action,
		'previous_post_content_hash' => $prev_h,
		'previous_post_status'       => $prev_st,
	);
	$page_ids[ $slug ] = $pid;
	WP_CLI::log( "Deployed page /{$slug}/ (ID: {$pid})" );
}

// Write journal
$upload_dir   = wp_upload_dir();
$journal_path = rtrim( (string) $upload_dir['basedir'], '/\\' ) . '/elementor-deploy-' . gmdate( 'Ymd-His' ) . '.json';
file_put_contents(
	$journal_path,
	wp_json_encode(
		array(
			'site_url'          => home_url(),
			'elementor_version' => $el_version,
			'timestamp_utc'     => gmdate( 'c' ),
			'items'             => $journal_items,
		),
		JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
	)
);
WP_CLI::log( "JOURNAL={$journal_path}" );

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

// Regenerate Elementor Pro Conditions Cache & Clear CSS Cache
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
