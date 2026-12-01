<?php
/**
 * Post type definitions.
 *
 * @package CFMB
 */

namespace CFMB\Content;

use CFMB\Schema\Key_Generator;

defined( 'ABSPATH' ) || exit;

/**
 * Settings, checks and register_post_type() arguments for post types made in CFMB.
 */
class Post_Type_Schema extends Content_Schema {

	/**
	 * Names WordPress keeps for itself.
	 */
	private const RESERVED = array(
		'post',
		'page',
		'attachment',
		'revision',
		'nav_menu_item',
		'custom_css',
		'customize_changeset',
		'oembed_cache',
		'user_request',
		'wp_block',
		'wp_template',
		'wp_template_part',
		'wp_global_styles',
		'wp_navigation',
		'wp_font_family',
		'wp_font_face',
		'action',
		'author',
		'order',
		'theme',
		'fields',
		'type',
	);

	/**
	 * Kind key.
	 *
	 * @return string
	 */
	public function kind(): string {
		return 'post_type';
	}

	/**
	 * Key prefix.
	 *
	 * @return string
	 */
	public function key_prefix(): string {
		return Key_Generator::POST_TYPE_PREFIX;
	}

	/**
	 * Storage post type.
	 *
	 * @return string
	 */
	public function storage_type(): string {
		return 'cfmb_post_type';
	}

	/**
	 * WordPress limits post type names to 20 characters.
	 *
	 * @return int
	 */
	public function name_max_length(): int {
		return 20;
	}

	/**
	 * Builder strings.
	 *
	 * @return array<string, string>
	 */
	public function names(): array {
		return array(
			'singular'      => __( 'Post Type', 'cfmb-kit' ),
			'plural'        => __( 'Post Types', 'cfmb-kit' ),
			'add'           => __( 'Add post type', 'cfmb-kit' ),
			'title_label'   => __( 'Plural name', 'cfmb-kit' ),
			'title_example' => __( 'For example: Books', 'cfmb-kit' ),
			'name_label'    => __( 'Post type key', 'cfmb-kit' ),
			'name_help'     => __( 'Lowercase letters, numbers, dashes and underscores; up to 20 characters. Stored with every post of this type.', 'cfmb-kit' ),
			'title_missing' => __( 'Give the post type a plural name, such as Books.', 'cfmb-kit' ),
			'name_missing'  => __( 'Give the post type a key, such as book.', 'cfmb-kit' ),
			'empty_title'   => __( 'Create your first post type', 'cfmb-kit' ),
			'empty_text'    => __( 'A post type is a kind of content with its own menu, like Books or Events. Add fields to it with a field group.', 'cfmb-kit' ),
			'move'          => __( 'Move existing posts to the new key', 'cfmb-kit' ),
		);
	}

	/**
	 * Explain what is wrong with a name.
	 *
	 * @param string $name     Sanitized name.
	 * @param string $previous Previous name.
	 * @return string|null
	 */
	protected function name_error( string $name, string $previous ): ?string {
		if ( in_array( $name, self::RESERVED, true ) || 0 === strpos( $name, 'wp_' ) || 0 === strpos( $name, 'cfmb_' ) ) {
			/* translators: %s: post type key */
			return sprintf( __( '"%s" is reserved by WordPress. Choose another key.', 'cfmb-kit' ), $name );
		}

		// A post type registered by the theme or another plugin; ours are registered under their own name.
		if ( $name !== $previous && post_type_exists( $name ) && ! Registrar::owns( 'post_type', $name ) ) {
			/* translators: %s: post type key */
			return sprintf( __( 'A post type called "%s" already exists, added by WordPress, your theme or another plugin. Choose another key.', 'cfmb-kit' ), $name );
		}

		return null;
	}

	/**
	 * Setting descriptors.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function settings(): array {
		$follows_public = __( 'Same as Public', 'cfmb-kit' );

		return array(
			$this->setting( 'singular', __( 'Singular name', 'cfmb-kit' ), 'text', '', array( 'help' => __( 'For example: Book', 'cfmb-kit' ) ) ),
			$this->setting( 'description', __( 'Description', 'cfmb-kit' ), 'textarea' ),
			$this->setting( 'public', __( 'Public', 'cfmb-kit' ), 'toggle', true, array( 'help' => __( 'Visitors can see these posts on the site, and editors manage them in the admin.', 'cfmb-kit' ) ) ),
			$this->setting( 'hierarchical', __( 'Parent and child posts', 'cfmb-kit' ), 'toggle', false, array( 'help' => __( 'Like pages: each post can have a parent.', 'cfmb-kit' ) ) ),
			$this->setting( 'supports', __( 'Editor features', 'cfmb-kit' ), 'checkboxes', array( 'title', 'editor', 'thumbnail' ), array( 'options' => self::supports_options() ) ),
			$this->setting(
				'taxonomies',
				__( 'Taxonomies', 'cfmb-kit' ),
				'checkboxes',
				array(),
				array(
					'options' => self::taxonomy_options(),
					'free'    => true,
				)
			),
			$this->setting( 'menu_icon', __( 'Menu icon', 'cfmb-kit' ), 'dashicon', 'dashicons-admin-post', array( 'help' => __( 'A Dashicons name such as dashicons-book, an image URL, or an SVG data URL.', 'cfmb-kit' ) ) ),
			$this->setting( 'has_archive', __( 'Archive page', 'cfmb-kit' ), 'toggle', false, array( 'help' => __( 'A page that lists all posts of this type.', 'cfmb-kit' ) ) ),
			$this->setting( 'show_in_rest', __( 'Block editor and REST API', 'cfmb-kit' ), 'toggle', true, array( 'help' => __( 'Edit with the block editor and read the posts through the REST API. Off uses the classic editor.', 'cfmb-kit' ) ) ),

			$this->setting( 'labels', __( 'Labels', 'cfmb-kit' ), 'labels', array(), $this->advanced( 'labels', array( 'labels' => $this->label_templates() ) ) ),

			$this->setting( 'publicly_queryable', __( 'Has its own URLs', 'cfmb-kit' ), 'tristate', '', $this->advanced( 'visibility', array( 'options' => self::tristate_options( $follows_public ) ) ) ),
			$this->setting( 'exclude_from_search', __( 'Hide from site search', 'cfmb-kit' ), 'tristate', '', $this->advanced( 'visibility', array( 'options' => self::tristate_options( __( 'Opposite of Public', 'cfmb-kit' ) ) ) ) ),
			$this->setting( 'show_ui', __( 'Show in the admin', 'cfmb-kit' ), 'tristate', '', $this->advanced( 'visibility', array( 'options' => self::tristate_options( $follows_public ) ) ) ),
			$this->setting( 'show_in_menu', __( 'Show in the admin menu', 'cfmb-kit' ), 'toggle', true, $this->advanced( 'visibility' ) ),
			$this->setting( 'menu_parent', __( 'Place under another menu', 'cfmb-kit' ), 'text', '', $this->advanced( 'visibility', array( 'help' => __( 'Optional. The parent menu page, such as tools.php or edit.php?post_type=page. Empty gives it its own menu.', 'cfmb-kit' ) ) ) ),
			$this->setting( 'menu_position', __( 'Menu position', 'cfmb-kit' ), 'number', '', $this->advanced( 'visibility', array( 'help' => __( 'Optional. 5 is below Posts, 20 below Pages, 60 below Appearance.', 'cfmb-kit' ) ) ) ),
			$this->setting( 'show_in_nav_menus', __( 'Can be added to menus', 'cfmb-kit' ), 'tristate', '', $this->advanced( 'visibility', array( 'options' => self::tristate_options( $follows_public ) ) ) ),
			$this->setting( 'show_in_admin_bar', __( 'Show in the toolbar "New" menu', 'cfmb-kit' ), 'tristate', '', $this->advanced( 'visibility', array( 'options' => self::tristate_options( __( 'Same as the admin menu', 'cfmb-kit' ) ) ) ) ),

			$this->setting( 'rewrite', __( 'Pretty URLs', 'cfmb-kit' ), 'toggle', true, $this->advanced( 'urls' ) ),
			$this->setting( 'rewrite_slug', __( 'URL slug', 'cfmb-kit' ), 'slug', '', $this->advanced( 'urls', array( 'help' => __( 'Optional. Defaults to the post type key.', 'cfmb-kit' ) ) ) ),
			$this->setting( 'rewrite_with_front', __( 'Start URLs with the permalink base', 'cfmb-kit' ), 'toggle', true, $this->advanced( 'urls', array( 'help' => __( 'For a permalink structure like /blog/%postname%/, URLs start with /blog/.', 'cfmb-kit' ) ) ) ),
			$this->setting( 'rewrite_feeds', __( 'Feed URLs', 'cfmb-kit' ), 'tristate', '', $this->advanced( 'urls', array( 'options' => self::tristate_options( __( 'Same as Archive page', 'cfmb-kit' ) ) ) ) ),
			$this->setting( 'rewrite_pages', __( 'Paged URLs', 'cfmb-kit' ), 'toggle', true, $this->advanced( 'urls' ) ),
			$this->setting( 'archive_slug', __( 'Archive URL slug', 'cfmb-kit' ), 'slug', '', $this->advanced( 'urls', array( 'help' => __( 'Optional. Defaults to the URL slug.', 'cfmb-kit' ) ) ) ),
			$this->setting( 'query_var', __( 'Query variable', 'cfmb-kit' ), 'toggle', true, $this->advanced( 'urls', array( 'help' => __( 'Allows URLs like ?book=my-book.', 'cfmb-kit' ) ) ) ),
			$this->setting( 'query_var_name', __( 'Query variable name', 'cfmb-kit' ), 'text', '', $this->advanced( 'urls', array( 'help' => __( 'Optional. Defaults to the post type key.', 'cfmb-kit' ) ) ) ),

			$this->setting( 'capability_type', __( 'Capability type', 'cfmb-kit' ), 'text', 'post', $this->advanced( 'permissions', array( 'help' => __( 'Base for capability names. "post" uses the same permissions as posts; "book" creates edit_books, publish_books and so on.', 'cfmb-kit' ) ) ) ),
			$this->setting( 'capability_plural', __( 'Plural capability type', 'cfmb-kit' ), 'text', '', $this->advanced( 'permissions', array( 'help' => __( 'Optional, for irregular plurals.', 'cfmb-kit' ) ) ) ),
			$this->setting( 'map_meta_cap', __( 'Map meta capabilities', 'cfmb-kit' ), 'toggle', true, $this->advanced( 'permissions', array( 'help' => __( 'Leave on unless you manage every capability yourself.', 'cfmb-kit' ) ) ) ),
			$this->setting( 'can_export', __( 'Include in Tools > Export', 'cfmb-kit' ), 'toggle', true, $this->advanced( 'permissions' ) ),
			$this->setting( 'delete_with_user', __( 'Delete posts with their author', 'cfmb-kit' ), 'tristate', '', $this->advanced( 'permissions', array( 'options' => self::tristate_options( __( 'If the post type supports authors', 'cfmb-kit' ) ) ) ) ),

			$this->setting( 'rest_base', __( 'REST base', 'cfmb-kit' ), 'slug', '', $this->advanced( 'rest', array( 'help' => __( 'Optional. Defaults to the post type key.', 'cfmb-kit' ) ) ) ),
			$this->setting( 'rest_namespace', __( 'REST namespace', 'cfmb-kit' ), 'slug', '', $this->advanced( 'rest', array( 'help' => __( 'Optional. Defaults to wp/v2.', 'cfmb-kit' ) ) ) ),
		);
	}

	/**
	 * Mark a descriptor as advanced and give it a section.
	 *
	 * @param string               $section Section key.
	 * @param array<string, mixed> $extra   More descriptor keys.
	 * @return array<string, mixed>
	 */
	private function advanced( string $section, array $extra = array() ): array {
		return array_merge(
			array(
				'advanced' => true,
				'section'  => $section,
			),
			$extra
		);
	}

	/**
	 * Editor features WordPress knows.
	 *
	 * @return array<string, string>
	 */
	private static function supports_options(): array {
		return array(
			'title'           => __( 'Title', 'cfmb-kit' ),
			'editor'          => __( 'Content editor', 'cfmb-kit' ),
			'thumbnail'       => __( 'Featured image', 'cfmb-kit' ),
			'excerpt'         => __( 'Excerpt', 'cfmb-kit' ),
			'author'          => __( 'Author', 'cfmb-kit' ),
			'comments'        => __( 'Comments', 'cfmb-kit' ),
			'revisions'       => __( 'Revisions', 'cfmb-kit' ),
			'page-attributes' => __( 'Page attributes (order and parent)', 'cfmb-kit' ),
			'custom-fields'   => __( 'Core custom fields panel', 'cfmb-kit' ),
			'trackbacks'      => __( 'Trackbacks', 'cfmb-kit' ),
			'post-formats'    => __( 'Post formats', 'cfmb-kit' ),
		);
	}

	/**
	 * Taxonomies posts can be tagged with.
	 *
	 * @return array<string, string>
	 */
	private static function taxonomy_options(): array {
		$options = array();

		foreach ( get_taxonomies( array( 'show_ui' => true ), 'objects' ) as $name => $taxonomy ) {
			if ( 'link_category' !== $name && 0 !== strpos( $name, 'wp_' ) ) {
				$options[ $name ] = $taxonomy->labels->name;
			}
		}

		return $options;
	}

	/**
	 * Label templates.
	 *
	 * @return array<string, array{0: string, 1: string}>
	 */
	public function label_templates(): array {
		return array(
			// Names are used as typed, so they are not translated.
			'name'                     => array( __( 'Name', 'cfmb-kit' ), '%2$s' ),
			'singular_name'            => array( __( 'Singular name', 'cfmb-kit' ), '%1$s' ),
			'menu_name'                => array( __( 'Menu name', 'cfmb-kit' ), '%2$s' ),
			/* translators: %2$s: plural name */
			'all_items'                => array( __( 'All items', 'cfmb-kit' ), __( 'All %2$s', 'cfmb-kit' ) ),
			/* translators: %1$s: singular name */
			'add_new'                  => array( __( 'Add new', 'cfmb-kit' ), __( 'Add New %1$s', 'cfmb-kit' ) ),
			/* translators: %1$s: singular name */
			'add_new_item'             => array( __( 'Add new item', 'cfmb-kit' ), __( 'Add New %1$s', 'cfmb-kit' ) ),
			/* translators: %1$s: singular name */
			'edit_item'                => array( __( 'Edit item', 'cfmb-kit' ), __( 'Edit %1$s', 'cfmb-kit' ) ),
			/* translators: %1$s: singular name */
			'new_item'                 => array( __( 'New item', 'cfmb-kit' ), __( 'New %1$s', 'cfmb-kit' ) ),
			/* translators: %1$s: singular name */
			'view_item'                => array( __( 'View item', 'cfmb-kit' ), __( 'View %1$s', 'cfmb-kit' ) ),
			/* translators: %2$s: plural name */
			'view_items'               => array( __( 'View items', 'cfmb-kit' ), __( 'View %2$s', 'cfmb-kit' ) ),
			/* translators: %2$s: plural name */
			'search_items'             => array( __( 'Search items', 'cfmb-kit' ), __( 'Search %2$s', 'cfmb-kit' ) ),
			/* translators: %4$s: plural name in lowercase */
			'not_found'                => array( __( 'Not found', 'cfmb-kit' ), __( 'No %4$s found.', 'cfmb-kit' ) ),
			/* translators: %4$s: plural name in lowercase */
			'not_found_in_trash'       => array( __( 'Not found in Trash', 'cfmb-kit' ), __( 'No %4$s found in Trash.', 'cfmb-kit' ) ),
			/* translators: %1$s: singular name */
			'parent_item_colon'        => array( __( 'Parent item', 'cfmb-kit' ), __( 'Parent %1$s:', 'cfmb-kit' ) ),
			/* translators: %1$s: singular name */
			'archives'                 => array( __( 'Archives', 'cfmb-kit' ), __( '%1$s Archives', 'cfmb-kit' ) ),
			/* translators: %1$s: singular name */
			'attributes'               => array( __( 'Attributes', 'cfmb-kit' ), __( '%1$s Attributes', 'cfmb-kit' ) ),
			/* translators: %3$s: singular name in lowercase */
			'insert_into_item'         => array( __( 'Insert into item', 'cfmb-kit' ), __( 'Insert into %3$s', 'cfmb-kit' ) ),
			/* translators: %3$s: singular name in lowercase */
			'uploaded_to_this_item'    => array( __( 'Uploaded to this item', 'cfmb-kit' ), __( 'Uploaded to this %3$s', 'cfmb-kit' ) ),
			/* translators: %4$s: plural name in lowercase */
			'filter_items_list'        => array( __( 'Filter list', 'cfmb-kit' ), __( 'Filter %4$s list', 'cfmb-kit' ) ),
			/* translators: %2$s: plural name */
			'items_list_navigation'    => array( __( 'List navigation', 'cfmb-kit' ), __( '%2$s list navigation', 'cfmb-kit' ) ),
			/* translators: %2$s: plural name */
			'items_list'               => array( __( 'List', 'cfmb-kit' ), __( '%2$s list', 'cfmb-kit' ) ),
			/* translators: %1$s: singular name */
			'item_published'           => array( __( 'Published', 'cfmb-kit' ), __( '%1$s published.', 'cfmb-kit' ) ),
			/* translators: %1$s: singular name */
			'item_published_privately' => array( __( 'Published privately', 'cfmb-kit' ), __( '%1$s published privately.', 'cfmb-kit' ) ),
			/* translators: %1$s: singular name */
			'item_reverted_to_draft'   => array( __( 'Reverted to draft', 'cfmb-kit' ), __( '%1$s reverted to draft.', 'cfmb-kit' ) ),
			/* translators: %1$s: singular name */
			'item_scheduled'           => array( __( 'Scheduled', 'cfmb-kit' ), __( '%1$s scheduled.', 'cfmb-kit' ) ),
			/* translators: %1$s: singular name */
			'item_updated'             => array( __( 'Updated', 'cfmb-kit' ), __( '%1$s updated.', 'cfmb-kit' ) ),
			/* translators: %1$s: singular name */
			'item_link'                => array( __( 'Navigation link block title', 'cfmb-kit' ), __( '%1$s Link', 'cfmb-kit' ) ),
			/* translators: %3$s: singular name in lowercase */
			'item_link_description'    => array( __( 'Navigation link block description', 'cfmb-kit' ), __( 'A link to a %3$s.', 'cfmb-kit' ) ),
		);
	}

	/**
	 * Arguments for register_post_type().
	 *
	 * @param array<string, mixed> $item Normalized definition.
	 * @return array<string, mixed>
	 */
	public function build_args( array $item ): array {
		$s        = $item['settings'];
		$plural   = (string) $item['title'];
		$singular = '' !== (string) $s['singular'] ? (string) $s['singular'] : $plural;
		$public   = (bool) $s['public'];
		$show_ui  = self::tristate( $s['show_ui'], $public );

		$args = array(
			'labels'              => $this->labels( $singular, $plural, (array) $s['labels'] ),
			'description'         => (string) $s['description'],
			'public'              => $public,
			'hierarchical'        => (bool) $s['hierarchical'],
			'exclude_from_search' => self::tristate( $s['exclude_from_search'], ! $public ),
			'publicly_queryable'  => self::tristate( $s['publicly_queryable'], $public ),
			'show_ui'             => $show_ui,
			'show_in_nav_menus'   => self::tristate( $s['show_in_nav_menus'], $public ),
			'show_in_rest'        => (bool) $s['show_in_rest'],
			'supports'            => array_values( (array) $s['supports'] ),
			'taxonomies'          => array_values( (array) $s['taxonomies'] ),
			'has_archive'         => (bool) $s['has_archive'],
			'can_export'          => (bool) $s['can_export'],
			'map_meta_cap'        => (bool) $s['map_meta_cap'],
			'menu_icon'           => (string) $s['menu_icon'],
		);

		// Without supports, WordPress would fall back to title and editor.
		if ( ! $args['supports'] ) {
			$args['supports'] = false;
		}

		$show_in_menu = (bool) $s['show_in_menu'];
		if ( $show_in_menu && '' !== (string) $s['menu_parent'] ) {
			$show_in_menu = (string) $s['menu_parent'];
		}
		$args['show_in_menu']      = $show_in_menu;
		$args['show_in_admin_bar'] = self::tristate( $s['show_in_admin_bar'], (bool) $show_in_menu );

		if ( '' !== $s['menu_position'] ) {
			$args['menu_position'] = (int) $s['menu_position'];
		}

		if ( $args['has_archive'] && '' !== (string) $s['archive_slug'] ) {
			$args['has_archive'] = (string) $s['archive_slug'];
		}

		$args['rewrite'] = (bool) $s['rewrite'] ? array(
			'slug'       => '' !== (string) $s['rewrite_slug'] ? (string) $s['rewrite_slug'] : (string) $item['name'],
			'with_front' => (bool) $s['rewrite_with_front'],
			'feeds'      => self::tristate( $s['rewrite_feeds'], (bool) $args['has_archive'] ),
			'pages'      => (bool) $s['rewrite_pages'],
		) : false;

		$args['query_var'] = (bool) $s['query_var'] && '' !== (string) $s['query_var_name'] ? (string) $s['query_var_name'] : (bool) $s['query_var'];

		$type                    = '' !== (string) $s['capability_type'] ? (string) $s['capability_type'] : 'post';
		$args['capability_type'] = '' !== (string) $s['capability_plural'] ? array( $type, (string) $s['capability_plural'] ) : $type;

		if ( '' !== $s['delete_with_user'] ) {
			$args['delete_with_user'] = '1' === (string) $s['delete_with_user'];
		}

		if ( '' !== (string) $s['rest_base'] ) {
			$args['rest_base'] = (string) $s['rest_base'];
		}

		if ( '' !== (string) $s['rest_namespace'] ) {
			$args['rest_namespace'] = (string) $s['rest_namespace'];
		}

		return $args;
	}
}
