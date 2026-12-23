<?php
/**
 * Plugin Name: Einmalig: SEO und Ladezeit einrichten (23.12.2026)
 * Description: Hilfsskript. In mu-plugins legen, Startseite zwei- bis dreimal aufrufen, danach wieder entfernen. Protokoll in der Option ge_seo_protokoll.
 *
 * Voraussetzung: Rank Math liegt in plugins/, die .webp-Fassungen aller .jpg liegen in uploads/.
 */
add_action( 'wp_loaded', function () {
	$schritt = (int) get_option( 'ge_seo_schritt', 0 );
	if ( $schritt >= 2 || wp_doing_ajax() || wp_doing_cron() || ! add_option( 'ge_seo_sperre_' . $schritt, time(), '', false ) ) {
		return;
	}
	$log = (array) get_option( 'ge_seo_protokoll', [] );
	0 === $schritt ? ge_seo_schritt_inhalte( $log ) : ge_seo_schritt_rankmath( $log );
	update_option( 'ge_seo_protokoll', $log, false );
	update_option( 'ge_seo_schritt', $schritt + 1, false );
}, 50 );

/** .jpg-Adressen in uploads auf .webp umstellen, sofern die WebP-Datei existiert. */
function ge_seo_webp( $wert ) {
	if ( is_array( $wert ) ) {
		return array_map( 'ge_seo_webp', $wert );
	}
	if ( ! is_string( $wert ) ) {
		return $wert;
	}
	return preg_replace_callback( '#(uploads\\\\?/)((?:\d{4}\\\\?/\d{2}\\\\?/)[\w.-]+?)\.jpe?g\b#', function ( $m ) {
		return file_exists( wp_upload_dir()['basedir'] . '/' . stripslashes( $m[2] ) . '.webp' ) ? $m[1] . $m[2] . '.webp' : $m[0];
	}, $wert );
}

function ge_seo_schritt_inhalte( &$log ) {
	global $wpdb;
	$ordner = wp_upload_dir()['basedir'] . '/';

	/* 1. Bilder auf WebP umstellen */
	$n = 0;
	foreach ( $wpdb->get_col( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_mime_type = 'image/jpeg'" ) as $id ) {
		$datei = get_post_meta( $id, '_wp_attached_file', true );
		$neu   = preg_replace( '/\.jpe?g$/', '.webp', $datei );
		if ( ! file_exists( $ordner . $neu ) ) {
			$log[] = "WebP fehlt: $datei";
			continue;
		}
		$meta = wp_get_attachment_metadata( $id, true );
		if ( $meta ) {
			$meta['file']     = $neu;
			$meta['filesize'] = filesize( $ordner . $neu );
			foreach ( $meta['sizes'] ?? [] as $k => $g ) {
				$g['file']           = preg_replace( '/\.jpe?g$/', '.webp', $g['file'] );
				$g['mime-type']      = 'image/webp';
				$g['filesize']       = (int) @filesize( $ordner . dirname( $neu ) . '/' . $g['file'] );
				$meta['sizes'][ $k ] = $g;
			}
			update_post_meta( $id, '_wp_attachment_metadata', $meta );
		}
		update_post_meta( $id, '_wp_attached_file', $neu );
		$wpdb->update( $wpdb->posts, [ 'post_mime_type' => 'image/webp' ], [ 'ID' => $id ] );
		$n++;
	}
	$log[] = "$n Bilder auf WebP umgestellt";
	$m = 0;
	foreach ( $wpdb->get_results( "SELECT ID, post_content FROM {$wpdb->posts} WHERE post_content LIKE '%uploads%.jp%' AND post_type <> 'revision'" ) as $p ) {
		$t = ge_seo_webp( $p->post_content );
		if ( $t !== $p->post_content ) {
			$wpdb->update( $wpdb->posts, [ 'post_content' => $t ], [ 'ID' => $p->ID ] );
			$m++;
		}
	}
	$log[] = "$m Seiten/Beiträge auf WebP umgestellt";
	foreach ( [ 'theme_mods_kadence-elstertal', 'widget_block' ] as $o ) {
		$alt = get_option( $o );
		$neu = ge_seo_webp( $alt );
		if ( $neu !== $alt ) {
			update_option( $o, $neu );
			$log[] = "Option $o umgestellt";
		}
	}

	/* 2. Kalender: Euro, Ort, Veranstalter */
	tribe_update_option( 'defaultCurrencyCode', 'EUR' );
	tribe_update_option( 'defaultCurrencySymbol', '€' );
	$ort = tribe_venues()->set_args( [
		'title'   => 'Gestüt Elstertal',
		'status'  => 'publish',
		'address' => 'Hauptstraße 5, OT Wolfersdorf',
		'city'    => 'Berga-Wünschendorf',
		'state_province' => 'Thüringen',
		'zip'     => '07980',
		'country' => 'Deutschland',
	] )->create();
	$wer = tribe_organizers()->set_args( [
		'title'  => 'Gestüt Elstertal',
		'status' => 'publish',
		'phone'  => '036623 20708',
		'email'  => 'info@gestuet-elstertal.com',
	] )->create();
	if ( $ort && $wer ) {
		$k = 0;
		foreach ( get_posts( [ 'post_type' => 'tribe_events', 'post_status' => 'publish', 'posts_per_page' => -1, 'fields' => 'ids' ] ) as $id ) {
			if ( ! get_post_meta( $id, '_EventVenueID', true ) ) {
				update_post_meta( $id, '_EventVenueID', $ort->ID );
			}
			if ( ! get_post_meta( $id, '_EventOrganizerID', true ) ) {
				update_post_meta( $id, '_EventOrganizerID', $wer->ID );
			}
			if ( '' !== get_post_meta( $id, '_EventCost', true ) ) {
				update_post_meta( $id, '_EventCurrencyCode', 'EUR' );
			}
			clean_post_cache( $id );
			$k++;
		}
		$log[] = "Ort {$ort->ID} und Veranstalter {$wer->ID} bei $k Terminen eingetragen";
	} else {
		$log[] = 'FEHLER: Ort oder Veranstalter nicht angelegt';
	}

	/* 3. Überflüssige Seiten in den Papierkorb (nur, wenn sie noch so heißen) */
	foreach ( [ 'beispielseite', 'tickets-checkout', 'tickets-order' ] as $slug ) {
		$s = get_page_by_path( $slug );
		if ( $s && wp_trash_post( $s->ID ) ) {
			$log[] = "Papierkorb: {$s->post_title}";
		}
	}

	/* 4. Rank Math einschalten, Assistent überspringen */
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
	add_option( 'rank_math_registration_skip', 1 );
	add_option( 'rank_math_is_configured', 1 );
	add_option( 'rank_math_wizard_completed', 1 );
	add_option( 'rank_math_modules', [ 'sitemap', 'rich-snippet', 'local-seo' ] );
	$f = activate_plugin( 'seo-by-rank-math/rank-math.php' );
	delete_transient( '_rank_math_activation_redirect' );
	$log[] = is_wp_error( $f ) ? 'FEHLER Rank Math: ' . $f->get_error_message() : 'Rank Math eingeschaltet';
}

function ge_seo_schritt_rankmath( &$log ) {
	if ( ! class_exists( 'RankMath' ) ) {
		$log[] = 'FEHLER: Rank Math nicht geladen';
		return;
	}
	update_option( 'rank_math_modules', [ 'sitemap', 'rich-snippet', 'local-seo' ] );

	$g = (array) get_option( 'rank-math-options-general', [] );
	$g['usage_tracking'] = 'off';
	update_option( 'rank-math-options-general', $g );

	$logo    = (int) get_theme_mod( 'custom_logo' );
	$logo    = $logo ? $logo : (int) get_option( 'site_icon' );
	$kontakt = get_page_by_path( 'kontakt' );
	$ueber   = get_page_by_path( 'gestuet' );
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$datei   = wp_upload_dir()['basedir'] . '/2026/12/vorschau-gestuet-elstertal.jpg';
	$bild_id = wp_insert_attachment( [ 'post_title' => 'Vorschaubild zum Teilen', 'post_mime_type' => 'image/jpeg', 'post_status' => 'inherit' ], $datei );
	wp_update_attachment_metadata( $bild_id, [ 'width' => 1200, 'height' => 630, 'file' => '2026/12/vorschau-gestuet-elstertal.jpg', 'sizes' => [], 'filesize' => filesize( $datei ) ] );
	$bild    = wp_get_attachment_url( $bild_id );
	$t = array_merge( (array) get_option( 'rank-math-options-titles', [] ), [
		'title_separator'          => '|',
		'knowledgegraph_type'      => 'company',
		'knowledgegraph_name'      => 'Gestüt Elstertal',
		'website_name'             => 'Gestüt Elstertal',
		'website_alternate_name'   => 'Reitanlage Gestüt Elstertal',
		'organization_description' => 'Haflingerhof in Wolfersdorf (Thüringen) mit Reiterferien für Kinder, Reitausbildung, Pferdepension und Ausritten im Elstertal.',
		'knowledgegraph_logo'      => wp_get_attachment_url( $logo ),
		'knowledgegraph_logo_id'   => $logo,
		'url'                      => home_url( '/' ),
		'email'                    => 'info@gestuet-elstertal.com',
		'phone'                    => '+49 36623 20708',
		'phone_numbers'            => [ [ 'type' => 'customer support', 'number' => '+49 36623 20708' ] ],
		'local_business_type'      => 'LocalBusiness',
		'local_address'            => [
			'streetAddress'   => 'Hauptstraße 5, OT Wolfersdorf',
			'addressLocality' => 'Berga-Wünschendorf',
			'addressRegion'   => 'Thüringen',
			'postalCode'      => '07980',
			'addressCountry'  => 'DE',
		],
		'local_address_format'     => '{address}, {postalcode} {locality}',
		'opening_hours'            => [], // Bürozeiten sind noch nicht bekannt, Rank Math würde sonst 9–17 Uhr melden.
		'local_seo_about_page'     => $ueber ? $ueber->ID : '',
		'local_seo_contact_page'   => $kontakt ? $kontakt->ID : '',
		'social_additional_profiles' => 'https://www.youtube.com/channel/UCOOEPq2-WdOxBjgBkVb-5dw',
		'open_graph_image'         => $bild,
		'open_graph_image_id'      => $bild_id,
		'disable_author_archives'  => 'on',
		'404_title'                => 'Seite nicht gefunden %sep% %sitename%',
		'pt_page_default_rich_snippet'         => 'off',
		'pt_tribe_events_default_rich_snippet' => 'off',
		'pt_tribe_events_archive_title'        => 'Termine & Veranstaltungen %sep% %sitename%',
		'pt_tribe_events_archive_description'  => 'Alle Termine auf dem Gestüt Elstertal in Wolfersdorf: Reiterferien, Lehrgänge und Hofveranstaltungen auf einen Blick.',
		'pt_tribe_events_description'          => '%excerpt%',
		'tax_tribe_events_cat_description'     => 'Termine %term% auf dem Gestüt Elstertal in Wolfersdorf, Thüringen: Daten, Preise und Informationen zur Anmeldung.',
		'tax_category_custom_robots'           => 'on',
		'tax_category_robots'                  => [ 'noindex' ],
	] );
	update_option( 'rank-math-options-titles', $t );

	$s = (array) get_option( 'rank-math-options-sitemap', [] );
	foreach ( [ 'attachment', 'tribe_venue', 'tribe_organizer' ] as $pt ) {
		$s[ "pt_{$pt}_sitemap" ] = 'off';
	}
	$s['tax_category_sitemap'] = 'off';
	$s['authors_sitemap']      = 'off';
	update_option( 'rank-math-options-sitemap', $s );

	$texte = [
		''                         => [ 'Reiterhof & Reiterferien in Thüringen | Gestüt Elstertal', 'Haflingerhof in Wolfersdorf bei Berga: Reiterferien für Kinder, Reitunterricht, Pferdepension und Ausritte im Elstertal. Jetzt Termine 2027 ansehen.' ],
		'gestuet'                  => [ 'Haflinger-Gestüt in Wolfersdorf | Gestüt Elstertal', 'Lernen Sie das Gestüt Elstertal kennen: rund 15 Haflinger, 5 Reitpferde, Reithalle und Weiden am Rand des Elstertals in Ostthüringen.' ],
		'angebote'                 => [ 'Reiten, Reiterferien & Pferdepension | Gestüt Elstertal', 'Alle Angebote im Überblick: Reiterferien für Kinder, Reitausbildung, Pferdepension und Ausritte im Elstertal in Thüringen. Fragen Sie jetzt an.' ],
		'angebote/reiterferien'    => [ 'Reiterferien in Thüringen 2027 für Kinder | Elstertal', 'Eine Woche mit eigenem Ferienpferd ab 410 €: tägliche Ausritte, Pool und Lagerfeuer. Oster-, Sommer- und Herbstferien 2027, freie Plätze online.' ],
		'angebote/reitausbildung'  => [ 'Reitunterricht bei Berga, Thüringen | Gestüt Elstertal', 'Spring- und Dressurtraining in Dreiergruppen mit eigenem Pferd für 20 € pro Teilnehmer. Reithalle und großer Außenplatz in Wolfersdorf.' ],
		'angebote/pferdepension'   => [ 'Pferdepension in Ostthüringen ab 300 € | Elstertal', 'Einzelbox 380 €, Laufstall für die Fohlenaufzucht 300 € im Monat. Mit Weidegang, Heu, Kraftfutter und Hallennutzung. Freien Platz anfragen.' ],
		'angebote/reittouristik'   => [ 'Ausritte & Gruppenreiten im Elstertal | Thüringen', 'Reiten auf trittsicheren Haflingern im Tal der Weißen Elster. Gruppen für Kinder und Jugendliche ab 15 €, Führzügel ab 4 Jahren.' ],
		'pferde-und-fohlen'        => [ 'Haflinger & Fohlen aus Thüringen | Gestüt Elstertal', 'Haflinger aus eigener Zucht: Fohlen und Pferde, die in der Herde aufwachsen. Besichtigung und Proberitt in Wolfersdorf nach Absprache.' ],
		'kontakt'                  => [ 'Kontakt & Anfahrt | Gestüt Elstertal, Wolfersdorf', 'Gestüt Elstertal, Hauptstraße 5, Wolfersdorf, 07980 Berga-Wünschendorf. Telefon 036623 20708. Fragen Sie nach Reiterferien, Unterricht oder Pension.' ],
		'news'                     => [ 'Neues vom Hof | Gestüt Elstertal', 'Neuigkeiten aus dem Stall: Fohlen, Reiterferien und Videos vom Gestüt Elstertal in Wolfersdorf, Thüringen.' ],
		'impressum'                => [ 'Impressum | Gestüt Elstertal', 'Impressum und Anbieterangaben des Gestüts Elstertal, Inhaber Steffen Jahn, in Berga-Wünschendorf, Ortsteil Wolfersdorf.' ],
		'datenschutz'              => [ 'Datenschutz | Gestüt Elstertal', 'Datenschutzerklärung des Gestüts Elstertal in Berga-Wünschendorf, Ortsteil Wolfersdorf.' ],
		'bildnachweis'             => [ 'Bildnachweis | Gestüt Elstertal', 'Bildnachweis und Quellen der Fotos auf der Webseite des Gestüts Elstertal.' ],
	];
	$n = 0;
	foreach ( $texte as $pfad => $x ) {
		$p = '' === $pfad ? get_post( (int) get_option( 'page_on_front' ) ) : get_page_by_path( $pfad );
		if ( ! $p ) {
			$log[] = "Seite fehlt: $pfad";
			continue;
		}
		update_post_meta( $p->ID, 'rank_math_title', $x[0] );
		update_post_meta( $p->ID, 'rank_math_description', $x[1] );
		$n++;
	}
	$start = (int) get_option( 'page_on_front' );
	update_post_meta( $start, 'rank_math_facebook_image', $bild );
	update_post_meta( $start, 'rank_math_facebook_image_id', $bild_id );
	$log[] = "$n Titel und Beschreibungen eingetragen";
	flush_rewrite_rules( false );
}
