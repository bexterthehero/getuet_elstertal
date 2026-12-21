<?php
/**
 * Plugin Name: Reiterferien – freie Plätze einrichten (einmalig)
 * Hinweis: Am 21.12.2026 lokal ausgeführt und wieder entfernt. Abgelöst durch mu-plugins/reiterferien-plaetze.php (Event Tickets wird nicht mehr genutzt). Nur zur Dokumentation.
 * Description: Aktiviert Event Tickets und legt für jede Reiterferien-Woche eine Platz-Anmeldung (RSVP) an. Kapazität = aktuell freie Plätze (von 30). Läuft nur einmal und tut danach nichts mehr. Kann nach der Einrichtung gelöscht werden.
 */

const GE_PLAETZE_GESAMT = 30;

add_action( 'wp_loaded', function () {
	if ( get_option( 'ge_reiterferien_plaetze_fertig' ) || wp_doing_cron() ) {
		return;
	}

	// Schritt 1: Event Tickets aktivieren, dann Seite neu laden (erst danach ist das Plugin geladen).
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
	$plugin = 'event-tickets/event-tickets.php';
	if ( ! is_plugin_active( $plugin ) ) {
		$fehler = activate_plugin( $plugin );
		if ( is_wp_error( $fehler ) ) {
			update_option( 'ge_reiterferien_plaetze_fehler', $fehler->get_error_message(), false );
			return;
		}
		if ( ! wp_doing_ajax() && ! defined( 'REST_REQUEST' ) && isset( $_SERVER['REQUEST_URI'] ) ) {
			wp_safe_redirect( ( is_ssl() ? 'https://' : 'http://' ) . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'] );
			exit;
		}
		return;
	}

	if ( ! function_exists( 'tribe' ) || ! class_exists( 'Tribe__Tickets__RSVP' ) ) {
		return;
	}
	// Sperre: verhindert, dass parallele Seitenaufrufe die Anmeldungen doppelt anlegen.
	if ( ! add_option( 'ge_reiterferien_plaetze_sperre', time(), '', false ) ) {
		return;
	}
	$rsvp = Tribe__Tickets__RSVP::get_instance();

	$wochen = get_posts( [
		'post_type'      => 'tribe_events',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'tax_query'      => [ [ 'taxonomy' => 'tribe_events_cat', 'field' => 'slug', 'terms' => 'reiterferien' ] ],
	] );

	$protokoll = [];
	foreach ( $wochen as $woche ) {
		if ( ! empty( $rsvp->get_tickets_ids( $woche->ID ) ) ) {
			$protokoll[] = $woche->ID . ': hat schon eine Anmeldung';
			continue;
		}

		$frei = GE_PLAETZE_GESAMT;
		if ( preg_match( '/Freie Plätze:\s*(\d+|ausgebucht)/u', $woche->post_content, $m ) ) {
			$frei = 'ausgebucht' === $m[1] ? 0 : min( GE_PLAETZE_GESAMT, (int) $m[1] );
		}

		// Wochenpreis sichern: Event Tickets überschreibt das Kostenfeld mit dem Anmeldepreis (0 €).
		$preis = get_post_meta( $woche->ID, '_EventCost', true );
		if ( '' !== $preis && ! get_post_meta( $woche->ID, '_ge_wochenpreis', true ) ) {
			update_post_meta( $woche->ID, '_ge_wochenpreis', $preis );
		}

		$start       = get_post_meta( $woche->ID, '_EventStartDate', true );
		$format      = Tribe__Date_Utils::datepicker_formats( Tribe__Date_Utils::get_datepicker_format_index() );
		$anmeldeende = gmdate( $format, strtotime( substr( $start, 0, 10 ) . ' -1 day' ) );

		$ticket_id = $rsvp->ticket_add( $woche->ID, [
			'ticket_type'             => 'tc-rsvp',
			'ticket_name'             => 'Platz für ein Kind',
			'ticket_description'      => 'Unverbindliche Platzreservierung. Bitte füllen Sie danach die Buchungsanfrage auf der Seite Reiterferien aus. Wir melden uns persönlich mit der verbindlichen Zusage.',
			'ticket_show_description' => 'yes',
			'ticket_start_date'       => current_time( $format ),
			'ticket_start_time'       => '00:00:00',
			'ticket_end_date'         => $anmeldeende,
			'ticket_end_time'         => '23:59:59',
			'tribe-ticket'            => [
				'mode'     => 'own',
				'capacity' => $frei,
				'stock'    => $frei,
			],
		] );

		if ( ! $ticket_id ) {
			$protokoll[] = $woche->ID . ': Anmeldung konnte nicht angelegt werden';
			continue;
		}

		// Die von Hand gepflegte Zeile "Freie Plätze: X" entfernen und den Anmeldeblock anhängen.
		$inhalt = preg_replace( '#<!-- wp:paragraph -->\s*<p><strong>Freie Plätze:[^<]*</strong></p>\s*<!-- /wp:paragraph -->\s*#u', '', $woche->post_content );
		if ( false === strpos( $inhalt, 'wp:tribe/rsvp' ) ) {
			$inhalt .= "\n\n<!-- wp:tribe/rsvp /-->";
		}
		wp_update_post( [ 'ID' => $woche->ID, 'post_content' => $inhalt ] );

		$protokoll[] = $woche->ID . ': Anmeldung ' . $ticket_id . ' mit ' . $frei . ' von ' . GE_PLAETZE_GESAMT . ' Plätzen frei';
	}

	update_option( 'ge_reiterferien_plaetze_protokoll', $protokoll, false );
	update_option( 'ge_reiterferien_plaetze_fertig', current_time( 'mysql' ), false );
}, 20 );
