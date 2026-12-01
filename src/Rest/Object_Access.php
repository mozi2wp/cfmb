<?php
/**
 * Permission checks for an object's field values over REST.
 *
 * @package CFMB
 */

namespace CFMB\Rest;

use CFMB\Content\Options_Pages;
use CFMB\Storage\Object_Ref;

defined( 'ABSPATH' ) || exit;

/**
 * Whether the current user may edit a post, term, user, comment, options page or widget,
 * the same checks the edit screens use.
 */
class Object_Access {

	/**
	 * Registered options pages.
	 *
	 * @var Options_Pages
	 */
	private Options_Pages $pages;

	/**
	 * Constructor.
	 *
	 * @param Options_Pages $pages Options pages.
	 */
	public function __construct( Options_Pages $pages ) {
		$this->pages = $pages;
	}

	/**
	 * Whether the current user may see a post's title, ID or values.
	 *
	 * read_post alone is not enough: for a published post WordPress maps it
	 * to plain `read`, whatever the post type, so any subscriber would pass
	 * for post types that are not public. Publicly viewable posts are fine
	 * for everyone; anything else needs read_post and, for post types that
	 * are not publicly viewable, the right to edit posts of that type.
	 *
	 * @param int|\WP_Post $post Post or post ID.
	 * @return bool
	 */
	public static function can_view_post( $post ): bool {
		$post = get_post( $post );

		if ( ! $post instanceof \WP_Post ) {
			return false;
		}

		if ( is_post_publicly_viewable( $post ) ) {
			return true;
		}

		if ( ! current_user_can( 'read_post', $post->ID ) ) {
			return false;
		}

		if ( 'attachment' === $post->post_type && $post->post_parent ) {
			return self::can_view_post( (int) $post->post_parent );
		}

		$type = get_post_type_object( $post->post_type );

		return $type && ( is_post_type_viewable( $type ) || current_user_can( $type->cap->edit_posts ) );
	}

	/**
	 * Post types from a list that the current user may see posts of, so
	 * queries don't page through posts that would all be filtered out.
	 *
	 * @param string[] $post_types Post types.
	 * @return string[]
	 */
	public static function viewable_post_types( array $post_types ): array {
		return array_values(
			array_filter(
				$post_types,
				static function ( $name ) {
					$type = get_post_type_object( (string) $name );

					return $type && ( is_post_type_viewable( $type ) || current_user_can( $type->cap->edit_posts ) );
				}
			)
		);
	}

	/**
	 * Whether the current user can edit the object's fields.
	 *
	 * @param Object_Ref $ref Object.
	 * @return bool
	 */
	public function can_edit( Object_Ref $ref ): bool {
		switch ( $ref->kind() ) {
			case Object_Ref::POST:
				return $ref->id() > 0 && current_user_can( 'edit_post', $ref->id() );
			case Object_Ref::TERM:
				return $ref->id() > 0 && current_user_can( 'edit_term', $ref->id() );
			case Object_Ref::USER:
				return $ref->id() > 0 && current_user_can( 'edit_user', $ref->id() );
			case Object_Ref::COMMENT:
				return $ref->id() > 0 && current_user_can( 'edit_comment', $ref->id() );
			case Object_Ref::WIDGET:
				return '' !== $ref->page() && current_user_can( 'edit_theme_options' );
			case Object_Ref::OPTION:
				$page = $this->pages->get( $ref->page() );

				return $page && current_user_can( (string) $page['capability'] );
			default:
				return false;
		}
	}
}
