<?php
/**
 * Script dependencies for the block editor script (WordPress reads this file name).
 *
 * @package OneClickOrder
 */

defined( 'ABSPATH' ) || exit;

// phpcs:ignore WordPress.Files.FileName.NotHyphenatedLowercase -- WordPress looks for <script>.asset.php.
return array(
	'dependencies' => array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-server-side-render', 'wp-api-fetch', 'wp-i18n', 'wp-url' ),
	'version'      => '2.0.0',
);
