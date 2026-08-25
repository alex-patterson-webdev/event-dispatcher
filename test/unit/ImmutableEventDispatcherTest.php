<?php

declare(strict_types=1);

namespace ArpTest\EventDispatcher;

use Arp\EventDispatcher\AbstractEventDispatcher;
use Arp\EventDispatcher\ImmutableEventDispatcher;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\MockObject\MockObject;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\EventDispatcher\ListenerProviderInterface;

#[CoversClass(ImmutableEventDispatcher::class)]
#[CoversClass(AbstractEventDispatcher::class)]
final class ImmutableEventDispatcherTest extends MockeryTestCase
{
    private ListenerProviderInterface&MockObject $listenerProvider;

    public function setUp(): void
    {
        $this->listenerProvider = $this->getMockForAbstractClass(ListenerProviderInterface::class);
    }

    public function testImplementsEventDispatcherInterface(): void
    {
        $eventDispatcher = new ImmutableEventDispatcher($this->listenerProvider);

        $this->assertInstanceOf(EventDispatcherInterface::class, $eventDispatcher);
    }

    public function testDispatchOfInternalEventDispatcher(): void
    {
        $eventDispatcher = new ImmutableEventDispatcher($this->listenerProvider);

        $this->listenerProvider->expects($this->once())
            ->method('getListenersForEvent')
            ->willReturn([]);

        $eventDispatcher->dispatch(new \stdClass());
    }
}
