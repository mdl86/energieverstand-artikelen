<?php
/**
 * Plugin Name: Energieverstand – artikelen ophalen
 * Description: Houdt de beheerder buiten beeld (geen auteurspagina, geen gebruikerslijst) en haalt nieuwe artikelen op uit de GitHub-map mdl86/energieverstand-artikelen en plaatst ze. Leest alleen uit die ene map en laat alleen artikeltekst door.
 * Version: 1.6.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'EV_BRON_BASIS' ) ) {
	define( 'EV_BRON_BASIS', 'https://raw.githubusercontent.com/mdl86/energieverstand-artikelen/main/' );
}

/* ---------- Planning: elk uur kijken ---------- */

register_activation_hook( __FILE__, function () {
	if ( ! wp_next_scheduled( 'ev_ophalen_uur' ) ) {
		wp_schedule_event( time() + 60, 'hourly', 'ev_ophalen_uur' );
	}
} );
register_deactivation_hook( __FILE__, function () {
	wp_clear_scheduled_hook( 'ev_ophalen_uur' );
} );
add_action( 'ev_ophalen_uur', 'ev_ophalen_uitvoeren' );

/* ---------- Seintje van buitenaf: hooguit eens per twee minuten ---------- */

add_action( 'rest_api_init', function () {
	register_rest_route( 'energieverstand/v1', '/ophalen', array(
		'methods'             => 'GET',
		'permission_callback' => '__return_true',
		'callback'            => function () {
			if ( get_transient( 'ev_ophalen_rem' ) ) {
				return array( 'status' => 'te snel na de vorige keer' );
			}
			set_transient( 'ev_ophalen_rem', 1, 2 * MINUTE_IN_SECONDS );
			$uit = ev_ophalen_uitvoeren();
			return array( 'status' => 'klaar', 'nieuw' => count( $uit['nieuw'] ), 'bijgewerkt' => count( $uit['bijgewerkt'] ) );
		},
	) );
} );

function ev_ophalen_json( $pad ) {
	$antwoord = wp_remote_get( EV_BRON_BASIS . $pad, array( 'timeout' => 20, 'redirection' => 0 ) );
	if ( is_wp_error( $antwoord ) || 200 !== wp_remote_retrieve_response_code( $antwoord ) ) {
		return null;
	}
	$tekst = wp_remote_retrieve_body( $antwoord );
	if ( strlen( $tekst ) > 300000 ) {
		return null;
	}
	$gegevens = json_decode( $tekst, true );
	return is_array( $gegevens ) ? $gegevens : null;
}

function ev_ophalen_bestaand( $slug ) {
	$gevonden = get_posts( array(
		'name'        => $slug,
		'post_type'   => 'post',
		'post_status' => array( 'publish', 'draft', 'pending', 'future', 'private', 'trash' ),
		'numberposts' => 1,
	) );
	if ( $gevonden ) {
		return $gevonden[0];
	}
	// Een artikel in de prullenbak heet "<slug>__trashed".
	$weg = get_posts( array( 'name' => $slug . '__trashed', 'post_type' => 'post', 'post_status' => 'trash', 'numberposts' => 1 ) );
	return $weg ? $weg[0] : null;
}

function ev_ophalen_uitvoeren() {
	$uit   = array( 'nieuw' => array(), 'bijgewerkt' => array(), 'fouten' => array() );
	ev_ophalen_banners();
	$index = ev_ophalen_json( 'index.json' );
	if ( null === $index ) {
		$uit['fouten'][] = 'index niet bereikbaar';
		update_option( 'ev_ophalen_laatst', array( 'tijd' => time(), 'uit' => $uit ), false );
		return $uit;
	}

	$beheerders = get_users( array( 'role' => 'administrator', 'number' => 1, 'orderby' => 'ID', 'fields' => 'ID' ) );
	$auteur     = $beheerders ? (int) $beheerders[0] : 0;
	$gedaan     = 0;

	foreach ( $index as $regel ) {
		if ( $gedaan >= 5 || ! is_array( $regel ) || empty( $regel['slug'] ) ) {
			continue;
		}
		$slug = (string) $regel['slug'];
		if ( ! preg_match( '/^[a-z0-9]+(-[a-z0-9]+)*$/', $slug ) || strlen( $slug ) > 80 ) {
			continue;
		}
		$versie   = isset( $regel['versie'] ) ? (int) $regel['versie'] : 1;
		$bestaand = ev_ophalen_bestaand( $slug );
		if ( $bestaand ) {
			// Alleen artikelen die deze plugin zelf heeft geplaatst en de artikelen die van de oude site zijn overgenomen, worden bijgewerkt. Wat in de prullenbak ligt, blijft daar.
			$huidige = (int) get_post_meta( $bestaand->ID, '_ev_versie', true );
			$van_oud = (bool) get_post_meta( $bestaand->ID, '_ev_oud_pad', true );
			if ( 'trash' === $bestaand->post_status || ( ! $huidige && ! $van_oud ) || $versie <= $huidige ) {
				continue;
			}
		}

		$a = ev_ophalen_json( 'artikelen/' . $slug . '.json' );
		if ( ! $a || empty( $a['titel'] ) || empty( $a['inhoud'] ) || empty( $a['categorie'] ) || ( isset( $a['slug'] ) && $a['slug'] !== $slug ) ) {
			$uit['fouten'][] = $slug . ': bestand ontbreekt of is onvolledig';
			continue;
		}
		$categorie = get_term_by( 'slug', sanitize_title( $a['categorie'] ), 'category' );
		if ( ! $categorie ) {
			$uit['fouten'][] = $slug . ': onbekende categorie';
			continue;
		}

		$bericht = array(
			'post_type'     => 'post',
			'post_title'    => sanitize_text_field( $a['titel'] ),
			'post_excerpt'  => sanitize_textarea_field( isset( $a['samenvatting'] ) ? $a['samenvatting'] : '' ),
			'post_content'  => wp_slash( wp_kses_post( (string) $a['inhoud'] ) ),
			'post_category' => array( (int) $categorie->term_id ),
		);
		$gedaan++;

		if ( $bestaand ) {
			$bericht['ID'] = $bestaand->ID;
			$id            = wp_update_post( $bericht, true );
			if ( ! is_wp_error( $id ) ) {
				update_post_meta( $id, '_ev_versie', $versie );
				$uit['bijgewerkt'][] = $slug;
			}
		} else {
			$bericht['post_name']   = $slug;
			$bericht['post_status'] = ( isset( $a['status'] ) && 'draft' === $a['status'] ) ? 'draft' : 'publish';
			$bericht['post_author'] = $auteur;
			$id                     = wp_insert_post( $bericht, true );
			if ( ! is_wp_error( $id ) ) {
				update_post_meta( $id, '_ev_versie', $versie );
				$uit['nieuw'][] = $slug;
			}
		}
		if ( is_wp_error( $id ) ) {
			$uit['fouten'][] = $slug . ': ' . $id->get_error_message();
		} elseif ( ! empty( $a['beeld'] ) && get_post_meta( $id, '_ev_beeld_bron', true ) !== $a['beeld'] ) {
			$fout = ev_ophalen_beeld( $id, (string) $a['beeld'], isset( $a['beeld_alt'] ) ? (string) $a['beeld_alt'] : '' );
			if ( $fout ) {
				$uit['fouten'][] = $slug . ': beeld niet geplaatst (' . $fout . ')';
			}
		}
	}

	update_option( 'ev_ophalen_laatst', array( 'tijd' => time(), 'uit' => $uit ), false );
	return $uit;
}

/* ---------- Banners van Daisycon (banners.json, elke nacht bijgewerkt door de robot) ---------- */

function ev_ophalen_banners() {
	$lijst = ev_ophalen_json( 'banners.json' );
	if ( null === $lijst ) {
		return; // Niet bereikbaar: de vorige lijst blijft staan.
	}
	$goed = array();
	foreach ( $lijst as $b ) {
		if ( ! is_array( $b ) || empty( $b['link'] ) || empty( $b['beeld'] ) ) {
			continue;
		}
		$link  = (string) $b['link'];
		$beeld = (string) $b['beeld'];
		$br    = isset( $b['breedte'] ) ? (int) $b['breedte'] : 0;
		$ho    = isset( $b['hoogte'] ) ? (int) $b['hoogte'] : 0;
		if ( ! preg_match( '#^https://[a-z0-9-]+(\.[a-z0-9-]+)+/c/\?[A-Za-z0-9=&%._~-]+$#', $link )
			|| ! preg_match( '#^https://static-dscn\.net/[A-Za-z0-9/?=&%._~-]+$#', $beeld )
			|| $br < 250 || $br > 1400 || $ho < 30 || $ho > 620 ) {
			continue;
		}
		$vorm = isset( $b['vorm'] ) ? (string) $b['vorm'] : '';
		if ( ! in_array( $vorm, array( 'breed', 'blok' ), true ) ) {
			$vorm = ( $br >= 600 && $br >= 3 * $ho ) ? 'breed' : ( ( $br <= 336 && $ho >= 200 && $ho <= 300 ) ? 'blok' : '' );
		}
		if ( '' === $vorm ) {
			continue;
		}
		$artikelen = array();
		if ( isset( $b['artikelen'] ) && is_array( $b['artikelen'] ) ) {
			foreach ( array_slice( $b['artikelen'], 0, 400, true ) as $slug => $score ) {
				$slug = sanitize_title( (string) $slug );
				if ( '' !== $slug ) {
					$artikelen[ $slug ] = max( 0, min( 99, (int) $score ) );
				}
			}
		}
		$goed[] = array(
			'vorm'      => $vorm,
			'link'      => $link,
			'beeld'     => $beeld,
			'breedte'   => $br,
			'hoogte'    => $ho,
			'programma' => sanitize_text_field( isset( $b['programma'] ) ? $b['programma'] : '' ),
			'gewicht'   => isset( $b['gewicht'] ) ? max( 1, min( 5, (int) $b['gewicht'] ) ) : 1,
			'artikelen' => $artikelen,
		);
		if ( count( $goed ) >= 40 ) {
			break;
		}
	}
	update_option( 'ev_banners', $goed, false );
}

// Eén banner per plek per dag, met "Advertentie" erboven. $vorm: 'breed' (homepage, artikel, lijsten) of 'blok' (zijbalk).
// Elke plek draait een eigen volgorde en krijgt een eigen sub-id (ws=), zodat Daisycon laat zien welke plek werkt.
// Leeg als er geen goedgekeurde banner van die vorm is.
function ev_daisycon_banner( $vorm = 'breed', $plek = 'homepage' ) {
	$lijst = get_option( 'ev_banners' );
	if ( ! is_array( $lijst ) ) {
		return '';
	}
	$passend = array();
	foreach ( $lijst as $b ) {
		$v = isset( $b['vorm'] ) ? $b['vorm'] : ( $b['breedte'] >= 600 ? 'breed' : '' );
		if ( $v === $vorm ) {
			$passend[] = $b;
		}
	}
	if ( ! $passend ) {
		return '';
	}
	$plek = preg_replace( '/[^a-z0-9-]/', '', strtolower( (string) $plek ) );
	$b    = ev_banner_kiezen( $passend, $plek );
	$link = preg_match( '/[?&]ws=/', $b['link'] ) ? preg_replace( '/([?&]ws=)[^&]*/', '${1}' . $plek, $b['link'] ) : $b['link'] . '&ws=' . $plek;
	$img  = '<a href="' . esc_url( $link ) . '" rel="sponsored nofollow noopener" target="_blank">'
		. '<img src="' . esc_url( $b['beeld'] ) . '" width="' . (int) $b['breedte'] . '" height="' . (int) $b['hoogte'] . '" alt="' . esc_attr( $b['programma'] ? 'Advertentie: ' . $b['programma'] : 'Advertentie' ) . '" loading="lazy" style="max-width:100%;height:auto;border:0;display:inline-block">'
		. '</a>';
	$label = '<span class="ev-klein" style="display:block;margin-bottom:6px">Advertentie</span>';
	if ( 'homepage' === $plek ) {
		return '<section class="ev-wrap ev-advertentie ev-advertentie--home" style="text-align:center">' . $label . $img . '</section>';
	}
	return '<div class="ev-advertentie ev-advertentie-' . esc_attr( $vorm ) . '" style="text-align:center;margin:32px 0">' . $label . $img . '</div>';
}

// Kiest een banner. In een artikel: de campagne die het best bij het onderwerp past (score uit banners.json; bij gelijke
// score per dag een andere). Anders, of als niets past: per dag een andere, waarbij campagnes met een hoger gewicht
// (meer opbrengst per klik, vanaf februari 2027) vaker aan de beurt komen.
function ev_banner_kiezen( $passend, $plek ) {
	$dag = (int) wp_date( 'z' ) + ( crc32( $plek ) % 97 );
	if ( is_singular( 'post' ) ) {
		$slug  = get_post_field( 'post_name', get_queried_object_id() );
		$beste = 0;
		$top   = array();
		foreach ( $passend as $b ) {
			$score = isset( $b['artikelen'][ $slug ] ) ? (int) $b['artikelen'][ $slug ] : 0;
			if ( $score > $beste ) {
				$beste = $score;
				$top   = array( $b );
			} elseif ( $score > 0 && $score === $beste ) {
				$top[] = $b;
			}
		}
		if ( $top ) {
			return $top[ $dag % count( $top ) ];
		}
	}
	$rij = array();
	foreach ( $passend as $b ) {
		$rij = array_merge( $rij, array_fill( 0, isset( $b['gewicht'] ) ? max( 1, (int) $b['gewicht'] ) : 1, $b ) );
	}
	return $rij[ $dag % count( $rij ) ];
}

// Minder witruimte rond de advertenties op de homepage: de advertentie zelf krap, en de secties ervoor en erna
// een kleinere afstand tot de advertentie.
add_action( 'wp_head', function () {
	echo '<style id="ev-advertentie-ruimte">'
		. '.ev-advertentie--home{padding-top:24px;padding-bottom:24px}'
		. '.ev-sectie:has(+.ev-advertentie--home),section:has(+.ev-advertentie--home)>.ev-sectie:last-child,section:has(+.ev-advertentie--home)>.ev-wrap:last-child>.ev-sectie:last-child{padding-bottom:24px}'
		. '.ev-advertentie--home+.ev-sectie,.ev-advertentie--home+section>.ev-sectie:first-child,.ev-advertentie--home+section>.ev-wrap:first-child.ev-sectie{padding-top:32px}'
		. '.ev-advertentie--home+.ev-advertentie--home{padding-top:0}'
		. '</style>' . "\n";
} );

// Rij met blokbanners van verschillende winkels (homepage). Toont alleen als er minstens één blokbanner is.
function ev_daisycon_banner_rij( $aantal = 3, $plek = 'homepage-rij' ) {
	$lijst = get_option( 'ev_banners' );
	if ( ! is_array( $lijst ) ) {
		return '';
	}
	$per_winkel = array();
	foreach ( $lijst as $b ) {
		if ( isset( $b['vorm'] ) && 'blok' === $b['vorm'] ) {
			$per_winkel[ $b['programma'] ][] = $b;
		}
	}
	if ( ! $per_winkel ) {
		return '';
	}
	$dag   = (int) wp_date( 'z' );
	$namen = array();
	foreach ( $per_winkel as $naam => $groep ) {
		$namen = array_merge( $namen, array_fill( 0, max( 1, (int) $groep[0]['gewicht'] ), $naam ) );
	}
	// Per dag een ander beginpunt; winkels met een hoger gewicht staan vaker in de rij en komen dus vaker vooraan.
	$namen = array_values( array_unique( array_merge( array_slice( $namen, $dag % count( $namen ) ), $namen ) ) );
	$uit   = '';
	for ( $i = 0; $i < min( $aantal, count( $namen ) ); $i++ ) {
		$groep = $per_winkel[ $namen[ $i ] ];
		$b     = $groep[ $dag % count( $groep ) ];
		$link  = preg_match( '/[?&]ws=/', $b['link'] ) ? preg_replace( '/([?&]ws=)[^&]*/', '${1}' . $plek, $b['link'] ) : $b['link'] . '&ws=' . $plek;
		$uit  .= '<a href="' . esc_url( $link ) . '" rel="sponsored nofollow noopener" target="_blank" style="display:block;text-align:center">'
			. '<img src="' . esc_url( $b['beeld'] ) . '" width="' . (int) $b['breedte'] . '" height="' . (int) $b['hoogte'] . '" alt="' . esc_attr( 'Advertentie: ' . $b['programma'] ) . '" loading="lazy" style="max-width:100%;height:auto;border:0;border-radius:12px"></a>';
	}
	return '<section class="ev-wrap ev-advertentie ev-advertentie--home">'
		. '<span class="ev-klein" style="display:block;margin-bottom:10px;text-align:center">Advertenties</span>'
		. '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:16px;align-items:center">' . $uit . '</div></section>';
}

/* ---------- Foto bovenaan het artikel: alleen van Pexels of Pixabay (wordt naar de eigen mediabibliotheek gehaald) ---------- */

function ev_ophalen_beeld( $post_id, $url, $alt ) {
	if ( ! preg_match( '#^https://images\.pexels\.com/photos/[0-9]+/[A-Za-z0-9_-]+\.(jpe?g|png)(\?[A-Za-z0-9=&%._-]*)?$#', $url )
		&& ! preg_match( '#^https://pixabay\.com/get/[A-Za-z0-9_-]+\.(jpe?g|png)$#', $url ) ) {
		return 'adres niet toegestaan';
	}
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$alt  = sanitize_text_field( $alt );
	$foto = media_sideload_image( $url, $post_id, $alt ? $alt : null, 'id' );
	if ( is_wp_error( $foto ) || ! $foto ) {
		return is_wp_error( $foto ) ? $foto->get_error_message() : 'ophalen mislukt';
	}
	if ( $alt ) {
		update_post_meta( $foto, '_wp_attachment_image_alt', $alt );
	}
	set_post_thumbnail( $post_id, $foto );
	update_post_meta( $post_id, '_ev_beeld_bron', $url );
	return '';
}

/* ---------- Weekmail: de server biedt het weekoverzicht aan, de site mailt het ---------- */

// De server bewaart een geheime sleutel; alleen de SHA-256-hash staat in de openbare map (rapport-sleutel.json).
// De ontvangers staan alleen in WordPress (Gereedschap > Artikelen ophalen), nooit in GitHub.
add_action( 'rest_api_init', function () {
	register_rest_route( 'energieverstand/v1', '/rapport', array(
		'methods'             => 'POST',
		'permission_callback' => '__return_true',
		'callback'            => 'ev_rapport_ontvangen',
	) );
} );

function ev_rapport_ontvangen( WP_REST_Request $verzoek ) {
	$token = (string) $verzoek->get_param( 'token' );
	$html  = (string) $verzoek->get_param( 'html' );
	$tekst = (string) $verzoek->get_param( 'tekst' );
	$titel = sanitize_text_field( (string) $verzoek->get_param( 'onderwerp' ) );
	if ( strlen( $token ) < 30 || strlen( $html ) > 200000 || strlen( $tekst ) > 100000 ) {
		return new WP_Error( 'ev_rapport', 'ongeldig', array( 'status' => 400 ) );
	}
	// Alleen foute pogingen tellen mee, zodat niemand met nep-verzoeken de echte weekmail kan blokkeren.
	$fout = (int) get_transient( 'ev_rapport_fout' );
	if ( $fout >= 20 ) {
		return new WP_Error( 'ev_rapport', 'te vaak geprobeerd', array( 'status' => 429 ) );
	}
	$sleutel = ev_ophalen_json( 'rapport-sleutel.json' );
	if ( ! $sleutel || empty( $sleutel['sha256'] ) || ! hash_equals( (string) $sleutel['sha256'], hash( 'sha256', $token ) ) ) {
		set_transient( 'ev_rapport_fout', $fout + 1, 10 * MINUTE_IN_SECONDS );
		return new WP_Error( 'ev_rapport', 'sleutel klopt niet', array( 'status' => 403 ) );
	}
	if ( get_transient( 'ev_rapport_verstuurd' ) ) {
		return array( 'status' => 'deze week al verstuurd' );
	}
	$ontvangers = array_filter( array_map( 'sanitize_email', array_map( 'trim', explode( ',', (string) get_option( 'ev_rapport_ontvangers', '' ) ) ) ), 'is_email' );
	if ( ! $ontvangers ) {
		update_option( 'ev_rapport_laatst', array( 'tijd' => time(), 'uitkomst' => 'geen ontvangers ingesteld' ), false );
		return new WP_Error( 'ev_rapport', 'geen ontvangers ingesteld', array( 'status' => 409 ) );
	}
	$domein  = wp_parse_url( home_url(), PHP_URL_HOST );
	$koppen  = array(
		'Content-Type: text/html; charset=UTF-8',
		'From: Redactie <info@' . preg_replace( '/^www\./', '', $domein ) . '>',
	);
	$inhoud  = wp_kses_post( $html );
	$gelukt  = true;
	foreach ( $ontvangers as $adres ) {
		$gelukt = wp_mail( $adres, $titel ? $titel : 'Weekoverzicht', $inhoud, $koppen ) && $gelukt;
	}
	update_option( 'ev_rapport_laatst', array( 'tijd' => time(), 'uitkomst' => $gelukt ? 'verstuurd naar ' . count( $ontvangers ) . ' ontvanger(s)' : 'versturen mislukt' ), false );
	if ( ! $gelukt ) {
		return new WP_Error( 'ev_rapport', 'versturen mislukt', array( 'status' => 500 ) );
	}
	set_transient( 'ev_rapport_verstuurd', 1, 5 * DAY_IN_SECONDS );
	return array( 'status' => 'verstuurd', 'aantal' => count( $ontvangers ) );
}

/* ---------- Onder Gereedschap: laatste resultaat en een knop ---------- */

add_action( 'admin_menu', function () {
	add_management_page( 'Artikelen ophalen', 'Artikelen ophalen', 'manage_options', 'ev-ophalen', function () {
		if ( isset( $_POST['ev_nu'] ) && check_admin_referer( 'ev_ophalen_nu' ) ) {
			ev_ophalen_uitvoeren();
		}
		$ev_proef = '';
		if ( isset( $_POST['ev_proef_aan'], $_POST['ev_proef_tekst'] ) && check_admin_referer( 'ev_rapport_proef' ) ) {
			$aan   = sanitize_email( wp_unslash( $_POST['ev_proef_aan'] ) );
			$ruw   = trim( (string) wp_unslash( $_POST['ev_proef_tekst'] ) );
			$tekst = sanitize_textarea_field( $ruw );
			if ( is_email( $aan ) && '' !== $tekst ) {
				$domein   = preg_replace( '/^www\./', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
				// Begint de tekst met een HTML-tag, dan wordt hij (gefilterd, net als de weekmail) als opgemaakte mail verstuurd.
				$html     = 0 === strpos( $ruw, '<' )
					? wp_kses_post( $ruw )
					: '<div style="font-family:Arial,sans-serif;font-size:14px;line-height:1.5;color:#222;max-width:720px">' . nl2br( esc_html( $tekst ) ) . '</div>';
				$gelukt   = wp_mail( $aan, 'Weekoverzicht (proef)', $html, array( 'Content-Type: text/html; charset=UTF-8', 'From: Redactie <info@' . $domein . '>' ) );
				$ev_proef = $gelukt ? 'Proefmail verstuurd naar ' . $aan . '.' : 'Versturen mislukt (wp_mail gaf een fout).';
			} else {
				$ev_proef = 'Vul een geldig adres en een tekst in.';
			}
		}
		if ( isset( $_POST['ev_ontvangers'] ) && check_admin_referer( 'ev_rapport_ontvangers' ) ) {
			$lijst = array_filter( array_map( 'sanitize_email', array_map( 'trim', explode( ',', wp_unslash( $_POST['ev_ontvangers'] ) ) ) ), 'is_email' );
			update_option( 'ev_rapport_ontvangers', implode( ', ', $lijst ), false );
		}
		$laatst = get_option( 'ev_ophalen_laatst' );
		echo '<div class="wrap"><h1>Artikelen ophalen</h1><p>Bron: <code>' . esc_html( EV_BRON_BASIS ) . '</code></p>';
		if ( $laatst ) {
			echo '<p>Laatst gekeken: ' . esc_html( wp_date( 'j-n-Y H:i', $laatst['tijd'] ) ) . '</p><ul style="list-style:disc;padding-left:20px">';
			echo '<li>Nieuw: ' . esc_html( $laatst['uit']['nieuw'] ? implode( ', ', $laatst['uit']['nieuw'] ) : 'geen' ) . '</li>';
			echo '<li>Bijgewerkt: ' . esc_html( $laatst['uit']['bijgewerkt'] ? implode( ', ', $laatst['uit']['bijgewerkt'] ) : 'geen' ) . '</li>';
			echo '<li>Fouten: ' . esc_html( $laatst['uit']['fouten'] ? implode( '; ', $laatst['uit']['fouten'] ) : 'geen' ) . '</li></ul>';
		} else {
			echo '<p>Er is nog niet gekeken.</p>';
		}
		echo '<form method="post">';
		wp_nonce_field( 'ev_ophalen_nu' );
		echo '<p><button class="button button-primary" name="ev_nu" value="1">Nu ophalen</button></p></form>';
		$rap = get_option( 'ev_rapport_laatst' );
		echo '<h2>Weekmail</h2><p>Elke maandag om 8:00 stuurt de server het weekoverzicht van alle sites; deze site mailt het naar de adressen hieronder (gescheiden door komma\'s).</p>';
		echo '<form method="post">';
		wp_nonce_field( 'ev_rapport_ontvangers' );
		echo '<p><input type="text" class="regular-text" style="width:480px" name="ev_ontvangers" value="' . esc_attr( get_option( 'ev_rapport_ontvangers', '' ) ) . '"> ';
		echo '<button class="button">Bewaren</button></p></form>';
		echo '<p>Laatste weekmail: ' . ( $rap ? esc_html( wp_date( 'j-n-Y H:i', $rap['tijd'] ) . ', ' . $rap['uitkomst'] ) : 'nog niet' ) . '</p>';
		echo '<h2>Proefmail</h2><p>Stuurt een tekst via de mail van deze site naar één adres, om te testen of de weekmail aankomt.</p>';
		if ( $ev_proef ) {
			echo '<div class="notice notice-info"><p>' . esc_html( $ev_proef ) . '</p></div>';
		}
		echo '<form method="post">';
		wp_nonce_field( 'ev_rapport_proef' );
		echo '<p><input type="email" class="regular-text" name="ev_proef_aan" placeholder="adres"></p>';
		echo '<p><textarea name="ev_proef_tekst" rows="12" style="width:100%;max-width:720px"></textarea></p>';
		echo '<p><button class="button">Proefmail sturen</button></p></form></div>';
	} );
} );

/* ---------- De beheerder blijft buiten beeld ---------- */

// Geen gebruikers in de sitemap.
add_filter( 'wp_sitemaps_add_provider', function ( $aanbieder, $naam ) {
	return 'users' === $naam ? false : $aanbieder;
}, 10, 2 );

// Geen auteurspagina's: die gaan naar de homepage.
add_action( 'template_redirect', function () {
	if ( is_author() || isset( $_GET['author'] ) ) {
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
}, 1 );

// De gebruikerslijst is alleen voor wie is ingelogd.
add_filter( 'rest_endpoints', function ( $eindpunten ) {
	if ( ! is_user_logged_in() ) {
		unset( $eindpunten['/wp/v2/users'], $eindpunten['/wp/v2/users/(?P<id>[\\d]+)'] );
	}
	return $eindpunten;
} );

// Geen auteursnaam in de feed en in oEmbed.
add_filter( 'the_author', function ( $naam ) {
	return is_feed() ? get_bloginfo( 'name' ) : $naam;
} );
add_filter( 'oembed_response_data', function ( $gegevens ) {
	unset( $gegevens['author_name'], $gegevens['author_url'] );
	return $gegevens;
} );
