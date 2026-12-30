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


	/**
	 * Output JSON-LD on directory category archive pages.
	 *
	 * @return void
	 */
	public static function output_category_schema() {
		if ( ! is_tax( 'directory-category' ) ) {
			return;
		}

		$term = get_queried_object();

		if ( ! $term instanceof \WP_Term ) {
			return;
		}

		$url      = trailingslashit( SEO::get_url() );
		$site_url = trailingslashit( SEO::get_site_url() );
		$language = SEO::get_language();

		$page_title       = SEO::get_title();
		$page_description = SEO::get_description();

		global $wp_query;

		/*
		* Map these keys to the actual post meta keys used by the plugin.
		*/
		$meta_keys = array(
			'description'      => 'description',
			'telephone'        => 'phone_number',
			'email'            => 'email_address',
			'website'          => 'website',
			'street_address'   => 'street_address',
			'address_locality' => 'address_locality',
			'address_region'   => 'address_region',
			'address_country'  => 'address_country',
		);

		$items = array();

		if ( $wp_query instanceof \WP_Query ) {
			foreach ( $wp_query->posts as $post ) {
				if (
					! $post instanceof \WP_Post
					|| 'publish' !== $post->post_status
				) {
					continue;
				}

				$professional = array(
					'@type' => get_field( 'ld+json_list_item_type', $term ),
					'name'  => get_the_title( $post ),
				);

				/*
				* Add optional properties only when they have values.
				*/
				$description = get_post_field(
					'post_excerpt',
					$post->ID
				);

				if ( is_string( $description ) && '' !== trim( $description ) ) {
					$professional['description'] = wp_strip_all_tags(
						$description
					);
				}

				$telephone = get_post_meta(
					$post->ID,
					$meta_keys['telephone'],
					true
				);

				if ( is_string( $telephone ) && '' !== trim( $telephone ) ) {
					$professional['telephone'] = $telephone;
				}

				$email = get_post_meta(
					$post->ID,
					$meta_keys['email'],
					true
				);

				if (
					is_string( $email )
					&& is_email( $email )
				) {
					$professional['email'] = $email;
				}

				$website = get_post_meta(
					$post->ID,
					$meta_keys['website'],
					true
				);

				if (
					is_string( $website )
					&& '' !== trim( $website )
				) {
					$professional['url'] = esc_url_raw( $website );
				}

				$address = array(
					'@type' => 'PostalAddress',
				);

				$items[] = array(
					'@type'    => 'ListItem',
					'position' => count( $items ) + 1,
					'item'     => $professional,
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
					'isPartOf'    => array(
						'@id' => $site_url . '#website',
					),
					'about'       => array(
						'@id' => $site_url . '#place',
					),
					'mainEntity'  => array(
						'@id' => $url . '#itemlist',
					),
					'inLanguage'  => $language,
				),
				array(
					'@type'           => 'ItemList',
					'@id'             => $url . '#itemlist',
					'name'            => $page_title,
					'numberOfItems'   => count( $items ),
					'itemListElement' => $items,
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
