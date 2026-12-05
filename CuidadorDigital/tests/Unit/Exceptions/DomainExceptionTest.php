<?php

namespace Tests\Unit\Exceptions;

use App\Exceptions\DomainException;
use App\Exceptions\InsufficientStockException;
use App\Exceptions\InvalidInviteTokenException;
use App\Exceptions\NucleusPermissionException;
use PHPUnit\Framework\TestCase;

class DomainExceptionTest extends TestCase
{
    public function test_invalid_invite_token_exception_defaults_to_422(): void
    {
        $exception = new InvalidInviteTokenException;

        $this->assertInstanceOf(DomainException::class, $exception);
        $this->assertSame(422, $exception->statusCode());
        $this->assertNotEmpty($exception->getMessage());
    }

    public function test_insufficient_stock_exception_defaults_to_422(): void
    {
        $exception = new InsufficientStockException;

        $this->assertInstanceOf(DomainException::class, $exception);
        $this->assertSame(422, $exception->statusCode());
        $this->assertNotEmpty($exception->getMessage());
    }

    public function test_nucleus_permission_exception_defaults_to_403(): void
    {
        $exception = new NucleusPermissionException;

        $this->assertInstanceOf(DomainException::class, $exception);
        $this->assertSame(403, $exception->statusCode());
        $this->assertNotEmpty($exception->getMessage());
    }

    public function test_domain_exceptions_allow_custom_message_and_status_override(): void
    {
        $exception = new InvalidInviteTokenException('Convite expirado.', 410);

        $this->assertSame('Convite expirado.', $exception->getMessage());
        $this->assertSame(410, $exception->statusCode());
    }
}
