<?php

declare(strict_types=1);

namespace ArpTest\EventDispatcher;

use Arp\EventDispatcher\ImmutableEventDispatcher;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\EventDispatcher\ListenerProviderInterface;

#[CoversClass(ImmutableEventDispatcher::class)]
final class ImmutableEventDispatcherTest extends MockeryTestCase
{
    private ListenerProviderInterface&MockInterface $listenerProvider;

    private ImmutableEventDispatcher $eventDispatcher;

    public function setUp(): void
    {
        $this->listenerProvider = \Mockery::mock(ListenerProviderInterface::class);
        $this->eventDispatcher = new ImmutableEventDispatcher($this->listenerProvider);
    }

    public function testImplementsEventDispatcherInterface(): void
    {
        $this->assertInstanceOf(EventDispatcherInterface::class, $this->eventDispatcher);
    }

    public function testDispatchRequestsListenersFromProvider(): void
    {
        $this->listenerProvider->shouldReceive('getListenersForEvent')
            ->once()
            ->andReturn([]);

        $this->eventDispatcher->dispatch(new \stdClass());
    }
}
