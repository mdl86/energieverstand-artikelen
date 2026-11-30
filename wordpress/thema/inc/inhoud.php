<?php
/**
 * Blokpatronen en de startinhoud die bij het activeren wordt aangemaakt.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- Bouwstenen voor blok-opmaak ---------- */

function ev_b_p( $tekst, $klasse = '' ) {
	if ( $klasse ) {
		return '<!-- wp:paragraph {"className":"' . $klasse . '"} -->' . "\n" . '<p class="' . $klasse . '">' . $tekst . '</p>' . "\n" . '<!-- /wp:paragraph -->' . "\n\n";
	}
	return "<!-- wp:paragraph -->\n<p>" . $tekst . "</p>\n<!-- /wp:paragraph -->\n\n";
}

function ev_b_h2( $tekst, $anker = '' ) {
	if ( $anker ) {
		return '<!-- wp:heading {"anchor":"' . $anker . '"} -->' . "\n" . '<h2 class="wp-block-heading" id="' . $anker . '">' . $tekst . "</h2>\n<!-- /wp:heading -->\n\n";
	}
	return "<!-- wp:heading -->\n" . '<h2 class="wp-block-heading">' . $tekst . "</h2>\n<!-- /wp:heading -->\n\n";
}

function ev_b_lijst( $punten, $genummerd = false ) {
	$tag = $genummerd ? 'ol' : 'ul';
	$uit = $genummerd ? '<!-- wp:list {"ordered":true} -->' : '<!-- wp:list -->';
	$uit .= "\n<" . $tag . ' class="wp-block-list">';
	foreach ( $punten as $punt ) {
		$uit .= "<!-- wp:list-item -->\n<li>" . $punt . "</li>\n<!-- /wp:list-item -->\n\n";
	}
	return rtrim( $uit ) . '</' . $tag . ">\n<!-- /wp:list -->\n\n";
}

function ev_b_groep( $klasse, $binnen ) {
	return '<!-- wp:group {"className":"' . $klasse . '"} -->' . "\n" . '<div class="wp-block-group ' . $klasse . '">' . rtrim( $binnen ) . "</div>\n<!-- /wp:group -->\n\n";
}

function ev_b_html( $html ) {
	return "<!-- wp:html -->\n" . $html . "\n<!-- /wp:html -->\n\n";
}

function ev_b_tabel( $kop, $rijen, $klasse = '', $bijschrift = '' ) {
	$uit  = $klasse ? '<!-- wp:table {"className":"' . $klasse . '"} -->' : '<!-- wp:table -->';
	$uit .= "\n" . '<figure class="wp-block-table' . ( $klasse ? ' ' . $klasse : '' ) . '"><table class="has-fixed-layout"><thead><tr>';
	foreach ( $kop as $cel ) {
		$uit .= '<th>' . $cel . '</th>';
	}
	$uit .= '</tr></thead><tbody>';
	foreach ( $rijen as $rij ) {
		$uit .= '<tr>';
		foreach ( $rij as $cel ) {
			$uit .= '<td>' . $cel . '</td>';
		}
		$uit .= '</tr>';
	}
	$uit .= '</tbody></table>';
	if ( $bijschrift ) {
		$uit .= '<figcaption class="wp-element-caption">' . $bijschrift . '</figcaption>';
	}
	return $uit . "</figure>\n<!-- /wp:table -->\n\n";
}

function ev_b_vraag( $vraag, $antwoord ) {
	return "<!-- wp:details -->\n" . '<details class="wp-block-details"><summary>' . $vraag . '</summary>' . rtrim( ev_b_p( $antwoord ) ) . "</details>\n<!-- /wp:details -->\n\n";
}

/* ---------- Onderdelen ---------- */

function ev_deel_stappen() {
	return ev_b_html( '<div class="ev-stappen">
<div class="ev-stapkaart">
<p class="ev-stapkaart__titel">Overdag: laden</p>
<ol>
<li>Je zonnepanelen wekken stroom op.</li>
<li>Je huis gebruikt eerst wat het nodig heeft.</li>
<li class="is-kern">Wat over is, gaat de batterij in.</li>
</ol>
</div>
<div class="ev-stapkaart ev-stapkaart--avond">
<p class="ev-stapkaart__titel">\'s Avonds: gebruiken</p>
<ol>
<li>Je panelen leveren niets meer.</li>
<li class="is-kern">Je huis gebruikt stroom uit de batterij.</li>
<li>Is de batterij leeg, dan komt de rest van het stroomnet.</li>
</ol>
</div>
</div>' );
}

function ev_deel_past() {
	return ev_b_html( '<div class="ev-past">
<div class="ev-past__goed">
<p class="ev-past__kop">Past goed als</p>
<p>je zonnepanelen hebt, overdag weinig thuis bent en geen grote verbouwing aan de meterkast wilt.</p>
</div>
<div class="ev-past__minder">
<p class="ev-past__kop">Past minder als</p>
<p>je geen panelen hebt, veel stroom tegelijk nodig hebt of je hele verbruik wilt opvangen.</p>
</div>
</div>' );
}

function ev_deel_product() {
	$beeld = get_template_directory_uri() . '/assets/img/batterij-unit.svg';
	return ev_b_html( '<div class="ev-product">
<img class="ev-product__beeld" src="' . esc_url( $beeld ) . '" alt="Illustratie van een stekkerbatterij; geen afbeelding van het product zelf" width="140" height="140">
<div class="ev-product__tekst">
<span class="ev-label">Laagste prijs per kWh</span>
<span class="ev-product__naam">Marstek Venus E 3.0</span>
<span class="ev-product__specs">5,12 kWh · 800 watt via het stopcontact, tot 2.500 watt op een eigen groep · 10 jaar garantie · noodstroom. Niet door ons getest; gegevens van de verkoper.</span>
<div class="ev-product__actie">
<a class="ev-knop ev-koop" href="https://www.123accu.nl/">Bekijk prijs bij 123accu</a>
<span class="ev-klein">€ 1.099 bij 123accu, gecheckt op 29 november 2026</span>
</div>
</div>
</div>' );
}

function ev_deel_modellen() {
	return ev_b_html( '<ul class="ev-modellen">
<li><strong>Zendure SolarFlow 2400 AC</strong><span>2,88 kWh · vanaf € 969</span></li>
<li><strong>EcoFlow Stream Ultra X</strong><span>3,84 kWh · richtprijs € 1.300</span></li>
<li><strong>Anker SOLIX Solarbank 3 E2700 Pro</strong><span>2,69 kWh · vanaf € 1.199</span></li>
</ul>' );
}

function ev_deel_kort( $punten ) {
	return ev_b_groep( 'ev-kort', ev_b_p( 'In het kort', 'ev-kort__titel' ) . ev_b_lijst( $punten ) );
}

function ev_deel_vergelijking() {
	return ev_b_tabel(
		array( 'Merk en model', 'Capaciteit', 'Prijs vanaf', 'Prijs per kWh', 'Opvallend' ),
		array(
			array( 'Zendure SolarFlow 2400 AC', '2,88 kWh', '€ 969', '€ 336', 'Uit te breiden tot 17,28 kWh' ),
			array( 'Anker SOLIX Solarbank 3 E2700 Pro', '2,69 kWh', '€ 1.199', '€ 446', '10 jaar garantie, tot 16,1 kWh' ),
			array( 'EcoFlow Stream Ultra X', '3,84 kWh', '€ 1.300*', '€ 339', 'Uit te breiden tot 23 kWh' ),
			array( 'Marstek Venus E 3.0', '5,12 kWh', '€ 1.099', '€ 215', 'Laagste prijs per kWh van deze vier' ),
		),
		'ev-vergelijk',
		'Prijzen voor één unit; de prijs per kWh is die prijs gedeeld door de capaciteit. Gecheckt op 29 november 2026 bij de fabrikant of een Nederlandse winkel. * Richtprijs van Test Aankoop (België).'
	);
}

function ev_patronen() {
	return array(
		'in-het-kort'  => array( 'In het kort', ev_deel_kort( array( 'Eerste punt.', 'Tweede punt.', 'Derde punt.' ) ) ),
		'stappen'      => array( 'Twee kaarten met stappen (overdag en avond)', ev_deel_stappen() ),
		'past-wel-niet' => array( 'Past goed als / past minder als', ev_deel_past() ),
		'product'      => array( 'Productkaart met koopknop', ev_deel_product() ),
		'modellen'     => array( 'Lijst met andere modellen', ev_deel_modellen() ),
		'vergelijking' => array( 'Vergelijkingstabel', ev_deel_vergelijking() ),
		'vraag'        => array( 'Veelgestelde vraag', ev_b_vraag( 'De vraag', 'Het antwoord.' ) ),
		'bronnen'      => array( 'Bronnen', ev_b_groep( 'ev-bronnen', ev_b_p( 'Bronnen', 'ev-bronnen__titel' ) . ev_b_lijst( array( '<a href="https://www.rijksoverheid.nl/">Naam van de bron</a>' ), true ) . ev_b_p( 'Alle bronnen geraadpleegd op [datum].' ) ) ),
	);
}

/* ---------- Startinhoud ---------- */

function ev_start_artikel() {
	$i  = ev_deel_kort( array(
		'Een stekkerbatterij slaat stroom op die je zonnepanelen overdag over hebben, en geeft die \'s avonds terug.',
		'Je sluit hem zelf aan. Er komt geen installateur aan te pas.',
		'Hij is kleiner dan een vaste thuisbatterij. Of dat genoeg is, hangt af van je verbruik.',
		'Fabrikanten begrenzen de levering via het stopcontact op 800 watt. Wie meer wil, heeft een eigen groep in de meterkast nodig.',
		'Een batterij van 0,8 kW of meer moet je registreren via energieleveren.nl.',
	) );
	$i .= ev_b_h2( 'Hoe werkt een stekkerbatterij?' );
	$i .= ev_b_p( 'Een stekkerbatterij is een accu met een omvormer in één kast. Je steekt de stekker in een stopcontact en koppelt hem aan een meter die je verbruik bijhoudt. Wekken je panelen meer op dan je gebruikt, dan laadt de batterij. Gebruik je meer dan je opwekt, dan levert hij terug aan je huis.' );
	$i .= ev_deel_stappen();
	$i .= ev_b_p( 'Wat je nodig hebt: een vrij stopcontact op een geschikte groep, een slimme meter met een P1-meter of een losse meetmodule, en wifi voor de app. Bij Zendure is zo\'n meter verplicht; bij de Marstek Venus E 3.0 zit hij bij sommige winkels in de doos.' );
	$i .= ev_b_p( 'De brandweer raadt aan de batterij niet in een vluchtroute te zetten, de warmte weg te laten kunnen, niets brandbaars ernaast te leggen en een rookmelder op te hangen. Sluit nooit twee batterijen via een stekkerdoos op één stopcontact aan.' );
	$i .= ev_b_h2( 'Voor wie loont het?' );
	$i .= ev_b_p( 'Dat hangt af van drie dingen: hoeveel stroom je overdag over hebt, hoeveel je \'s avonds gebruikt en wat je voor teruggeleverde stroom krijgt of betaalt. Nu salderen per 1 januari 2027 stopt, wordt zelf gebruiken van je eigen stroom belangrijker.' );
	$i .= ev_deel_past();
	$i .= ev_b_h2( 'Stekkerbatterij of vaste thuisbatterij' );
	$i .= ev_b_tabel(
		array( 'Kenmerk', 'Met stekker', 'Vast geïnstalleerd' ),
		array(
			array( 'Installatie', 'Zelf aansluiten', 'Door een installateur' ),
			array( 'Capaciteit', '2,7 tot 5,1 kWh per unit, uit te breiden', 'Op maat; vuistregel 4 tot 6 kWh bij 4 kWp panelen' ),
			array( 'Prijs', 'Ongeveer € 970 tot € 1.300 per unit', 'Gemiddeld € 4.000 tot € 6.000, met installatie en btw' ),
			array( 'Vermogen', '800 watt via het stopcontact', 'Hoger, afhankelijk van het systeem' ),
			array( 'Meenemen bij verhuizen', 'Ja', 'Lastig' ),
		)
	);
	$i .= ev_b_h2( 'Welke modellen zijn er?' );
	$i .= ev_deel_product();
	$i .= ev_b_p( '<strong>Drie andere modellen</strong>' );
	$i .= ev_deel_modellen();
	$i .= ev_b_h2( 'Veelgestelde vragen' );
	$i .= ev_b_vraag( 'Mag een batterij zomaar in het stopcontact?', 'Er is in Nederland geen wettelijke grens voor het vermogen. Fabrikanten begrenzen stekkerbatterijen zelf op 800 watt. De norm voor installateurs, NEN 1010, staat terugleveren via een stopcontact niet toe, maar geldt niet voor consumenten. Er komt mogelijk nog regelgeving.' );
	$i .= ev_b_vraag( 'Werkt hij ook als de stroom uitvalt?', 'Alleen als het model een noodstroomfunctie heeft. Dat is niet standaard. De Zendure SolarFlow 2400 AC en de Marstek Venus E 3.0 hebben een aansluiting die blijft werken zonder net.' );
	$i .= ev_b_vraag( 'Kan ik later uitbreiden?', 'Bij de meeste modellen wel. De Zendure SolarFlow 2400 AC gaat tot 17,28 kWh, de Anker SOLIX Solarbank 3 E2700 Pro tot 16,1 kWh en de EcoFlow Stream Ultra X tot 23 kWh.' );
	$i .= ev_b_groep( 'ev-bronnen', ev_b_p( 'Bronnen', 'ev-bronnen__titel' ) . ev_b_lijst( array(
		'<a href="https://www.rijksoverheid.nl/onderwerpen/energie-thuis/salderingsregeling">Rijksoverheid – Salderingsregeling</a>',
		'<a href="https://www.rvo.nl/onderwerpen/netcongestie/registreer-uw-batterijsysteem">RVO – Registreer uw batterijsysteem</a>',
		'<a href="https://www.consumentenbond.nl/zonnepanelen/thuisbatterij">Consumentenbond – Thuisbatterij</a>',
		'<a href="https://nos.nl/l/2609352">NOS – Brandweer bezorgd over onveilig gebruik van stekkerbatterij</a>',
		'<a href="https://www.zonneplan.nl/thuisbatterij/thuisbatterij-met-stekker/wet-en-regelgeving">Zonneplan – Wet- en regelgeving thuisbatterij met stekker</a> (verkoper van thuisbatterijen)',
		'Productpagina\'s van Zendure, Anker SOLIX, 123accu en Test Aankoop',
	), true ) . ev_b_p( 'Alle bronnen geraadpleegd op 29 november 2026.' ) );
	return $i;
}

function ev_start_werkwijze() {
	$i  = ev_b_h2( 'Hoe we schrijven', 'schrijven' );
	$i .= ev_b_p( 'Elk artikel wordt nagekeken voordat het online gaat. Bij elk cijfer en elke regel hoort een bron, en die staat onder het artikel.' );
	$i .= ev_b_p( 'Bovenaan elk artikel staat wanneer het voor het laatst is bijgewerkt. Prijzen en regels veranderen, dus die datum is belangrijker dan de datum van publicatie.' );
	$i .= ev_b_h2( 'Hoe we vergelijken', 'vergelijken' );
	$i .= ev_b_p( 'We vergelijken op de gegevens van de fabrikant en op prijzen bij winkels, met de datum waarop we de prijs hebben gecheckt. De prijs per kWh is de prijs gedeeld door de opslagcapaciteit.' );
	$i .= ev_b_p( 'We testen de producten niet zelf. Waar een onafhankelijke test bestaat, noemen we die. De volgorde in een vergelijking hangt niet af van wat een winkel ons betaalt.' );
	$i .= ev_b_h2( 'Hoe we verdienen', 'verdienen' );
	$i .= ev_b_p( 'Bij sommige koopknoppen krijgen wij een vergoeding van de winkel als je daar iets koopt. Jij betaalt daardoor niet meer. Bij artikelen met zulke links staat dat bovenaan.' );
	$i .= ev_b_p( 'Niemand kan een plek in een vergelijking of een positief oordeel kopen.' );
	$i .= ev_b_h2( 'Fout melden', 'fout-melden' );
	$i .= ev_b_p( 'Klopt er iets niet? Mail naar [ev_email] met de pagina en wat er fout is. We passen het aan.' );
	$i .= ev_b_h2( 'Contact', 'contact' );
	$i .= ev_b_p( 'Mail naar [ev_email].' );
	$i .= ev_b_p( 'Energieverstand is een onafhankelijke uitlegsite over energie in huis. Voor vragen of opmerkingen over de site kun je altijd mailen.' );
	return $i;
}

function ev_start_home() {
	return ev_b_h2( 'Stekkerbatterijen vergeleken', 'vergelijken' )
		. ev_b_p( 'We vergelijken op specificaties van de fabrikant en vermelden het als we een product niet zelf hebben getest.' )
		. ev_deel_vergelijking();
}

/**
 * Regelt bij het activeren alles wat nodig is: adressen, taal, onderwerpen, twee pagina's en één conceptartikel.
 * Draait één keer en overschrijft niets wat al bestaat.
 */
add_action( 'after_switch_theme', function () {
	if ( get_option( 'ev_inhoud_gemaakt' ) ) {
		return;
	}
	update_option( 'ev_inhoud_gemaakt', 1 );

	// Nette adressen (/titel-van-artikel/) als er nog niets is ingesteld.
	if ( ! get_option( 'permalink_structure' ) ) {
		global $wp_rewrite;
		$wp_rewrite->set_permalink_structure( '/%postname%/' );
		flush_rewrite_rules();
	}

	// Sitetaal op Nederlands als die nog op de Engelse standaard staat. Lukt het ophalen van het taalpakket niet, dan blijft alles zoals het was.
	if ( 'en_US' === get_locale() && current_user_can( 'install_languages' ) ) {
		require_once ABSPATH . 'wp-admin/includes/translation-install.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		$taal = wp_download_language_pack( 'nl_NL' );
		if ( $taal ) {
			update_option( 'WPLANG', 'nl_NL' );
		}
	}

	// De voorbeeldinhoud van WordPress gaat naar de prullenbak (terug te zetten), alleen als die nooit is aangepast.
	foreach ( array( array( 'hello-world', 'post' ), array( 'hallo-wereld', 'post' ), array( 'sample-page', 'page' ), array( 'voorbeeld-pagina', 'page' ) ) as $voorbeeld ) {
		$oud = get_page_by_path( $voorbeeld[0], OBJECT, $voorbeeld[1] );
		if ( $oud && $oud->post_date === $oud->post_modified ) {
			wp_trash_post( $oud->ID );
		}
	}

	$onderwerpen = array(
		'thuisbatterij'   => array( 'Thuisbatterij', 'Vaste opslag bij je zonnepanelen: kosten, capaciteit en terugverdienen.' ),
		'stekkerbatterij' => array( 'Stekkerbatterij', 'Opslag die je zelf aansluit: voor wie het past en waar je op let.' ),
		'laadpaal'        => array( 'Laadpaal', 'Thuis laden: soorten laadpalen, installatie en slim laden.' ),
		'regels-en-geld'  => array( 'Regels en geld', 'Salderen, btw, subsidies en energiecontracten in gewone taal.' ),
	);
	$cat_ids = array();
	foreach ( $onderwerpen as $slug => $gegevens ) {
		$bestaand = get_term_by( 'slug', $slug, 'category' );
		if ( $bestaand ) {
			$cat_ids[ $slug ] = (int) $bestaand->term_id;
			continue;
		}
		$nieuw = wp_insert_term( $gegevens[0], 'category', array( 'slug' => $slug, 'description' => $gegevens[1] ) );
		if ( ! is_wp_error( $nieuw ) ) {
			$cat_ids[ $slug ] = (int) $nieuw['term_id'];
		}
	}

	if ( ! get_page_by_path( 'hoe-wij-werken' ) ) {
		wp_insert_post( array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => 'Hoe wij werken',
			'post_name'    => 'hoe-wij-werken',
			'post_excerpt' => 'Wat je op Energieverstand leest, hoe we vergelijken en waar we aan verdienen.',
			'post_content' => ev_start_werkwijze(),
		) );
	}

	if ( 'page' !== get_option( 'show_on_front' ) ) {
		$home = wp_insert_post( array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => 'Home',
			'post_name'    => 'home',
			'post_content' => ev_start_home(),
		) );
		if ( $home && ! is_wp_error( $home ) ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $home );
		}
	}

	if ( ! get_page_by_path( 'thuisbatterij-met-stekker', OBJECT, 'post' ) ) {
		wp_insert_post( array(
			'post_type'     => 'post',
			'post_status'   => 'draft',
			'post_title'    => 'Thuisbatterij met stekker: wat is het en voor wie loont het?',
			'post_name'     => 'thuisbatterij-met-stekker',
			'post_excerpt'  => 'Een stekkerbatterij sluit je zelf aan op een stopcontact. Dit artikel legt uit hoe dat werkt, wat je ervoor nodig hebt en wanneer een vaste thuisbatterij beter past.',
			'post_content'  => ev_start_artikel(),
			'post_category' => isset( $cat_ids['stekkerbatterij'] ) ? array( $cat_ids['stekkerbatterij'] ) : array(),
		) );
	}
} );
