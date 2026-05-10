<?php

/**
 * Pavex HTTP v3 - HttpExceptionInterface
 *
 * Contract for all HTTP-aware exceptions.
 * Implementations must return the HTTP status code associated with the error.
 *
 * @author  Pavel Machacek <pavex@ines.cz>
 * @package Pavex\Http
 */

namespace Pavex\Http;


interface HttpExceptionInterface
{
    public function getStatusCode(): StatusCode;
}
