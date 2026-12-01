<?php
/**
 * The one "Go Pro" page.
 *
 * @package CFMB
 */

namespace CFMB\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * A plain list of what CFMB Kit Pro adds, under CFMB > Go Pro. It loads nothing
 * from outside the site, shows no notices elsewhere, and disappears when
 * CFMB Kit Pro is active. Nothing in CFMB is locked or limited without Pro.
 */
class Go_Pro_Screen {

	public const SLUG = 'cfmb-go-pro';

	/**
	 * Whether CFMB Kit Pro is active.
	 *
	 * @return bool
	 */
	public static function pro_active(): bool {
		return defined( 'CFMB_PRO_VERSION' );
	}

	/**
	 * Print the page.
	 *
	 * @return void
	 */
	public function render(): void {
		$sections = array(
			__( 'Storage and safety', 'cfmb-kit' ) => array(
				'icon'  => 'safety',
				'items' => array(
					__( 'Table Storage: values in typed, indexed tables, Repeater rows included, so queries stay fast on large sites.', 'cfmb-kit' ),
					__( 'Safe Rename: rename or retype a field and its data moves with it.', 'cfmb-kit' ),
					__( 'Field Inspector: see where each field is used and find orphaned data.', 'cfmb-kit' ),
					__( 'Field History: a change log per field, with diffs and single-field restore.', 'cfmb-kit' ),
					__( 'Field Access: who can view and edit each field, and what the REST API shows.', 'cfmb-kit' ),
				),
			),
			__( 'Query and display', 'cfmb-kit' ) => array(
				'icon'  => 'query',
				'items' => array(
					__( 'Query Studio: build queries over posts, terms, users, Connections and tables without code.', 'cfmb-kit' ),
					__( 'Loop Designer: visual listing templates that output core blocks.', 'cfmb-kit' ),
					__( 'Field Blocks built visually, without PHP templates.', 'cfmb-kit' ),
					__( 'Block Bindings for repeaters, galleries and Connections, and loops in the shortcode.', 'cfmb-kit' ),
				),
			),
			__( 'Connections', 'cfmb-kit' ) => array(
				'icon'  => 'connection',
				'items' => array(
					__( 'Fields on the link itself, such as a role or a date.', 'cfmb-kit' ),
					__( 'Front-end controls and automatic cleanup when connected items are deleted.', 'cfmb-kit' ),
				),
			),
			__( 'Front end', 'cfmb-kit' )   => array(
				'icon'  => 'front-end',
				'items' => array(
					__( 'Front Forms: create and edit content from the site, with every field type.', 'cfmb-kit' ),
					__( 'Member Pages: registration, account area and profile editing.', 'cfmb-kit' ),
					__( 'Collections: favorites, compare lists and recently viewed.', 'cfmb-kit' ),
				),
			),
			__( 'More field types', 'cfmb-kit' ) => array(
				'icon'  => 'more-fields',
				'items' => array(
					__( 'Formula, unique value and auto-increment ID.', 'cfmb-kit' ),
					__( 'Money, units, phone with country, address with geocoding.', 'cfmb-kit' ),
					__( 'Date range and recurring dates.', 'cfmb-kit' ),
					__( 'Dependent selects and choices from a query or REST source.', 'cfmb-kit' ),
					__( 'Table, JSON and code editor, rating and signature.', 'cfmb-kit' ),
				),
			),
			__( 'Bulk work and switching', 'cfmb-kit' ) => array(
				'icon'  => 'bulk',
				'items' => array(
					__( 'Grid Edit: spreadsheet-style editing in the admin.', 'cfmb-kit' ),
					__( 'CSV import and export of content, Repeaters and Connections included.', 'cfmb-kit' ),
					__( 'Switch Assistant for Meta Box, JetEngine, Pods and Toolset.', 'cfmb-kit' ),
				),
			),
			__( 'Developers and AI', 'cfmb-kit' ) => array(
				'icon'  => 'developer',
				'items' => array(
					__( 'PHP stubs and TypeScript types generated from your schema.', 'cfmb-kit' ),
					__( 'A typed GraphQL and REST schema.', 'cfmb-kit' ),
					__( 'Schema Assistant: describe what you need and get a Field Group.', 'cfmb-kit' ),
					__( 'Abilities API and MCP access.', 'cfmb-kit' ),
				),
			),
		);

		echo '<div class="wrap cfmb-screen cfmb-go-pro">';
		echo '<div class="cfmb-screen__header">';
		printf( '<span class="cfmb-screen__mark">%s</span>', wp_kses( Ui_Icons::svg( 'more-fields' ), Ui_Icons::allowed_html() ) );
		printf( '<h1>%s</h1>', esc_html__( 'CFMB Kit Pro', 'cfmb-kit' ) );
		echo '</div>';
		echo '<hr class="wp-header-end">';
		printf(
			'<p class="cfmb-screen__intro">%s</p>',
			esc_html__( 'Everything in CFMB stays free and complete. CFMB Kit Pro is a separate add-on for sites that need more from their data.', 'cfmb-kit' )
		);

		echo '<div class="cfmb-go-pro__grid">';

		foreach ( $sections as $title => $section ) {
			echo '<section class="cfmb-card">';
			printf(
				'<h2 class="cfmb-card__title"><span class="cfmb-icon">%1$s</span>%2$s</h2>',
				wp_kses( Ui_Icons::svg( $section['icon'], 20 ), Ui_Icons::allowed_html() ),
				esc_html( $title )
			);
			echo '<ul class="cfmb-go-pro__list">';

			foreach ( $section['items'] as $item ) {
				printf( '<li>%s</li>', esc_html( $item ) );
			}

			echo '</ul></section>';
		}

		echo '</div>';

		printf(
			'<p class="cfmb-go-pro__footer">%s</p>',
			esc_html__( 'This page goes away once CFMB Kit Pro is active.', 'cfmb-kit' )
		);
		echo '</div>';
	}
}
