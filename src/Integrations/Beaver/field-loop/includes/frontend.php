<?php
/**
 * Field Loop module output. Beaver Builder includes this with $module set.
 *
 * @package CFMB
 *
 * @var \CFMB\Integrations\Beaver\Field_Loop_Module $module
 */

defined( 'ABSPATH' ) || exit;

echo wp_kses( $module->loop_html(), cfmb_kses_allowed_html( 'builder' ) );
