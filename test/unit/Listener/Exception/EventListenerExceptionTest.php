<?php

declare(strict_types=1);

namespace ArpTest\EventDispatcher\Listener\Exception;

use Arp\EventDispatcher\Listener\Exception\EventListenerException;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(EventListenerException::class)]
final class EventListenerExceptionTest extends MockeryTestCase
{
    public function testImplementsException(): void
    {
        $exception = new EventListenerException();

        $this->assertInstanceOf(\Exception::class, $exception);
    }
}
