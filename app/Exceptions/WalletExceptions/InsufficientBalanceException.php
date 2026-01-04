<?php

namespace App\Exceptions\WalletExceptions;

use Exception;
use Symfony\Component\HttpFoundation\Response;

class InsufficientBalanceException extends Exception
{
    /**
     * @var int
     */
    protected $code = Response::HTTP_BAD_REQUEST;

    /**
     * @var string
     */
    protected $message = 'Insufficient balance for this operation.';

    /**
     * InsufficientBalanceException constructor.
     *
     * @param string|null $message
     * @param int $code
     */
    public function __construct(?string $message = null, int $code = Response::HTTP_BAD_REQUEST)
    {
        parent::__construct($message ?? $this->message, $code);
    }
}

