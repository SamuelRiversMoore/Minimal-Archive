<?php

define('minimalarchive', true);

define('DS', DIRECTORY_SEPARATOR);
define('ROOT_FOLDER', __DIR__ . DS . '../..');
define('BASE_FOLDER', __DIR__ . DS . '..');

define('ASSETS_FOLDER', ROOT_FOLDER . DS . 'assets');
define('DEFAULT_IMAGEFOLDER', ROOT_FOLDER . DS . 'images');
define('DEFAULT_METAFILE', ROOT_FOLDER . DS . 'meta.txt');

define('TRANSLATIONS_FOLDER', BASE_FOLDER . DS . 'translations');

// Backward compatibility: installs created before the var/ move keep their
// account and sessions in minimalarchive/var/. Prefer that folder when the
// new location has not been initialized yet.
$legacyVarFolder = BASE_FOLDER . DS . 'var';
$defaultVarFolder = ROOT_FOLDER . DS . 'var';
define('VAR_FOLDER', (
    !file_exists($defaultVarFolder . DS . '.account')
    && file_exists($legacyVarFolder . DS . '.account')
) ? $legacyVarFolder : $defaultVarFolder);

// Generated preview thumbnails are cached outside the public image folder.
define('THUMBNAIL_WIDTHS', [400, 800, 1200]);
define('THUMBNAIL_CACHE_FOLDER', VAR_FOLDER . DS . 'thumbnails');

// Folder listings are cached so galleries do not scan the image folder on
// every request. Custom drag order is stored as JSON next to it.
define('IMAGE_MANIFEST_FOLDER', VAR_FOLDER . DS . 'manifests');
define('IMAGE_ORDER_FOLDER', VAR_FOLDER . DS . 'orders');

define('DEFAULT_ACCOUNTFILE', VAR_FOLDER . DS . '.account');
define('DEFAULT_SESSIONSFILE', VAR_FOLDER . DS . '.sessions');
define('DEFAULT_LOGFILE', VAR_FOLDER . DS . 'debug.log');

define('ROOT_URL', trim(substr($_SERVER['SCRIPT_NAME'], 0, strrpos($_SERVER['SCRIPT_NAME'], '/')), '/'));

// In hours
define('SESSION_MAXDURATION', 2);

// Rate limiting settings
define('RATE_LIMIT_WINDOW', 300);
define('RATE_LIMIT_MAX_ATTEMPTS', 5);

// Allowed HTML tags for contentEditable fields
define('ALLOWED_HTML_TAGS', '<p><br><strong><em><u><span>');

define('VAR_FOLDER_ACCESS_RULES', <<<'HTACCESS'
<IfModule mod_authz_core.c>
  Require all denied
</IfModule>
<IfModule !mod_authz_core.c>
  Order allow,deny
  Deny from all
</IfModule>

HTACCESS);

define('MAX_UPLOADED_NAME_LENGTH', 200);

define('GD_BYTES_PER_PIXEL', 5);
define('GD_DECODE_WORKING_COPIES', 2);
