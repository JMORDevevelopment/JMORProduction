<?php

$publicPath = getcwd();

$uri = urldecode(
    parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? ''
);

// Block engine config and data files when using the PHP development server.
if (preg_match('#^/WebChat/(.+/)?\.env$|^/WebChat/.+\.(env|inc|sql|bak|dat|ini|tdata|sdata|addonpk)$#i', $uri)) {
    http_response_code(403);

    return true;
}

// Serve static files (including assets inside public/WebChat) directly.
if ($uri !== '/' && is_file($publicPath.$uri)) {
    return false;
}

// Route the bundled Pinky Live Chat engine to its own front controllers.
if ($uri === '/WebChat' || str_starts_with($uri, '/WebChat/')) {
    $webchatRoot = $publicPath.'/WebChat';
    $relative = ltrim(substr($uri, strlen('/WebChat')), '/');

    if ($relative === 'admin' || str_starts_with($relative, 'admin/')) {
        $route = ltrim(substr($relative, strlen('admin')), '/');

        if ($route !== '') {
            $_GET['route'] = $route;
        }

        $_SERVER['SCRIPT_NAME'] = '/WebChat/admin/index.php';

        require $webchatRoot.'/admin/index.php';

        return true;
    }

    if ($relative !== '') {
        $_GET['route'] = $relative;
    }

    $_SERVER['SCRIPT_NAME'] = '/WebChat/index.php';

    require $webchatRoot.'/index.php';

    return true;
}

$formattedDateTime = date('D M j H:i:s Y');

$requestMethod = $_SERVER['REQUEST_METHOD'];
$remoteAddress = $_SERVER['REMOTE_ADDR'].':'.$_SERVER['REMOTE_PORT'];

file_put_contents('php://stdout', "[$formattedDateTime] $remoteAddress [$requestMethod] URI: $uri\n");

require_once $publicPath.'/index.php';
