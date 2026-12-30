<?php
/**
 * Provide SEO data from Yoast or WordPress.
 *
 * @package Schema_Markup_Manager
 * @since   1.0.0
 */

namespace Schema_Markup_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	die();
}

/**
 * The SEO class is responsible for retrieving SEO data from Yoast or WordPress.
 */
class SEO {

	/**
	 * Get the website name.
	 *
	 * @return string
	 */
	public static function get_site_name() {
		if ( class_exists( '\WPSEO_Options' ) ) {
			$name = \WPSEO_Options::get( 'website_name', '' );

			if ( is_string( $name ) && '' !== trim( $name ) ) {
				return trim( $name );
			}
		}

		return trim( get_bloginfo( 'name', 'raw' ) );
	}

	/**
	 * Get the website tagline.
	 *
	 * @return string
	 */
	public static function get_tagline() {
		return trim( get_bloginfo( 'description', 'raw' ) );
	}

	/**
	 * Get the website language.
	 *
	 * @return string
	 */
	public static function get_language() {
		return get_bloginfo( 'language', 'raw' );
	}

	/**
	 * Get the current page URL.
	 *
	 * @return string
	 */
	public static function get_url() {
		$presentation = self::get_presentation();

		if (
			null !== $presentation
			&& is_string( $presentation->canonical )
			&& '' !== trim( $presentation->canonical )
		) {
			return $presentation->canonical;
		}

		if ( is_front_page() ) {
			return home_url( '/' );
		}

		if ( is_singular() ) {
			$url = get_permalink( get_queried_object_id() );

			return is_string( $url ) ? $url : '';
		}

		return '';
	}

	/**
	 * Get the website home URL.
	 *
	 * @return string
	 */
	public static function get_site_url() {
		return home_url( '/' );
	}

	/**
	 * Get Yoast's metadata for the current page.
	 *
	 * Call after WordPress has resolved the main query.
	 *
	 * @return object|null
	 */
	private static function get_presentation() {
		if ( ! function_exists( 'YoastSEO' ) ) {
			return null;
		}

		$presentation = \YoastSEO()->meta->for_current_page();

		return is_object( $presentation ) ? $presentation : null;
	}

	/**
	 * Get the current page title.
	 *
	 * @return string
	 */
	public static function get_title() {
		$presentation = self::get_presentation();

		if (
			null !== $presentation
			&& is_string( $presentation->title )
			&& '' !== trim( $presentation->title )
		) {
			return $presentation->title;
		}

		return wp_get_document_title();
	}

	/**
	 * Get the current page description.
	 *
	 * @return string
	 */
	public static function get_description() {
		$presentation = self::get_presentation();

		if (
			null !== $presentation
			&& is_string( $presentation->description )
			&& '' !== trim( $presentation->description )
		) {
			return $presentation->description;
		}

		if ( is_front_page() ) {
			return trim( get_bloginfo( 'description', 'raw' ) );
		}

		if ( is_singular() ) {
			$post = get_queried_object();

			if (
				$post instanceof \WP_Post
				&& '' !== trim( $post->post_excerpt )
			) {
				return trim(
					wp_strip_all_tags( $post->post_excerpt, true )
				);
			}
		}

		return '';
	}

	/**
	 * Get the address details for the website.
	 *
	 * @return array
	 */
	public static function get_address_details() {

		$options = get_option( 'schema_markup_manager_options', array() );

		if ( ! is_array( $options ) ) {
			return array();
		}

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

		return array(
			'place_name'       => $place_name,
			'address_locality' => $address_locality,
			'address_region'   => $address_region,
			'address_country'  => $address_country,
		);
	}
}
