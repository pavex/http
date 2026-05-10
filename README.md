# Pavex HTTP: Lightweight & Type-Safe HTTP Layer for PHP 8.0+

**A robust, framework-agnostic HTTP foundation providing elegant Request/Response objects, session management, and a comprehensive set of HTTP exceptions.**

Pavex HTTP is a high-performance, standalone library designed to handle the core of web communication with precision and type safety. It serves as the bedrock of the `pavex/*` ecosystem but is equally powerful when used as an independent layer in any PHP application. By abstracting the complexities of PHP superglobals and manual header management, it allows developers to focus on building features rather than wrestling with the intricacies of the HTTP protocol.

### Why Pavex HTTP?

*   **Type-Safe Status Codes:** Leverages PHP 8.1 Backed Enums for reliable and expressive HTTP status management.
*   **Defensive Response Handling:** Prevents common pitfalls like double-sending headers and provides automatic JS fallbacks for permanent redirects.
*   **Intuitive Request Parsing:** Automatically handles content-type negotiation and provides case-insensitive header access.
*   **Clean Session Wrapper:** Simplifies session interaction with magic property access while maintaining a clean, isolated scope.
*   **Zero Dependencies:** Keep your project lean with a library that does exactly what it says without pulling in a sea of external packages.

---

## Installation

```bash
composer require pavex/http
```

Requires PHP >= 8.0. `StatusCode` enum requires PHP 8.1+.  
Depends on the `pavex/url` package (provides `UrlScript`).

---

## Package Content

| Class / Interface | Description |
|---|---|
| `Request` | Incoming HTTP request — superglobals, URL, method, headers |
| `Response` | Outgoing HTTP response — status, headers, body |
| `StatusCode` | Backed enum of HTTP status codes (PHP 8.1+) |
| `Session` | A simple wrapper over `$_SESSION` with magic access |
| `HttpExceptionInterface` | Contract for HTTP exceptions |
| `Exception\AbstractException` | Base class for HTTP exceptions |
| `Exception\NotFoundException` | 404 Not Found |
| `Exception\BadRequestException` | 400 Bad Request |
| `Exception\UnauthorizedException` | 401 Unauthorized |
| `Exception\ForbiddenException` | 403 Forbidden |
| `Exception\MethodNotAllowedException` | 405 Method Not Allowed |
| `Exception\ConflictException` | 409 Conflict |
| `Exception\UnprocessableEntityException` | 422 Unprocessable Entity |
| `Exception\InternalServerErrorException` | 500 Internal Server Error |

---

## Usage

### Request — processing an incoming request

Creating from current PHP superglobals (typical usage in entry point):

```php
use Pavex\Http\Request;

$request = Request::fromGlobals();

// Method and URL
$request->method;           // 'GET', 'POST', …
$request->getUrl();         // UrlScript object

// Helper methods
$request->isPost();         // bool
$request->isSecured();      // true if HTTPS
$request->isAjax();         // true if X-Requested-With header is present

// Headers (case-insensitive)
$request->getHeader('Content-Type');         // ?string
$request->getHeader('X-Token', 'default');   // with fallback value
$request->getContentType();                  // first type from Accept or Content-Type

// Data
$request->post;             // $_POST array
$request->files;            // $_FILES array
$request->cookies;          // $_COOKIE array
$request->getRawPostData(); // raw body from php://input
```

Manual assembly for tests:

```php
use Pavex\Http\Request;
use Pavex\UrlScript;

$url = new UrlScript('https://example.com/article/1', '/');
$request = new Request($url, 'GET');
$request->headers = ['accept' => 'application/json'];
```

---

### Response — building and sending a response

```php
use Pavex\Http\Response;
use Pavex\Http\StatusCode;

$response = new Response();
$response->setStatus(StatusCode::Ok);
$response->setContentType('text/html', 'utf-8');
$response->setContents('<h1>Hello</h1>');
$response->send();
```

Shorthand — content and Content-Type at once:

```php
$response->setContents(json_encode($data), 'application/json');
$response->setStatus(StatusCode::Ok);
$response->send();
```

Redirection:

```php
$response->seeOther('/dashboard');           // 303
$response->movedPermanently('/new-url');      // 301 + JS fallback
$response->redirect('/target', StatusCode::TemporaryRedirect); // 307
```

`send()` can only be called once — a second call will throw a `RuntimeException`.

---

### StatusCode — type-safe status codes

```php
use Pavex\Http\StatusCode;

$status = StatusCode::NotFound;   // 404
$status->value;                   // int 404
$status->isRedirect();            // false
$status->isClientError();         // true

StatusCode::from(200);            // StatusCode::Ok
```

Available groups: `2xx` (Ok, Created, NoContent…), `3xx` (MovedPermanently, SeeOther…),
`4xx` (BadRequest, Unauthorized, Forbidden, NotFound…), `5xx` (InternalServerError…).

---

### Session — working with sessions

```php
use Pavex\Http\Session;

$session = new Session();              // session name: 'pavex-session'
$session = new Session('my-app');      // custom name

$session->user_id = 42;
$session->token = 'abc123';

echo $session->user_id;               // 42
isset($session->token);               // true

unset($session->token);               // delete key
$session->token = null;               // alternative deletion
```

Session starts automatically in the constructor (`session_start()`).

---

### HTTP Exceptions

Exceptions carry an HTTP status code and can be caught via `HttpExceptionInterface`:

```php
use Pavex\Http\Exception\NotFoundException;
use Pavex\Http\Exception\ForbiddenException;
use Pavex\Http\HttpExceptionInterface;

// Throwing
throw new NotFoundException('Article not found.');
throw new ForbiddenException('Access denied.');

// Central catching
try {
    // … application logic …
}
catch (HttpExceptionInterface $e) {
    $response->setStatus($e->getStatusCode());
    $response->setContents($e->getMessage());
    $response->send();
}
```

---

## Architecture

```
Pavex\Http\
├── Request              – incoming request (depends on pavex/url)
├── Response             – outgoing response
├── StatusCode           – status codes enum (PHP 8.1+)
├── Session              – $_SESSION wrapper
├── HttpExceptionInterface
└── Exception\
    ├── AbstractException
    └── [specific exceptions for 4xx/5xx]
```

The package does not contain middleware, routing, or validation — these responsibilities belong
to higher layers of the framework (`pavex/website`, application layer).

---

## Tests

```bash
composer test
```

PHPUnit 10, tests in `tests/Unit/`.

---

## Requirements

- PHP >= 8.0 (StatusCode enum: PHP 8.1+)
- `pavex/url` (path repository, see `composer.json`)

## License

MIT — Pavel Machacek <pavex@ines.cz>
