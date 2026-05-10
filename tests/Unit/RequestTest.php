<?php

declare(strict_types=1);

namespace Pavex\Http\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Pavex\Http\Request;
use Pavex\UrlScript;
use ReflectionMethod;

class RequestTest extends TestCase
{

    public function testConstruction(): void
    {
        $url = new UrlScript('https://example.com/page', '/');
        $req = new Request($url, 'get');

        $this->assertSame('GET', $req->method);
        $this->assertSame($url, $req->getUrl());
    }


    public function testNullMethodDefaultsToGet(): void
    {
        $url = new UrlScript('https://example.com/', '/');
        $req = new Request($url, null);
        $this->assertSame('GET', $req->method);
    }


    public function testIsMethod(): void
    {
        $url = new UrlScript('https://example.com/', '/');
        $req = new Request($url, 'POST');

        $this->assertTrue($req->isMethod('POST'));
        $this->assertTrue($req->isMethod('post'));
        $this->assertFalse($req->isMethod('GET'));
        $this->assertTrue($req->isPost());
    }


    public function testIsPostFalseForGet(): void
    {
        $url = new UrlScript('https://example.com/', '/');
        $req = new Request($url, 'GET');
        $this->assertFalse($req->isPost());
    }


    public function testIsSecured(): void
    {
        $https = new UrlScript('https://example.com/', '/');
        $reqHttps = new Request($https);
        $this->assertTrue($reqHttps->isSecured());

        $http = new UrlScript('http://example.com/', '/');
        $reqHttp = new Request($http);
        $this->assertFalse($reqHttp->isSecured());
    }


    public function testGetHeader(): void
    {
        $url = new UrlScript('https://example.com/', '/');
        $req = new Request($url);
        $req->headers = [
            'content-type' => 'application/json',
            'x-custom'     => 'hello',
        ];

        $this->assertSame('application/json', $req->getHeader('content-type'));
        $this->assertSame('application/json', $req->getHeader('Content-Type'));
        $this->assertNull($req->getHeader('x-missing'));
        $this->assertSame('fallback', $req->getHeader('x-missing', 'fallback'));
        $this->assertSame('hello', $req->getHeader('x-custom'));
    }


    public function testGetContentTypeDefault(): void
    {
        $url = new UrlScript('https://example.com/', '/');
        $req = new Request($url);
        $this->assertSame('text/html', $req->getContentType());
    }


    public function testGetContentTypeCustomDefault(): void
    {
        $url = new UrlScript('https://example.com/', '/');
        $req = new Request($url);
        $req->headers = [];
        $this->assertSame('application/octet-stream', $req->getContentType('application/octet-stream'));
    }


    public function testGetContentTypeFromAcceptHeader(): void
    {
        $url = new UrlScript('https://example.com/', '/');
        $req = new Request($url);
        $req->headers = ['accept' => 'application/json, text/html'];
        $this->assertSame('application/json', $req->getContentType());
    }


    public function testGetContentTypeFromContentTypeHeader(): void
    {
        $url = new UrlScript('https://example.com/', '/');
        $req = new Request($url);
        $req->headers = ['content-type' => 'text/xml; charset=utf-8'];
        $this->assertSame('text/xml', $req->getContentType());
    }


    public function testIsAjax(): void
    {
        $url = new UrlScript('https://example.com/', '/');
        $req = new Request($url);

        $req->headers = [];
        $this->assertFalse($req->isAjax());

        $req->headers = ['x-requested-with' => 'XMLHttpRequest'];
        $this->assertTrue($req->isAjax());
    }


    public function testPropertiesInitializedToNull(): void
    {
        $url = new UrlScript('https://example.com/', '/');
        $req = new Request($url);

        $this->assertNull($req->remoteAddress);
        $this->assertNull($req->remoteHost);
        $this->assertFalse($req->indirect);
    }


    public function testResolveScriptPath(): void
    {
        $method = new ReflectionMethod(Request::class, 'resolveScriptPath');
        $method->setAccessible(true);

        $this->assertSame('/app/', $method->invoke(null, '/app/articles/hello', '/app/index.php'));
        $this->assertSame('/',     $method->invoke(null, '/articles/hello',     '/index.php'));
        $this->assertSame('/',     $method->invoke(null, '/',                   '/index.php'));
    }


    public function testBuildHeaders(): void
    {
        $backup = $_SERVER;
        $_SERVER = [
            'HTTP_ACCEPT'    => 'text/html',
            'HTTP_X_CUSTOM'  => 'myvalue',
            'CONTENT_TYPE'   => 'application/json',
            'CONTENT_LENGTH' => '42',
            'SERVER_NAME'    => 'example.com',
            'SCRIPT_NAME'    => '/index.php',
        ];

        $method = new ReflectionMethod(Request::class, 'buildHeaders');
        $method->setAccessible(true);
        $headers = $method->invoke(null);

        // Keys are stored uppercase with dashes — check presence
        $this->assertSame('text/html',        $headers['ACCEPT']         ?? $headers['Accept']         ?? null);
        $this->assertSame('application/json', $headers['CONTENT-TYPE']   ?? $headers['Content-Type']   ?? null);
        $this->assertSame('42',               $headers['CONTENT-LENGTH'] ?? $headers['Content-Length'] ?? null);
        $this->assertArrayNotHasKey('SERVER-NAME', $headers);

        $_SERVER = $backup;
    }


    public function testGetUserAgentAndRefererDefaults(): void
    {
        $url = new UrlScript('https://example.com/', '/');
        $req = new Request($url);

        $this->assertSame('', $req->getUserAgent());
        $this->assertNull($req->getReferer());
    }

}
