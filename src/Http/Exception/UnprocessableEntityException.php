<?php

namespace Pavex\Http\Exception;

use Pavex\Http\StatusCode;


class UnprocessableEntityException extends AbstractException
{

    public function __construct(string $message = '', int $code = 0)
    {
        parent::__construct(StatusCode::UnprocessableEntity, $message, $code);
    }

}
