<?php

/**
 * Resolve the public base URL used in links sent by e-mail.
 *
 * When APP_URL targets the current host, the installation path is derived from
 * SCRIPT_NAME so stale local paths do not produce broken confirmation links.
 * A different APP_URL host remains an explicit canonical URL override.
 */
function getPublicAppUrl(array $env): string
{
    $configuredUrl = trim((string) ($env['APP_URL'] ?? ''));
    $configuredParts = $configuredUrl !== '' ? parse_url($configuredUrl) : false;
    $configuredIsValid = is_array($configuredParts) &&
        in_array(strtolower((string) ($configuredParts['scheme'] ?? '')), ['http', 'https'], true) &&
        isset($configuredParts['host']) &&
        !isset($configuredParts['user']) &&
        !isset($configuredParts['pass']) &&
        !isset($configuredParts['query']) &&
        !isset($configuredParts['fragment']);

    if ($configuredIsValid) {
        $configuredHost = strtolower(trim((string) $configuredParts['host'], '[]'));
        $configuredPort = $configuredParts['port'] ?? null;
        if ($configuredPort !== null && ($configuredPort < 1 || $configuredPort > 65535)) {
            $configuredIsValid = false;
        }
    }

    $requestHost = (string) ($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '');
    $requestParts = $requestHost !== '' ? parse_url('http://' . $requestHost) : false;
    $requestIsValid = is_array($requestParts) &&
        isset($requestParts['host']) &&
        !isset($requestParts['user']) &&
        !isset($requestParts['pass']) &&
        !isset($requestParts['path']) &&
        !isset($requestParts['query']) &&
        !isset($requestParts['fragment']) &&
        preg_match('/\A(?:[a-z0-9.-]+|\[[a-f0-9:.]+\])(?::[0-9]{1,5})?\z/iD', $requestHost) === 1;

    if ($requestIsValid && isset($requestParts['port']) && ($requestParts['port'] < 1 || $requestParts['port'] > 65535)) {
        $requestIsValid = false;
    }

    $scheme = 'http';
    $forwardedProto = strtolower(trim(explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
    if ((!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') ||
        (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443 ||
        strtolower((string) ($_SERVER['REQUEST_SCHEME'] ?? '')) === 'https' ||
        $forwardedProto === 'https') {
        $scheme = 'https';
    }

    if ($configuredIsValid && $requestIsValid) {
        $requestName = strtolower(trim((string) $requestParts['host'], '[]'));
        $localHosts = ['localhost', '127.0.0.1', '::1'];
        $sameHost = $configuredHost === $requestName ||
            (in_array($configuredHost, $localHosts, true) && in_array($requestName, $localHosts, true));

        if (!$sameHost && !in_array($configuredHost, $localHosts, true)) {
            $configuredScheme = strtolower((string) $configuredParts['scheme']);
            $configuredAuthority = $configuredParts['host'];
            if (isset($configuredParts['port'])) {
                $configuredAuthority .= ':' . $configuredParts['port'];
            }
            return $configuredScheme . '://' . $configuredAuthority . rtrim((string) ($configuredParts['path'] ?? ''), '/');
        }

        if ($scheme === 'https' || strtolower((string) $configuredParts['scheme']) === 'https') {
            $scheme = 'https';
        }
    } elseif ($configuredIsValid) {
        $configuredScheme = strtolower((string) $configuredParts['scheme']);
        $configuredAuthority = $configuredParts['host'];
        if (isset($configuredParts['port'])) {
            $configuredAuthority .= ':' . $configuredParts['port'];
        }
        return $configuredScheme . '://' . $configuredAuthority . rtrim((string) ($configuredParts['path'] ?? ''), '/');
    }

    if (!$requestIsValid) {
        throw new RuntimeException('Impossible de déterminer l’adresse publique du site. Configurez APP_URL.');
    }

    $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    $applicationPath = dirname($scriptName);
    $applicationPath = $applicationPath === '.' || $applicationPath === '/' ? '' : '/' . trim($applicationPath, '/');

    return $scheme . '://' . $requestHost . $applicationPath;
}

/** Return the project path prefix for friendly page URLs. */
function getApplicationBasePath(): string
{
    $scriptPath = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    $scriptDirectory = strrpos($scriptPath, '/') === false ? '' : substr($scriptPath, 0, strrpos($scriptPath, '/'));

    if (str_ends_with($scriptDirectory, '/public')) {
        $scriptDirectory = substr($scriptDirectory, 0, -7);
    }

    return rtrim($scriptDirectory, '/');
}
