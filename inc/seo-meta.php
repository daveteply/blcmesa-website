<?php
/**
 * SEO Meta Descriptions, Social Sharing Tags, and Church Structured Data
 * Bethlehem Lutheran Church (blcmesa.org)
 *
 * Outputs concise, page-specific <meta name="description"> tags, Open Graph
 * and Twitter/X social card metadata, light/dark <meta name="theme-color">,
 * theme favicon suite and web app manifest, non-singular canonical links, and
 * Schema.org Church JSON-LD structured data. Automatically defers to dedicated
 * SEO plugins if one is installed.
 *
 * @package blcmesa
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Checks whether a dedicated SEO plugin is active to prevent duplicate tags.
 *
 * @return bool
 */
function blcmesa_has_seo_plugin() {
	return defined( 'WPSEO_VERSION' )
		|| defined( 'RANK_MATH_VERSION' )
		|| defined( 'AIOSEO_VERSION' )
		|| defined( 'THE_SEO_FRAMEWORK_VERSION' )
		|| defined( 'SEOPRESS_VERSION' );
}

/**
 * Determines whether theme-managed SEO metadata should be rendered.
 *
 * @return bool
 */
function blcmesa_should_render_seo_meta() {
	return (bool) apply_filters( 'blcmesa_enable_seo_meta', ! blcmesa_has_seo_plugin() );
}

/**
 * Returns curated, concise (~125–155 char) meta descriptions for core site pages.
 *
 * @return array<string, string>
 */
function blcmesa_get_page_descriptions() {
	return array(
		'front_page'     => 'Bethlehem Lutheran Church (ELCA) in Mesa, AZ. Join us Sundays at 9:00 AM for welcoming worship, open communion, and community ministry. All are welcome.',
		'about'          => 'Meet Pastor Brian Weinberger, our leaders, and church history since 1986. Learn what to expect visiting Bethlehem Lutheran Church (ELCA) in Mesa, AZ.',
		'ministries'     => "Explore ministries at Bethlehem Lutheran Church in Mesa: Bible study, music, Noah's Ark Preschool, Stephen Ministry, Harvest of Hope Garden, and outreach.",
		'sermons'        => 'Watch weekly Sunday worship services and sermons from Bethlehem Lutheran Church in Mesa, AZ. Join in-person Sundays at 9:00 AM or stream online via Vimeo.',
		'prayers-we-use' => "Read the Apostles' Creed, Lord's Prayer, Aaronic Benediction, and practical prayer guidance shared in Sunday worship at Bethlehem Lutheran Church in Mesa.",
		'events'         => 'Stay up to date with upcoming worship services, fellowship gatherings, Bible studies, and community events at Bethlehem Lutheran Church in Mesa, AZ.',
		'giving'         => 'Support the ministries of Bethlehem Lutheran Church in Mesa, AZ with secure Vanco online giving, in-person offerings, mail, or bank bill pay.',
		'contact'        => 'Contact Bethlehem Lutheran Church in Mesa, AZ at 2745 N. 32nd St. or (480) 832-0462. View office hours, campus directions, and message our staff online.',
		'privacy-policy' => 'Read the Bethlehem Lutheran Church website privacy policy detailing how we handle contact form messages and protect visitor privacy at blcmesa.org.',
		'terms'          => 'Review the Terms of Use for the Bethlehem Lutheran Church (blcmesa.org) website, online worship resources, and community links.',
	);
}

/**
 * Cleans and trims text to a concise, word-boundary-safe meta description.
 *
 * @param string $text       Raw text or HTML content.
 * @param int    $max_length Maximum character length (default 155).
 * @return string
 */
function blcmesa_truncate_description( $text, $max_length = 155 ) {
	if ( '' === $text ) {
		return '';
	}

	// Remove Gutenberg block comments, shortcodes, and HTML markup.
	$clean = preg_replace( '/<!--.*?-->/s', ' ', (string) $text );
	$clean = strip_shortcodes( (string) $clean );
	$clean = wp_strip_all_tags( $clean, true );
	$clean = html_entity_decode( $clean, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$clean = trim( (string) preg_replace( '/\s+/', ' ', $clean ) );

	if ( '' === $clean ) {
		return '';
	}

	$length_fn = function_exists( 'mb_strlen' ) ? 'mb_strlen' : 'strlen';
	$substr_fn = function_exists( 'mb_substr' ) ? 'mb_substr' : 'substr';

	if ( $length_fn( $clean ) <= $max_length ) {
		return $clean;
	}

	$trimmed = $substr_fn( $clean, 0, $max_length - 1 );
	$trimmed = preg_replace( '/\s+\S*$/u', '', $trimmed );
	$trimmed = rtrim( (string) $trimmed, " \t\n\r\0\x0B.,;:-" );

	return $trimmed . '…';
}

/**
 * Resolves the concise meta description for the current view.
 *
 * Priority:
 * 1. Manual post/page excerpt (lets staff customize descriptions in the editor).
 * 2. Curated core page description (front page and known page slugs).
 * 3. Auto-generated clean excerpt from singular post/page content.
 * 4. Taxonomy/archive/search/404-specific description.
 * 5. Site-wide default church description.
 *
 * @return string
 */
function blcmesa_get_meta_description() {
	$descriptions = blcmesa_get_page_descriptions();
	$default_desc = $descriptions['front_page'];
	$description  = '';

	if ( is_front_page() ) {
		$front_post = get_queried_object();
		if ( $front_post instanceof WP_Post && has_excerpt( $front_post ) ) {
			$description = blcmesa_truncate_description( get_the_excerpt( $front_post ) );
		}
		if ( '' === $description ) {
			$description = $descriptions['front_page'];
		}
	} elseif ( is_singular() ) {
		$post = get_queried_object();

		if ( $post instanceof WP_Post ) {
			if ( has_excerpt( $post ) ) {
				$description = blcmesa_truncate_description( get_the_excerpt( $post ) );
			} elseif ( 'page' === $post->post_type && isset( $descriptions[ $post->post_name ] ) ) {
				$description = $descriptions[ $post->post_name ];
			} elseif ( ! empty( $post->post_content ) ) {
				$description = blcmesa_truncate_description( $post->post_content );
			}
		}
	} elseif ( is_home() ) {
		$posts_page_id = (int) get_option( 'page_for_posts' );
		if ( $posts_page_id > 0 && has_excerpt( $posts_page_id ) ) {
			$description = blcmesa_truncate_description( get_the_excerpt( $posts_page_id ) );
		} else {
			$description = 'Read weekly sermons, parish updates, and community stories from Bethlehem Lutheran Church (ELCA) in Mesa, Arizona.';
		}
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$term_desc = term_description();
		if ( ! empty( $term_desc ) ) {
			$description = blcmesa_truncate_description( $term_desc );
		} else {
			$term_name   = single_term_title( '', false );
			$description = sprintf(
				'Browse %s posts and resources from Bethlehem Lutheran Church (ELCA) in Mesa, Arizona.',
				$term_name
			);
		}
	} elseif ( is_search() ) {
		$description = sprintf(
			'Search results for "%s" at Bethlehem Lutheran Church in Mesa, Arizona.',
			get_search_query()
		);
	} elseif ( is_404() ) {
		$description = 'The page you are looking for could not be found. Explore worship times, sermons, and ministries at Bethlehem Lutheran Church in Mesa, AZ.';
	} elseif ( is_archive() ) {
		$archive_title = wp_strip_all_tags( get_the_archive_title() );
		$description   = sprintf(
			'Explore %s from Bethlehem Lutheran Church (ELCA) in Mesa, Arizona.',
			$archive_title
		);
	}

	if ( '' === $description ) {
		$tagline = trim( (string) get_bloginfo( 'description' ) );
		if ( '' !== $tagline && 'Just another WordPress site' !== $tagline ) {
			$description = blcmesa_truncate_description( $tagline );
		} else {
			$description = $default_desc;
		}
	}

	return (string) apply_filters( 'blcmesa_meta_description', $description );
}

/**
 * Resolves the canonical URL for the current view.
 *
 * @return string
 */
function blcmesa_get_canonical_url() {
	if ( is_front_page() ) {
		return home_url( '/' );
	}

	if ( is_singular() ) {
		$canonical = wp_get_canonical_url();
		if ( $canonical ) {
			return $canonical;
		}
		return (string) get_permalink();
	}

	if ( is_home() ) {
		$posts_page_id = (int) get_option( 'page_for_posts' );
		return $posts_page_id > 0 ? (string) get_permalink( $posts_page_id ) : home_url( '/' );
	}

	if ( is_category() || is_tag() || is_tax() ) {
		$term_link = get_term_link( get_queried_object() );
		if ( ! is_wp_error( $term_link ) ) {
			return (string) $term_link;
		}
	}

	global $wp;
	if ( isset( $wp->request ) ) {
		return home_url( '/' . ltrim( (string) $wp->request, '/' ) . ( '' !== $wp->request ? '/' : '' ) );
	}

	return home_url( '/' );
}

/**
 * Resolves the Open Graph / Twitter share image metadata for the current view.
 *
 * Uses the post/page featured image when set; falls back to the church hero banner.
 *
 * @return array{url: string, width: int, height: int, alt: string}
 */
function blcmesa_get_social_image() {
	$post_id = is_singular() ? get_queried_object_id() : 0;

	if ( $post_id > 0 && has_post_thumbnail( $post_id ) ) {
		$thumbnail_id = get_post_thumbnail_id( $post_id );
		$image_data   = wp_get_attachment_image_src( $thumbnail_id, 'large' );

		if ( is_array( $image_data ) && ! empty( $image_data[0] ) ) {
			$alt = trim( (string) get_post_meta( $thumbnail_id, '_wp_attachment_image_alt', true ) );
			if ( '' === $alt ) {
				$alt = get_the_title( $post_id ) . ' — ' . get_bloginfo( 'name' );
			}

			return array(
				'url'    => $image_data[0],
				'width'  => (int) $image_data[1],
				'height' => (int) $image_data[2],
				'alt'    => $alt,
			);
		}
	}

	return array(
		'url'    => get_template_directory_uri() . '/assets/images/blc-mesa-hero-dec-2026.jpg',
		'width'  => 1280,
		'height' => 714,
		'alt'    => 'Bethlehem Lutheran Church in Mesa, Arizona',
	);
}

/**
 * Disables WordPress core's default wp_site_icon output so the theme's custom
 * favicon set in assets/icons/ is the single authoritative source without duplicates.
 */
function blcmesa_disable_core_site_icon() {
	remove_action( 'wp_head', 'wp_site_icon', 99 );
	remove_action( 'admin_head', 'wp_site_icon' );
	remove_action( 'login_head', 'wp_site_icon' );
}
add_action( 'init', 'blcmesa_disable_core_site_icon' );

/**
 * Emits the theme's favicon suite and web app manifest across front-end,
 * admin, and login screens.
 */
function blcmesa_render_favicon_tags() {
	$icons_uri = get_template_directory_uri() . '/assets/icons';
	$version   = wp_get_theme()->get( 'Version' );
	$ver_query = $version ? '?v=' . rawurlencode( (string) $version ) : '';
	?>
	<link rel="icon" href="<?php echo esc_url( $icons_uri . '/favicon.ico' . $ver_query ); ?>" sizes="any">
	<link rel="icon" type="image/png" sizes="32x32" href="<?php echo esc_url( $icons_uri . '/favicon-32x32.png' . $ver_query ); ?>">
	<link rel="icon" type="image/png" sizes="16x16" href="<?php echo esc_url( $icons_uri . '/favicon-16x16.png' . $ver_query ); ?>">
	<link rel="apple-touch-icon" sizes="180x180" href="<?php echo esc_url( $icons_uri . '/apple-touch-icon.png' . $ver_query ); ?>">
	<link rel="manifest" href="<?php echo esc_url( $icons_uri . '/site.webmanifest' . $ver_query ); ?>">
	<?php
}
add_action( 'wp_head', 'blcmesa_render_favicon_tags', 2 );
add_action( 'admin_head', 'blcmesa_render_favicon_tags', 2 );
add_action( 'login_head', 'blcmesa_render_favicon_tags', 2 );

/**
 * Serves the theme's favicon.ico for direct /favicon.ico requests instead of
 * falling back to the default WordPress logo.
 */
function blcmesa_handle_favicon_request() {
	$favicon_url = get_template_directory_uri() . '/assets/icons/favicon.ico';
	wp_safe_redirect( $favicon_url, 302 );
	exit;
}
add_action( 'do_faviconico', 'blcmesa_handle_favicon_request', 1 );

/**
 * Emits browser UI theme-color meta tags (light & dark).
 */
function blcmesa_render_browser_meta() {
	?>
	<meta name="theme-color" content="#151D28" media="(prefers-color-scheme: light)">
	<meta name="theme-color" content="#0C1017" media="(prefers-color-scheme: dark)">
	<?php
}
add_action( 'wp_head', 'blcmesa_render_browser_meta', 2 );

/**
 * Emits <meta name="description">, non-singular canonical link, Open Graph,
 * and Twitter/X Card tags.
 */
function blcmesa_render_seo_meta_tags() {
	if ( ! blcmesa_should_render_seo_meta() ) {
		return;
	}

	$site_name   = html_entity_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$title       = html_entity_decode( wp_get_document_title(), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$description = blcmesa_get_meta_description();
	$canonical   = blcmesa_get_canonical_url();
	$og_type     = is_single() ? 'article' : 'website';
	$locale      = get_locale();
	$image       = blcmesa_get_social_image();
	?>
	<meta name="description" content="<?php echo esc_attr( $description ); ?>">
	<?php if ( ! is_singular() && ! is_404() && ! is_search() ) : ?>
	<link rel="canonical" href="<?php echo esc_url( $canonical ); ?>">
	<?php endif; ?>
	<meta property="og:type" content="<?php echo esc_attr( $og_type ); ?>">
	<meta property="og:site_name" content="<?php echo esc_attr( $site_name ); ?>">
	<meta property="og:locale" content="<?php echo esc_attr( $locale ); ?>">
	<meta property="og:title" content="<?php echo esc_attr( $title ); ?>">
	<meta property="og:description" content="<?php echo esc_attr( $description ); ?>">
	<?php if ( ! is_404() && ! is_search() ) : ?>
	<meta property="og:url" content="<?php echo esc_url( $canonical ); ?>">
	<?php endif; ?>
	<meta property="og:image" content="<?php echo esc_url( $image['url'] ); ?>">
	<?php if ( $image['width'] > 0 && $image['height'] > 0 ) : ?>
	<meta property="og:image:width" content="<?php echo esc_attr( (string) $image['width'] ); ?>">
	<meta property="og:image:height" content="<?php echo esc_attr( (string) $image['height'] ); ?>">
	<?php endif; ?>
	<meta property="og:image:alt" content="<?php echo esc_attr( $image['alt'] ); ?>">
	<?php if ( is_single() ) : ?>
	<?php $single_id = get_queried_object_id(); ?>
	<meta property="article:published_time" content="<?php echo esc_attr( (string) get_the_date( DATE_W3C, $single_id ) ); ?>">
	<meta property="article:modified_time" content="<?php echo esc_attr( (string) get_the_modified_date( DATE_W3C, $single_id ) ); ?>">
	<?php endif; ?>
	<meta name="twitter:card" content="summary_large_image">
	<meta name="twitter:title" content="<?php echo esc_attr( $title ); ?>">
	<meta name="twitter:description" content="<?php echo esc_attr( $description ); ?>">
	<meta name="twitter:image" content="<?php echo esc_url( $image['url'] ); ?>">
	<meta name="twitter:image:alt" content="<?php echo esc_attr( $image['alt'] ); ?>">
	<?php
}
add_action( 'wp_head', 'blcmesa_render_seo_meta_tags', 2 );

/**
 * Emits Schema.org JSON-LD structured data for Bethlehem Lutheran Church and the website.
 */
function blcmesa_render_structured_data() {
	if ( ! blcmesa_should_render_seo_meta() || is_404() ) {
		return;
	}

	$home_url     = home_url( '/' );
	$theme_uri    = get_template_directory_uri();
	$descriptions = blcmesa_get_page_descriptions();
	$church_id    = $home_url . '#church';
	$website_id   = $home_url . '#website';

	$schema = array(
		'@context' => 'https://schema.org',
		'@graph'   => array(
			array(
				'@type'         => 'Church',
				'@id'           => $church_id,
				'name'          => 'Bethlehem Lutheran Church',
				'alternateName' => 'BLC Mesa',
				'description'   => $descriptions['front_page'],
				'url'           => $home_url,
				'telephone'     => '+1-480-832-0462',
				'logo'          => $theme_uri . '/assets/images/bethlehem-star.png',
				'image'         => $theme_uri . '/assets/images/blc-mesa-hero-dec-2026.jpg',
				'address'       => array(
					'@type'           => 'PostalAddress',
					'streetAddress'   => '2745 N 32nd St',
					'addressLocality' => 'Mesa',
					'addressRegion'   => 'AZ',
					'postalCode'      => '85213',
					'addressCountry'  => 'US',
				),
				'geo'           => array(
					'@type'     => 'GeoCoordinates',
					'latitude'  => 33.4659658,
					'longitude' => -111.7633904,
				),
				'memberOf'      => array(
					'@type' => 'Organization',
					'name'  => 'Evangelical Lutheran Church in America (ELCA)',
					'url'   => 'https://www.elca.org/',
				),
				'sameAs'        => array(
					'https://vimeo.com/blcmesa',
				),
			),
			array(
				'@type'       => 'WebSite',
				'@id'         => $website_id,
				'url'         => $home_url,
				'name'        => html_entity_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
				'description' => $descriptions['front_page'],
				'publisher'   => array(
					'@id' => $church_id,
				),
			),
		),
	);

	$json = wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG );
	if ( false === $json ) {
		return;
	}

	echo '<script type="application/ld+json">' . $json . '</script>' . "\n";
}
add_action( 'wp_head', 'blcmesa_render_structured_data', 3 );
