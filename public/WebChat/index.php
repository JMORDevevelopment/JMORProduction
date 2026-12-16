<?php

session_start();
/**
 * @author Balaji
 *
 * @name: Rainbow PHP Framework
 *
 * @copyright 2025 ProThemes.Biz
 */
// Application Path
define('ROOT_DIR', realpath(dirname(__FILE__)).DIRECTORY_SEPARATOR);
define('APP_DIR', ROOT_DIR.'core'.DIRECTORY_SEPARATOR);
define('CONFIG_DIR', APP_DIR.'config'.DIRECTORY_SEPARATOR);

// Load Environment Variables
require CONFIG_DIR.'env.php';
loadEnv(ROOT_DIR.'.env');

// Load Configuration & Functions
require CONFIG_DIR.'config.php';
require APP_DIR.'functions.php';

// Check Installation
detectInstaller();

// Database Connection
$con = dbConnect();

// Start the Application
require APP_DIR.'app.php';

// Theme & Output
require THEME_DIR.VIEW.'.php';

// Close the database connection
mysqli_close($con);
