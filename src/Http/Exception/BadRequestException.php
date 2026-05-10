<?php

namespace Pavex\Http\Exception;

use Pavex\Http\StatusCode;


class BadRequestException extends AbstractException
{

    public function __construct(string $message = '', int $code = 0)
    {
        parent::__construct(StatusCode::BadRequest, $message, $code);
    }

}
