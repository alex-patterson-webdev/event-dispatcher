<?php

declare(strict_types=1);

namespace ArpTest\EventDispatcher;

use Arp\EventDispatcher\EventDispatcher;
use Arp\EventDispatcher\Listener\AddableListenerProviderInterface;
use Arp\EventDispatcher\Listener\AddListenerAwareInterface;
use Arp\EventDispatcher\Listener\Exception\EventListenerException;
use ArpTest\EventDispatcher\Fixtures\StoppableEvent;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Mockery\MockInterface;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\EventDispatcher\StoppableEventInterface;

#[CoversClass(EventDispatcher::class)]
final class EventDispatcherTest extends MockeryTestCase
{
    private AddableListenerProviderInterface&MockInterface $listenerProvider;

    private EventDispatcher $eventDispatcher;

    public function setUp(): void
    {
        $this->listenerProvider = \Mockery::mock(AddableListenerProviderInterface::class);
        $this->eventDispatcher = new EventDispatcher($this->listenerProvider);
    }

    public function testImplementsEventDispatcherInterface(): void
    {
        $this->assertInstanceOf(EventDispatcherInterface::class, $this->eventDispatcher);
    }

    public function testImplementsAddListenerAwareInterface(): void
    {
        $this->assertInstanceOf(AddListenerAwareInterface::class, $this->eventDispatcher);
    }

    public function testDispatchWillPreventEventPropagationIfProvidedEventHasPropagationStopped(): void
    {
        /** @var StoppableEventInterface&MockInterface $event */
        $event = \Mockery::mock(StoppableEventInterface::class);

        $event->shouldReceive('isPropagationStopped')
            ->once()
            ->andReturn(true);

        $this->listenerProvider->shouldNotReceive('getListenersForEvent');

        $this->assertSame($event, $this->eventDispatcher->dispatch($event));
    }

    #[DataProvider('getDispatchWillPreventEventPropagationIfItIsStoppedWithinAListenerData')]
    public function testDispatchStopsInvokingListenersWhenEventStopsPropagation(
        int $listenerCount,
        int $stopIndex,
    ): void {
        if ($stopIndex >= $listenerCount) {
            $this->fail(sprintf(
                'The stop index \'%d\' must be less than the number of event listeners \'%d\'.',
                $listenerCount,
                $stopIndex,
            ));
        }

        /** @var StoppableEventInterface&MockInterface $event */
        $event = \Mockery::mock(StoppableEventInterface::class);

        $eventListeners = [];
        $isStopped = [];

        for ($x = 0; $x < $listenerCount; $x++) {
            $eventListeners[] = static function () {
            };

            if ($x < ($stopIndex + 1)) {
                $isStopped[] = ($x === $stopIndex);
            }
        }

        $this->listenerProvider->shouldReceive('getListenersForEvent')
            ->once()
            ->andReturn($eventListeners);

        $event->shouldReceive('isPropagationStopped')
            ->times(1 + count($isStopped))
            ->andReturn(false, ...$isStopped);

        $this->assertSame($event, $this->eventDispatcher->dispatch($event));
    }

    /**
     * @return array<mixed>
     */
    public static function getDispatchWillPreventEventPropagationIfItIsStoppedWithinAListenerData(): array
    {
        return [
            [1, 0],
            [7, 2],
            [23, 20],
            [10, 4],
            [100, 40],
        ];
    }

    #[DataProvider('getDispatchWillInvokeEventListenersForProvidedEventData')]
    public function testDispatchInvokesProvidedEventListeners(
        object $event,
        int $numberOfListeners = 0,
    ): void {
        $listeners = [];

        for ($x = 0; $x < $numberOfListeners; $x++) {
            $listeners[] = static function ($event) {
            };
        }

        $this->listenerProvider->shouldReceive('getListenersForEvent')
            ->once()
            ->andReturn($listeners);

        $result = $this->eventDispatcher->dispatch($event);

        $this->assertSame($result, $event);
    }

    /**
     * @return array<mixed>
     */
    public static function getDispatchWillInvokeEventListenersForProvidedEventData(): array
    {
        return [
            [
                new \stdClass(),
                7,
            ],
            [
                new StoppableEvent(),
                5,
            ],
        ];
    }

    /**
     * @throws EventListenerException
     */
    public function testAddListenerForEventWillProxyToInternalListenerProvider(): void
    {
        $event = new \stdClass();
        $priority = 10;
        $listener = static function (\stdClass $event): void {
            echo $event->name;
        };

        $this->listenerProvider->shouldReceive('addListenerForEvent')
            ->once()
            ->with($event, $listener, $priority);

        $this->eventDispatcher->addListenerForEvent($event, $listener, $priority);
    }

    /**
     * @throws EventListenerException
     */
    public function testAddListenersForEventWillProxyToInternalListenerProvider(): void
    {
        $event = new \stdClass();
        $priority = 100;
        $listeners = [
            static function (\stdClass $event): void {
                echo $event->name;
            },
            static function (\stdClass $event): void {
                echo $event->name;
            },
        ];

        $this->listenerProvider->shouldReceive('addListenersForEvent')
            ->once()
            ->with($event, $listeners, $priority);

        $this->eventDispatcher->addListenersForEvent($event, $listeners, $priority);
    }
}
