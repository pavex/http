<?php

namespace Pavex\Http\Exception;

use Pavex\Http\StatusCode;


class MethodNotAllowedException extends AbstractException
{

    public function __construct(string $message = '', int $code = 0)
    {
        parent::__construct(StatusCode::MethodNotAllowed, $message, $code);
    }

}
