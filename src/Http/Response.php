<?php

/**
 * Pavex HTTP v3 - Response
 *
 * HTTP response container. Manages status code, headers and body content.
 * Prevents double-send via an internal sent flag.
 * Requires PHP 8.0+.
 *
 * @author  Pavel Machacek <pavex@ines.cz>
 * @package Pavex\Http
 */

namespace Pavex\Http;


class Response
{

    const DEFAULT_CONTENT_TYPE = 'text/html';
    const DEFAULT_SERVER_PROTOCOL = 'HTTP/1.1';

    private bool $sent = false;
    private array $headers = [];

    public ?string $contents = null;
    public ?StatusCode $status = null;


    public function setStatus(StatusCode $status): void
    {
        $this->status = $status;
    }


    public function setHeader(string $name, string $value): void
    {
        $this->headers[$name] = $value;
    }


    /**
     * Sets the Content-Type header, optionally appending a charset.
     */
    public function setContentType(string $type = self::DEFAULT_CONTENT_TYPE, ?string $charset = null): void
    {
        $value = $type . ($charset ? '; charset=' . $charset : '');
        $this->setHeader('Content-Type', $value);
    }


    public function setContents(string $contents, ?string $contentType = null): void
    {
        $this->contents = $contents;
        if ($contentType !== null) {
            $this->setContentType($contentType);
        }
    }


    /**
     * Sends a redirect response and terminates the script.
     *
     * @param bool $hasHtmlContents When true, also emits a JS redirect as fallback HTML body.
     */
    public function redirect(string $url,
        StatusCode $status = StatusCode::TemporaryRedirect, bool $hasHtmlContents = false): void
    {
        $this->setHeader('Location', $url);
        $this->status = $status;
        $this->contents = $hasHtmlContents
            ? sprintf('<script>document.location.href="%s";</script>', $url)
            : null;
        $this->send();
        exit;
    }


    public function seeOther(string $url): void
    {
        $this->redirect($url, StatusCode::SeeOther);
    }


    public function movedPermanently(string $url): void
    {
        $this->redirect($url, StatusCode::MovedPermanently, true);
    }


    /**
     * Returns true when the current status code is a 3xx redirect.
     */
    public function isRedirect(): bool
    {
        return $this->status !== null && $this->status->isRedirect();
    }


    /**
     * Sends status line, headers and body.
     * Throws when called a second time on the same instance.
     *
     * @throws \RuntimeException
     */
    public function send(): void
    {
        if ($this->sent) {
            throw new \RuntimeException('Response already sent.');
        }
        $this->sent = true;

        $protocol = $_SERVER['SERVER_PROTOCOL'] ?? self::DEFAULT_SERVER_PROTOCOL;
        $status = $this->status ?? StatusCode::Ok;
        header($protocol . ' ' . $status->value);

        foreach ($this->headers as $name => $value) {
            header($name . ': ' . $value);
        }

        print $this->contents;
    }


    /**
     * Returns true when the response has already been sent.
     */
    public function isSent(): bool
    {
        return $this->sent;
    }


}
