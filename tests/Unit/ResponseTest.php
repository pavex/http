<?php

declare(strict_types=1);

namespace Pavex\Http\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Pavex\Http\Response;
use Pavex\Http\StatusCode;
use ReflectionProperty;
use RuntimeException;

class ResponseTest extends TestCase
{

    public function testInitialState(): void
    {
        $r = new Response();
        $this->assertNull($r->contents);
        $this->assertNull($r->status);
        $this->assertFalse($r->isSent());
    }


    public function testSetStatus(): void
    {
        $r = new Response();
        $r->setStatus(StatusCode::NotFound);
        $this->assertSame(StatusCode::NotFound, $r->status);
    }


    public function testSetHeader(): void
    {
        $r = new Response();
        $r->setHeader('X-Foo', 'bar');
        $r->setHeader('X-Bar', 'baz');

        $ref = new ReflectionProperty($r, 'headers');
        $ref->setAccessible(true);
        $headers = $ref->getValue($r);

        $this->assertSame('bar', $headers['X-Foo']);
        $this->assertSame('baz', $headers['X-Bar']);
    }


    public function testSetHeaderOverwritesPrevious(): void
    {
        $r = new Response();
        $r->setHeader('X-Foo', 'first');
        $r->setHeader('X-Foo', 'second');

        $ref = new ReflectionProperty($r, 'headers');
        $ref->setAccessible(true);
        $this->assertSame('second', $ref->getValue($r)['X-Foo']);
    }


    public function testSetContentType(): void
    {
        $r = new Response();
        $r->setContentType('application/json');

        $ref = new ReflectionProperty($r, 'headers');
        $ref->setAccessible(true);
        $headers = $ref->getValue($r);
        $this->assertSame('application/json', $headers['Content-Type']);

        $r->setContentType('text/html', 'utf-8');
        $headers = $ref->getValue($r);
        $this->assertSame('text/html; charset=utf-8', $headers['Content-Type']);
    }


    public function testSetContentsBodyOnly(): void
    {
        $r = new Response();
        $r->setContents('<h1>Hello</h1>');
        $this->assertSame('<h1>Hello</h1>', $r->contents);

        // No Content-Type header should be set when none provided
        $ref = new ReflectionProperty($r, 'headers');
        $ref->setAccessible(true);
        $this->assertArrayNotHasKey('Content-Type', $ref->getValue($r));
    }


    public function testSetContentsWithContentType(): void
    {
        $r = new Response();
        $r->setContents('{"ok":true}', 'application/json');
        $this->assertSame('{"ok":true}', $r->contents);

        $ref = new ReflectionProperty($r, 'headers');
        $ref->setAccessible(true);
        $headers = $ref->getValue($r);
        $this->assertSame('application/json', $headers['Content-Type']);
    }


    public function testIsRedirect(): void
    {
        $r = new Response();
        $this->assertFalse($r->isRedirect());

        $r->setStatus(StatusCode::Ok);
        $this->assertFalse($r->isRedirect());

        $r->setStatus(StatusCode::MovedPermanently);
        $this->assertTrue($r->isRedirect());

        $r->setStatus(StatusCode::TemporaryRedirect);
        $this->assertTrue($r->isRedirect());

        $r->setStatus(StatusCode::NotFound);
        $this->assertFalse($r->isRedirect());
    }


    public function testStatusCodeIsClientError(): void
    {
        $this->assertTrue(StatusCode::BadRequest->isClientError());
        $this->assertTrue(StatusCode::NotFound->isClientError());
        $this->assertTrue(StatusCode::UnprocessableEntity->isClientError());
        $this->assertFalse(StatusCode::Ok->isClientError());
        $this->assertFalse(StatusCode::InternalServerError->isClientError());
    }


    public function testStatusCodeIsServerError(): void
    {
        $this->assertTrue(StatusCode::InternalServerError->isServerError());
        $this->assertTrue(StatusCode::ServiceUnavailable->isServerError());
        $this->assertFalse(StatusCode::Ok->isServerError());
        $this->assertFalse(StatusCode::NotFound->isServerError());
    }


    public function testStatusCodeIsRedirect(): void
    {
        $this->assertTrue(StatusCode::MovedPermanently->isRedirect());
        $this->assertTrue(StatusCode::Found->isRedirect());
        $this->assertTrue(StatusCode::SeeOther->isRedirect());
        $this->assertFalse(StatusCode::Ok->isRedirect());
        $this->assertFalse(StatusCode::NotFound->isRedirect());
    }


    public function testDoubleSendProtection(): void
    {
        $r = new Response();
        $ref = new ReflectionProperty($r, 'sent');
        $ref->setAccessible(true);
        $ref->setValue($r, true);

        $this->assertTrue($r->isSent());

        $this->expectException(RuntimeException::class);
        $r->send();
    }


    public function testMethodNaming(): void
    {
        $this->assertTrue(method_exists(Response::class, 'seeOther'));
        $this->assertTrue(method_exists(Response::class, 'movedPermanently'));
        $this->assertTrue(method_exists(Response::class, 'isSent'));
        $this->assertTrue(method_exists(Response::class, 'isRedirect'));
        $this->assertTrue(method_exists(Response::class, 'setContents'));
    }

}
