<?php

/**
 * Pavex HTTP v3 - AbstractException
 *
 * Base class for all HTTP exceptions.
 * Requires an explicit StatusCode — prevents creating exceptions with a 200 OK default.
 * Concrete subclasses pass the appropriate status code to the parent constructor.
 *
 * @author  Pavel Machacek <pavex@ines.cz>
 * @package Pavex\Http
 */

namespace Pavex\Http\Exception;

use Pavex\Http\HttpExceptionInterface;
use Pavex\Http\StatusCode;
use Exception;


abstract class AbstractException extends Exception implements HttpExceptionInterface
{

    private StatusCode $statusCode;


    public function __construct(StatusCode $statusCode, string $message = '', int $code = 0)
    {
        parent::__construct($message, $code);
        $this->statusCode = $statusCode;
    }


    /**
     * Returns the HTTP status code associated with this exception.
     */
    final public function getStatusCode(): StatusCode
    {
        return $this->statusCode;
    }


}
