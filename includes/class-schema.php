<?php
/**
 * Generate and output schema markup.
 *
 * @package Schema_Markup_Manager
 * @since   1.0.0
 */

namespace Schema_Markup_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	die();
}

require_once PLUGIN_DIR . 'includes/class-seo.php';

/**
 * The schema class is responsible for generating and outputting schema markup in JSON-LD format.
 */
class Schema {

	/**
	 * Output JSON-LD on the front page.
	 *
	 * @return void
	 */
	public static function output_home_schema() {
		$url              = SEO::get_url();
		$title            = SEO::get_site_name();
		$tagline          = SEO::get_tagline();
		$language         = SEO::get_language();
		$page_title       = SEO::get_title();
		$page_description = SEO::get_description();

		$options    = get_option( 'schema_markup_manager_options', array() );
		$place_name = isset( $options['place_name'] )
						&& is_string( $options['place_name'] )
						? $options['place_name']
						: '';

		$address_locality = isset( $options['place_address_locality'] )
						&& is_string( $options['place_address_locality'] )
						? $options['place_address_locality']
						: '';

		$address_region = isset( $options['place_address_region'] )
						&& is_string( $options['place_address_region'] )
						? $options['place_address_region']
						: '';

		$address_country = isset( $options['place_address_country'] )
			&& is_string( $options['place_address_country'] )
			? $options['place_address_country']
			: '';

		$schema = array(
			'@context' => 'https://schema.org',
			'@graph'   => array(
				array(
					'@type'       => 'WebSite',
					'@id'         => $url . '#website',
					'url'         => $url,
					'name'        => $title,
					'description' => $tagline,
					'inLanguage'  => $language,
					'about'       => array(
						'@id' => $url . '#place',
					),
				),
				array(
					'@type'       => 'WebPage',
					'@id'         => $url . '#webpage',
					'url'         => $url,
					'name'        => $page_title,
					'description' => $page_description,
					'inLanguage'  => $language,
					'isPartOf'    => array(
						'@id' => $url . '#website',
					),
					'about'       => array(
						'@id' => $url . '#place',
					),
				),
				array(
					'@type'   => 'Place',
					'@id'     => $url . '#place',
					'name'    => $place_name,
					'address' => array(
						'@type'           => 'PostalAddress',
						'addressLocality' => $address_locality,
						'addressRegion'   => $address_region,
						'addressCountry'  => $address_country,
					),
				),
			),
		);

		$json = wp_json_encode(
			$schema,
			JSON_UNESCAPED_UNICODE
			| JSON_UNESCAPED_SLASHES
			| JSON_HEX_TAG
			| JSON_HEX_AMP
			| JSON_HEX_APOS
			| JSON_HEX_QUOT
		);

		if ( false === $json ) {
			return;
		}

		// JSON is encoded with HTML-safe flags for the script context.
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<script type="application/ld+json">' . $json . '</script>' . "\n";
	}

	/**
	 * Output JSON-LD on the directory page.
	 *
	 * @return void
	 */
	public static function output_directory_schema() {
		$url              = SEO::get_url();
		$site_url         = SEO::get_site_url();
		$language         = SEO::get_language();
		$page_title       = SEO::get_title();
		$page_description = SEO::get_description();

		$terms = get_terms(
			array(
				'taxonomy'   => 'directory-category',
				'hide_empty' => true,
				'orderby'    => 'name',
				'order'      => 'ASC',
			)
		);

		$categories = array();

		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				$term_url = get_term_link( $term );

				if ( is_wp_error( $term_url ) ) {
					continue;
				}

				$categories[] = array(
					'@type'    => 'ListItem',
					'position' => count( $categories ) + 1,
					'name'     => $term->name,
					'url'      => $term_url,
				);
			}
		}

		$schema = array(
			'@context' => 'https://schema.org',
			'@graph'   => array(
				array(
					'@type'       => 'CollectionPage',
					'@id'         => $url . '#webpage',
					'url'         => $url,
					'name'        => $page_title,
					'description' => $page_description,
					'inLanguage'  => $language,
					'isPartOf'    => array(
						'@id' => $site_url . '#website',
					),
					'about'       => array(
						'@id' => $site_url . '#place',
					),
					'breadcrumb'  => array(
						'@id' => $url . '#breadcrumb',
					),
					'mainEntity'  => array(
						'@id' => $url . '#categories',
					),
				),
				array(
					'@type'           => 'BreadcrumbList',
					'@id'             => $url . '#breadcrumb',
					'itemListElement' => array(
						array(
							'@type'    => 'ListItem',
							'position' => 1,
							'name'     => __( 'Inicio', 'schema-markup-manager' ),
							'item'     => $site_url,
						),
						array(
							'@type'    => 'ListItem',
							'position' => 2,
							'name'     => __( 'Directorio', 'schema-markup-manager' ),
							'item'     => $url,
						),
					),
				),
				array(
					'@type'           => 'ItemList',
					'@id'             => $url . '#categories',
					'name'            => __(
						'Categorías del directorio',
						'schema-markup-manager'
					),
					'itemListElement' => $categories,
				),
			),
		);

		$json = wp_json_encode(
			$schema,
			JSON_UNESCAPED_UNICODE
			| JSON_UNESCAPED_SLASHES
			| JSON_HEX_TAG
			| JSON_HEX_AMP
			| JSON_HEX_APOS
			| JSON_HEX_QUOT
		);

		if ( false === $json ) {
			return;
		}

		// JSON is encoded with HTML-safe flags for the script context.
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<script type="application/ld+json">' . $json . '</script>' . "\n";
	}
}
