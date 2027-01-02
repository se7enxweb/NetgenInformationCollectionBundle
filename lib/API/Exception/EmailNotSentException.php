<?php

declare(strict_types=1);

namespace Netgen\InformationCollection\API\Exception;

use RuntimeException;

class EmailNotSentException extends RuntimeException
{
    /**
     * EmailNotSentException constructor.
     *
     * @param string $what
     * @param string $why
     */
    public function __construct(string $what, string $why)
    {
        // This text goes to the log, and a mail server often repeats the address it refuses
        $why = preg_replace('/[^\s<>"\'(),;:]+@[^\s<>"\'(),;:]+/', '(address)', $why) ?? '';

        $message = "Error occurred while trying to send email: {$what} failed with error {$why}";

        parent::__construct($message);
    }
}
