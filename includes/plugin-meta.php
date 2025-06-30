<?php
/**
 * @package One Click Order
 * @author PluginNest
 * @copyright Copyright (c) PluginNest
 * @license https://www.gnu.org/licenses/gpl-2.0.html GPL-2.0+
 */

if (!defined('ABSPATH')) exit;

// ========================================
// 🌐 GLOBAL PLUGIN CONFIGURATION
// ========================================

/**
 * 📧 Support Email (used in Report Issue page)
 */
if (!defined('ONECLICKORDER_SUPPORT_EMAIL')) {
    define('ONECLICKORDER_SUPPORT_EMAIL', 'pluginnest1@gmail.com');
}

/**
 * 💳 Upgrade URL — Replace with your actual Gumroad/Freemius link
 */
if (!defined('ONECLICKORDER_PRO_URL')) {
    define('ONECLICKORDER_PRO_URL', 'https://checkout.freemius.com/plugin/19540/plan/32451/');
}


if ( ! defined('ONECLICKORDER_VERSION') ) {
    define('ONECLICKORDER_VERSION', '1.2'); // <-- Change this number for version updates!
}

