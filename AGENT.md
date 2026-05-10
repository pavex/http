# AGENT.md — pavex/http

**Guide for AI agents: how to work with the `pavex/http` package.**

---

## What this package does

`pavex/http` is the HTTP layer of the `pavex/*` micro-framework. It provides:
- `Request` — incoming HTTP request (from PHP superglobals or manually assembled)
- `Response` — outgoing response (status, headers, body, redirection)
- `StatusCode` — PHP 8.1 backed enum of all relevant HTTP status codes
- `Session` — a thin wrapper over `$_SESSION` with magic access
- HTTP Exceptions — `NotFoundException`, `ForbiddenException`, etc., all implementing `HttpExceptionInterface`

**Namespace:** `Pavex\Http\`  
**PSR-4 root:** `src/Http/`  
**Dependency:** `pavex/url` — provides `UrlScript` (URL object used in `Request`)

---

## File Structure

```
src/Http/
├── Request.php
├── Response.php
├── StatusCode.php
├── Session.php
├── HttpExceptionInterface.php
└── Exception/
    ├── AbstractException.php
    ├── NotFoundException.php
    ├── BadRequestException.php
    ├── UnauthorizedException.php
    ├── ForbiddenException.php
    ├── MethodNotAllowedException.php
    ├── NotAcceptableException.php
    ├── ConflictException.php
    ├── UnprocessableEntityException.php
    ├── UnsupportedMediaTypeException.php
    └── InternalServerErrorException.php
```

---

## Coding Rules

### PHP Style (Mandatory — see `.project/claude/skills/php-style.md`)

- No `declare(strict_types=1)` in production classes (only in `tests/`)
- No constructor property promotion — declare properties explicitly
- Explicit visibility (`public`, `protected`, `private`) everywhere
- `snake_case` for scalar variables, `camelCase` for object variables
- PHPDoc header mandatory for every class, interface, abstract class
- Comments in English

### Adding a new HTTP exception

Pattern — exactly like this, no deviations:

```php
<?php

namespace Pavex\Http\Exception;

use Pavex\Http\StatusCode;


class ServiceUnavailableException extends AbstractException
{

    public function __construct(string $message = '', int $code = 0)
    {
        parent::__construct(StatusCode::ServiceUnavailable, $message, $code);
    }

}
```

- File: `src/Http/Exception/ServiceUnavailableException.php`
- No PHPDoc for empty exceptions (the file is self-describing according to php-style.md)
- StatusCode case must exist in the `StatusCode` enum

### Adding a new StatusCode

Edit `src/Http/StatusCode.php`. Add a `case` to the correct group (2xx/3xx/4xx/5xx).
The value must be a valid HTTP status code (int).

```php
// To group 5xx:
case GatewayTimeout = 504;
```

After adding, check if the exception references it correctly.

---

## How to implement in an application

### Entry point (index.php)

```php
use Pavex\Http\Request;
use Pavex\Http\Response;

$request = Request::fromGlobals();
$response = new Response();

// pass to application container / router
$app = new Application($request, $response);
$app->run();
```

### Router / Controller — catching HTTP exceptions

```php
use Pavex\Http\HttpExceptionInterface;
use Pavex\Http\StatusCode;

try {
    $result = $this->dispatch($request);
    $response->setStatus(StatusCode::Ok);
    $response->setContents($result);
} catch (HttpExceptionInterface $e) {
    $response->setStatus($e->getStatusCode());
    $response->setContents($this->renderError($e));
} finally {
    $response->send();
}
```

### Redirection

```php
// 303 See Other — after POST form
$response->seeOther('/dashboard');

// 301 Permanent — SEO redirection (returns JS fallback body)
$response->movedPermanently('/new-url');

// Any redirection
$response->redirect('/target', StatusCode::TemporaryRedirect);
// redirect() calls send() and exit — no need to call send() again
```

### Session

```php
use Pavex\Http\Session;

// Initialization — session_start() happens automatically in the constructor
$session = new Session('my-app-session');

$session->user_id = $user->id;
$session->role = 'admin';

// Reading
$id = $session->user_id;    // null if key does not exist

// Deleting
unset($session->role);
// or
$session->role = null;
```

---

## What the package DOES NOT do

Do not confuse responsibilities:

| Function | Belongs where |
|---|---|
| Routing (URL → handler) | `pavex/website` or application layer |
| Middleware pipeline | application layer |
| Input validation | application layer / utils |
| File upload (move, validate) | application layer |
| Content negotiation (Accept header parsing) | application layer |
| Session lifecycle (commit, regenerate) | application layer |

---

## Testing

Tests are in `tests/Unit/`. Running tests:

```bash
composer test
```

### How to write a unit test for Request

`Request` can be assembled manually without superglobals — ideal for unit tests:

```php
use Pavex\Http\Request;
use Pavex\UrlScript;

$url = new UrlScript('https://example.com/page', '/');
$request = new Request($url, 'POST');
$request->post = ['name' => 'Test'];
$request->headers = ['content-type' => 'application/json'];
```

Test `fromGlobals()` by manipulating `$_SERVER`, `$_POST`, etc. — see `RequestTest.php`.

### How to write a unit test for Response

`Response` does not send anything in output until `send()` is called.  
Do not call `send()` in tests — test the object state:

```php
$response = new Response();
$response->setStatus(StatusCode::NotFound);
$this->assertSame(StatusCode::NotFound, $response->status);
$this->assertFalse($response->isSent());
```

---

## Common Errors

| Error | Solution |
|---|---|
| `RuntimeException: Response already sent.` | calling `send()` twice — check `redirect()`, which calls `send()` and `exit` |
| `StatusCode` enum cannot be used | PHP version < 8.1 — enum is available since 8.1 |
| `UrlScript` not found | missing `pavex/url` dependency — check `composer.json` and `repositories` |
| Headers are not case-insensitive | `getHeader()` normalizes to lowercase — always pass lowercase keys to `$request->headers` |
| Session does not start | `Session` constructor calls `session_start()` — do not call it manually again |

---

## Checklist when adding code to this package

- [ ] PHP style followed (visibility, snake_case vars, no strict_types in prod)
- [ ] PHPDoc header for class (unless it's an empty exception)
- [ ] New exception inherits from `AbstractException`, passes correct `StatusCode`
- [ ] New `StatusCode` case belongs to the correct group and has a valid int value
- [ ] Unit test for new functionality added to `tests/Unit/`
- [ ] `composer test` passes without errors
