<?php

/**
 * Pavex HTTP v3 - Request
 *
 * HTTP request container. Parses and provides access to URL, method, headers,
 * POST data, files, cookies and remote address.
 * Use Request::fromGlobals() to build from the current PHP superglobals.
 * Requires PHP 8.0+.
 *
 * @author  Pavel Machacek <pavex@ines.cz>
 * @package Pavex\Http
 */

namespace Pavex\Http;

use Pavex\UrlScript;


class Request
{

    const METHOD_GET = 'GET';
    const METHOD_POST = 'POST';

    private UrlScript $url;
    public string $method = self::METHOD_GET;
    public array $post = [];
    public array $files = [];
    public array $cookies = [];
    public array $headers = [];
    public ?string $remoteAddress = null;
    public ?string $remoteHost = null;
    public bool $indirect = false;


    public function __construct(UrlScript $url, ?string $method = null)
    {
        $this->url = $url;
        $this->method = strtoupper($method ?? self::METHOD_GET);
    }


    public function getUrl(): UrlScript
    {
        return $this->url;
    }


    /**
     * Returns true when the request method matches (case-insensitive).
     */
    public function isMethod(string $method): bool
    {
        return $this->method === strtoupper($method);
    }


    public function isPost(): bool
    {
        return $this->isMethod(self::METHOD_POST);
    }


    /**
     * Returns true when the request is served over HTTPS.
     */
    public function isSecured(): bool
    {
        return $this->url->scheme === 'https';
    }


    /**
     * Returns a request header value by name (case-insensitive).
     * Returns $default when the header is not present.
     */
    public function getHeader(string $header, ?string $default = null): ?string
    {
        return $this->headers[strtolower($header)] ?? $default;
    }


    /**
     * Determines the preferred content type from the Accept or Content-Type header.
     * Returns $default when neither header is present or parseable.
     */
    public function getContentType(string $default = 'text/html'): string
    {
        $pattern = '/^([a-z0-9\/+\-]+)(\,|;|$)/i';

        $accept = $this->getHeader('accept');
        if ($accept !== null && preg_match($pattern, $accept, $match)) {
            return $match[1];
        }

        $contentType = $this->getHeader('content-type');
        if ($contentType !== null && preg_match($pattern, $contentType, $match)) {
            return $match[1];
        }

        return $default;
    }


    /**
     * Returns the raw POST body from php://input.
     */
    public function getRawPostData(): string
    {
        return (string) file_get_contents('php://input');
    }


    /**
     * Returns the HTTP Referer header value, or null when not present.
     */
    public function getReferer(): ?string
    {
        return $_SERVER['HTTP_REFERER'] ?? null;
    }


    /**
     * Returns the User-Agent header value.
     */
    public function getUserAgent(): string
    {
        return $_SERVER['HTTP_USER_AGENT'] ?? '';
    }


    /**
     * Returns true when the request was sent via XMLHttpRequest.
     */
    public function isAjax(): bool
    {
        return $this->getHeader('x-requested-with') !== null;
    }


    /**
     * Builds a normalised header map from $_SERVER.
     * Extracts HTTP_* headers and CONTENT_TYPE / CONTENT_LENGTH.
     * Falls back to apache_request_headers() when available.
     */
    private static function buildHeaders(): array
    {
        if (function_exists('apache_request_headers')) {
            return apache_request_headers();
        }

        $headers = [];
        foreach ($_SERVER as $k => $v) {
            if (strncmp($k, 'HTTP_', 5) === 0) {
                $k = substr($k, 5);
            } elseif (strncmp($k, 'CONTENT_', 8) !== 0) {
                continue;
            }
            $headers[strtr($k, '_', '-')] = $v;
        }
        return $headers;
    }


    /**
     * Derives the script base path by comparing REQUEST_URI segments with SCRIPT_NAME.
     * Returns the common directory prefix, e.g. '/app/' for a script at /app/index.php.
     */
    private static function resolveScriptPath(string $requestUri, string $scriptName): string
    {
        $r = explode('/', $requestUri);
        $s = explode('/', $scriptName);
        array_pop($s);

        $scriptPath = '';
        foreach ($r as $i => $segment) {
            if (!isset($s[$i]) || $segment !== $s[$i]) {
                break;
            }
            $scriptPath .= $segment . '/';
        }

        return $scriptPath ?: '/';
    }


    /**
     * Builds a Request instance from PHP superglobals.
     * Detects scheme, host, port, script path and all standard headers.
     */
    public static function fromGlobals(): self
    {
        $requestUri = $_SERVER['REQUEST_URI'] ?? '';
        $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';

        $url = new UrlScript($requestUri, self::resolveScriptPath($requestUri, $scriptName));
        $url->scheme = (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) === 'on') ? 'https' : 'http';
        $url->host = isset($_SERVER['HTTP_HOST']) ? preg_replace('/:.*$/', '', $_SERVER['HTTP_HOST']) : null;
        $url->port = isset($_SERVER['SERVER_PORT']) ? (int) $_SERVER['SERVER_PORT'] : null;
        $url->user = $_SERVER['PHP_AUTH_USER'] ?? '';
        $url->pass = $_SERVER['PHP_AUTH_PW'] ?? '';

        $method = $_SERVER['REQUEST_METHOD'] ?? null;
        $request = new self($url, $method);

        $request->post = &$_POST;
        $request->files = &$_FILES;
        $request->cookies = &$_COOKIE;
        $request->headers = array_change_key_case(self::buildHeaders(), CASE_LOWER);
        $request->remoteAddress = $_SERVER['REMOTE_ADDR'] ?? null;
        $request->remoteHost = $_SERVER['REMOTE_HOST'] ?? null;
        $request->indirect = isset($_SERVER['REDIRECT_STATUS']);

        return $request;
    }


}
