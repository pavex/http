<?php

/**
 * Pavex HTTP v3 - StatusCode
 *
 * HTTP status codes as a backed enum.
 * Provides type-safe status code handling across Request, Response and Exceptions.
 * Requires PHP 8.1+.
 *
 * @author  Pavel Machacek <pavex@ines.cz>
 * @package Pavex\Http
 */

namespace Pavex\Http;


enum StatusCode: int
{
    // 2xx Success
    case Ok = 200;
    case Created = 201;
    case NoContent = 204;
    case ResetContent = 205;
    case PartialContent = 206;

    // 3xx Redirection
    case MovedPermanently = 301;
    case Found = 302;
    case SeeOther = 303;
    case NotModified = 304;
    case TemporaryRedirect = 307;
    case PermanentRedirect = 308;

    // 4xx Client errors
    case BadRequest = 400;
    case Unauthorized = 401;
    case Forbidden = 403;
    case NotFound = 404;
    case MethodNotAllowed = 405;
    case NotAcceptable = 406;
    case RequestTimeout = 408;
    case Conflict = 409;
    case UnsupportedMediaType = 415;
    case IAmATeapot = 418;
    case UnprocessableEntity = 422;
    case TooManyRequests = 429;
    case UnavailableForLegalReasons = 451;

    // 5xx Server errors
    case InternalServerError = 500;
    case ServiceUnavailable = 503;


    /**
     * Returns true when this status code represents a redirect (3xx).
     */
    public function isRedirect(): bool
    {
        return (int) ($this->value / 100) === 3;
    }


    /**
     * Returns true when this status code represents a client error (4xx).
     */
    public function isClientError(): bool
    {
        return (int) ($this->value / 100) === 4;
    }


    /**
     * Returns true when this status code represents a server error (5xx).
     */
    public function isServerError(): bool
    {
        return (int) ($this->value / 100) === 5;
    }
}
