<?php

declare(strict_types=1);

namespace ArpTest\EventDispatcher\Listener\Exception;

use Arp\EventDispatcher\Listener\Exception\EventListenerException;
use Mockery\Adapter\Phpunit\MockeryTestCase;

final class EventListenerExceptionTest extends MockeryTestCase
{
    public function testImplementsException(): void
    {
        $exception = new EventListenerException();

        $this->assertInstanceOf(\Exception::class, $exception);
    }
}
