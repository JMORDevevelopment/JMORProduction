<?php
defined('ROOT_DIR') or die(header('HTTP/1.1 403 Forbidden'));

/**
 * Minimal .env loader (no Composer/vendor available in this project).
 * Populates getenv()/$_ENV with KEY=VALUE pairs from the given file.
 * Real server-level env vars (Apache SetEnv, systemd, etc.) always win over the file.
 */
function loadEnv($path)
{
    if (!is_file($path)) {
        return;
    }

    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
            continue;
        }

        list($name, $value) = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);

        if (strlen($value) > 1 && (
            ($value[0] === '"' && substr($value, -1) === '"') ||
            ($value[0] === "'" && substr($value, -1) === "'")
        )) {
            $value = substr($value, 1, -1);
        }

        if (getenv($name) === false) {
            putenv("$name=$value");
            $_ENV[$name] = $value;
        }
    }
}