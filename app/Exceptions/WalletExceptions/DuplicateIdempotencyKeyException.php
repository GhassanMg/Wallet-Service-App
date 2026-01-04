<?php

namespace App\Exceptions\WalletExceptions;

use Exception;
use Symfony\Component\HttpFoundation\Response;

class DuplicateIdempotencyKeyException extends Exception
{
    /**
     * @var int
     */
    protected $code = Response::HTTP_CONFLICT;

    /**
     * @var string
     */
    protected $message = 'This operation has already been processed.';

    /**
     * DuplicateIdempotencyKeyException constructor.
     *
     * @param string|null $message
     * @param int $code
     */
    public function __construct(?string $message = null, int $code = Response::HTTP_CONFLICT)
    {
        parent::__construct($message ?? $this->message, $code);
    }
}

