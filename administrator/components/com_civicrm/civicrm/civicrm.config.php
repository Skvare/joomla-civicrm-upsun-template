<?php
define('CIVICRM_SETTINGS_PATH', '/var/www/web/joomla-distro/administrator/components/com_civicrm/civicrm.settings.php');
$error = @include_once( '/var/www/web/joomla-distro/administrator/components/com_civicrm/civicrm.settings.php' );
if ( $error == false ) {
    echo "Could not load the settings file at: /var/www/web/joomla-distro/administrator/components/com_civicrm/civicrm.settings.php
";
    exit( );
}

// Load class loader
require_once $civicrm_root . '/CRM/Core/ClassLoader.php';
CRM_Core_ClassLoader::singleton()->register();