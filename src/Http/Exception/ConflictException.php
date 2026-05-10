<?php

namespace Pavex\Http\Exception;

use Pavex\Http\StatusCode;


class ConflictException extends AbstractException
{

    public function __construct(string $message = '', int $code = 0)
    {
        parent::__construct(StatusCode::Conflict, $message, $code);
    }

}
