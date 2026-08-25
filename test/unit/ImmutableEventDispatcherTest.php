<?php

declare(strict_types=1);

namespace ArpTest\EventDispatcher;

use Arp\EventDispatcher\AbstractEventDispatcher;
use Arp\EventDispatcher\ImmutableEventDispatcher;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\EventDispatcher\ListenerProviderInterface;

#[CoversClass(ImmutableEventDispatcher::class)]
#[CoversClass(AbstractEventDispatcher::class)]
final class ImmutableEventDispatcherTest extends MockeryTestCase
{
    private ListenerProviderInterface&MockInterface $listenerProvider;

    public function setUp(): void
    {
        $this->listenerProvider = \Mockery::mock(ListenerProviderInterface::class);
    }

    public function testImplementsEventDispatcherInterface(): void
    {
        $eventDispatcher = new ImmutableEventDispatcher($this->listenerProvider);

        $this->assertInstanceOf(EventDispatcherInterface::class, $eventDispatcher);
    }

    public function testDispatchOfInternalEventDispatcher(): void
    {
        $eventDispatcher = new ImmutableEventDispatcher($this->listenerProvider);

        $this->listenerProvider->shouldReceive('getListenersForEvent')
            ->once()
            ->andReturn([]);

        $eventDispatcher->dispatch(new \stdClass());
    }
}
