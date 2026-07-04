<?php

declare(strict_types=1);

namespace ArpTest\EventDispatcher\Resolver\Exception;

use Arp\EventDispatcher\Resolver\Exception\EventNameResolverException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(EventNameResolverException::class)]
final class EventNameResolverExceptionTest extends TestCase
{
    public function testImplementsException(): void
    {
        $this->assertInstanceOf(\Exception::class, new EventNameResolverException());
    }
}
