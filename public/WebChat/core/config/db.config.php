<?php
defined('ROOT_DIR') or die(header('HTTP/1.1 403 Forbidden'));

/*
 * @author Balaji
 * @name: Rainbow PHP Framework
 * @copyright 2024 ProThemes.Biz
 *
 */

// --- Database Settings ---

//Database Hostname
define('DB_HOST', getenv('DB_HOST'));

//Database Username
define('DB_USER', getenv('DB_USER'));

//Database Password
define('DB_PASS', getenv('DB_PASS'));

//Database Name
define('DB_NAME', getenv('DB_NAME'));

//DB Tables Prefix (Avoid name conflicts)
define('DB_PREFIX','WebChat');

//Base URL (Without http:// & https://)
$baseURL = getenv('WEBCHAT_BASE_DOMAIN');

//Item Purchase Code
$item_purchase_code = getenv('WEBCHAT_ITEM_PURCHASE_CODE');

//Domain Security Code
$authCode = getenv('WEBCHAT_AUTH_CODE');

