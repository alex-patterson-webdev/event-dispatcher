<?php

declare(strict_types=1);

namespace ArpTest\EventDispatcher\Listener;

use Arp\EventDispatcher\Listener\AddListenerAwareInterface;
use Arp\EventDispatcher\Listener\Exception\EventListenerException;
use Arp\EventDispatcher\Listener\ListenerCollection;
use Arp\EventDispatcher\Listener\ListenerCollectionInterface;
use Arp\EventDispatcher\Listener\ListenerProvider;
use Arp\EventDispatcher\Resolver\EventNameResolverInterface;
use Arp\EventDispatcher\Resolver\Exception\EventNameResolverException;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\EventDispatcher\ListenerProviderInterface;

#[CoversClass(ListenerProvider::class)]
final class ListenerProviderTest extends MockeryTestCase
{
    private EventNameResolverInterface&MockInterface $eventNameResolver;

    public function setUp(): void
    {
        $this->eventNameResolver = \Mockery::mock(EventNameResolverInterface::class);
    }

    public function testImplementsListenerProviderInterface(): void
    {
        $provider = new ListenerProvider();

        $this->assertInstanceOf(ListenerProviderInterface::class, $provider);
    }

    public function testImplementsAddListenerAwareInterface(): void
    {
        $provider = new ListenerProvider();

        $this->assertInstanceOf(AddListenerAwareInterface::class, $provider);
    }


    /**
     * @param iterable|callable[] $listeners The collection of event listeners to test.
     */
    #[DataProvider('getAddListenersForEventAndGetListenerForEventData')]
    public function testGetListenersForEventReturnsAddedListeners(iterable $listeners): void
    {
        $provider = new ListenerProvider($this->eventNameResolver);

        // We resolve the event name twice, once for 'adding' and once for 'getting'
        $this->eventNameResolver->shouldReceive('resolveEventName')
            ->twice()
            ->andReturn(\stdClass::class);

        $event = new \stdClass();

        $provider->addListenersForEvent($event, $listeners);

        $collection = $provider->getListenersForEvent($event);

        $this->assertInstanceOf(ListenerCollectionInterface::class, $collection);

        $expected = [];
        foreach ($listeners as $listener) {
            $expected[] = $listener($event);
        }

        $actual = [];
        foreach ($collection as $listener) {
            $actual[] = $listener($event);
        }

        $this->assertSame($expected, $actual);
    }

    /**
     * @return array<mixed>
     */
    public static function getAddListenersForEventAndGetListenerForEventData(): array
    {
        return [

            // Empty listener collection test...
            [
                [],
            ],

            // One Listener (with type hint)
            [
                [
                    static function () {
                        return 1;
                    },
                ],
            ],

            // Three Listeners
            [
                [
                    static function () {
                        return 0;
                    },
                    static function () {
                        return 1;
                    },
                    static function () {
                        return 2;
                    },
                ],
            ],

            // Traversable test
            [
                new ListenerCollection([
                    static function () {
                        return 0;
                    },
                    static function () {
                        return 1;
                    },
                    static function () {
                        return 2;
                    },
                ]),
            ],
        ];
    }

    public function testGetListenersForEventWillThrowEventListenerExceptionIfTheEventNameCannotBeResolved(): void
    {
        $provider = new ListenerProvider($this->eventNameResolver);

        $event = new \stdClass();

        $exceptionMessage = 'Test exception message';
        $exception = new EventNameResolverException($exceptionMessage);

        $this->eventNameResolver->shouldReceive('resolveEventName')
            ->once()
            ->with($event)
            ->andThrow($exception);

        $this->expectException(EventListenerException::class);
        $this->expectExceptionMessage(sprintf('Failed to resolve the event name : %s', $exceptionMessage));

        $provider->getListenersForEvent($event);
    }

    public function testAddListenersForEventWillThrowEventListenerExceptionForInvalidListeners(): void
    {
        $provider = new ListenerProvider($this->eventNameResolver);
        $event = new \stdClass();

        $this->eventNameResolver->shouldReceive('resolveEventName')
            ->once()
            ->with($event)
            ->andReturn(\stdClass::class);

        $this->expectException(EventListenerException::class);
        $this->expectExceptionMessage('Event listeners must be callable; stdClass provided');

        $provider->addListenersForEvent($event, [new \stdClass()]);
    }

    #[DataProvider('getAddListenerForEventData')]
    public function testAddListenerForEventOrdersListenerByPriority(callable $listener, int $priority = 1): void
    {
        $provider = new ListenerProvider($this->eventNameResolver);
        $event = new \stdClass();
        $eventName = \stdClass::class;
        $baselineListener = static function (): void {
        };

        $this->eventNameResolver->shouldReceive('resolveEventName')
            ->times(3)
            ->with($event)
            ->andReturn($eventName);

        $provider->addListenerForEvent($event, $baselineListener, 0);
        $provider->addListenerForEvent($event, $listener, $priority);

        $expected = $priority >= 0
            ? [$listener, $baselineListener]
            : [$baselineListener, $listener];

        $this->assertSame($expected, [...$provider->getListenersForEvent($event)]);
    }

    /**
     * @return array<mixed>
     */
    public static function getAddListenerForEventData(): array
    {
        return [
            [
                static function () {
                },
            ],
            [
                static function () {
                },
                100,
            ],
            [
                static function () {
                },
                -100,
            ],
        ];
    }
}
