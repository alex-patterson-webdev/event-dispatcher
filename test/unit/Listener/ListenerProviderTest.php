<?php

declare(strict_types=1);

namespace ArpTest\EventDispatcher\Listener;

use Arp\EventDispatcher\Event\AbstractEvent;
use Arp\EventDispatcher\Event\NamedEvent;
use Arp\EventDispatcher\Listener\AddListenerAwareInterface;
use Arp\EventDispatcher\Listener\Exception\EventListenerException;
use Arp\EventDispatcher\Listener\ListenerCollection;
use Arp\EventDispatcher\Listener\ListenerCollectionInterface;
use Arp\EventDispatcher\Listener\ListenerProvider;
use Arp\EventDispatcher\Resolver\EventNameResolverInterface;
use Arp\EventDispatcher\Resolver\Exception\EventNameResolverException;
use ArpTest\EventDispatcher\Fixtures\ChildEvent;
use ArpTest\EventDispatcher\Fixtures\ChildEventInterface;
use ArpTest\EventDispatcher\Fixtures\ExactListenerProvider;
use ArpTest\EventDispatcher\Fixtures\ParentEvent;
use ArpTest\EventDispatcher\Fixtures\ParentEventInterface;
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

    /**
     * @param list<array{string, string, int}> $registrations The event name, listener name and priority
     * @param list<string>                     $expected      The listener names, in the order they are returned
     */
    #[DataProvider('getMatchingListenersData')]
    public function testGetListenersForEventReturnsMatchingListenersInOrder(
        object $event,
        array $registrations,
        array $expected,
    ): void {
        $provider = new ListenerProvider();

        foreach ($registrations as [$eventName, $name, $priority]) {
            $provider->addListenerForEvent($eventName, static fn (): string => $name, $priority);
        }

        $this->assertSame($expected, $this->callListeners($provider, $event));
    }

    /**
     * @return array<string, array{object, list<array{string, string, int}>, list<string>}>
     */
    public static function getMatchingListenersData(): array
    {
        return [
            'parent classes and interfaces match' => [
                new ChildEvent(),
                [
                    [ParentEvent::class, 'parent', 1],
                    [ParentEventInterface::class, 'parent interface', 1],
                    [ChildEvent::class, 'child', 1],
                    [ChildEventInterface::class, 'child interface', 1],
                ],
                ['parent', 'parent interface', 'child', 'child interface'],
            ],

            'child listeners do not match a parent event' => [
                new ParentEvent(),
                [
                    [ChildEvent::class, 'child', 1],
                    [ChildEventInterface::class, 'child interface', 1],
                    [ParentEvent::class, 'parent', 1],
                ],
                ['parent'],
            ],

            'priority applies before the order added, across all types' => [
                new ChildEvent(),
                [
                    [ChildEvent::class, 'child low', -5],
                    [ChildEvent::class, 'child middle', 5],
                    [ParentEventInterface::class, 'interface middle', 5],
                    [ParentEvent::class, 'parent high', 10],
                    [ChildEvent::class, 'child middle last', 5],
                ],
                ['parent high', 'child middle', 'interface middle', 'child middle last', 'child low'],
            ],

            'named events match their name and their types' => [
                new NamedEvent('user.registered'),
                [
                    [AbstractEvent::class, 'parent', 1],
                    ['user.registered', 'name', 1],
                    ['user.removed', 'other name', 1],
                    [NamedEvent::class, 'class', 1],
                ],
                ['parent', 'name', 'class'],
            ],

            'an event name equal to the class matches once' => [
                new NamedEvent(NamedEvent::class),
                [
                    [NamedEvent::class, 'class', 1],
                ],
                ['class'],
            ],
        ];
    }

    public function testListenerAddedForParentAndChildIsReturnedForEachRegistration(): void
    {
        $listener = static fn (): string => 'called';
        $provider = new ListenerProvider();
        $provider->addListenerForEvent(ParentEvent::class, $listener);
        $provider->addListenersForEvent(ChildEvent::class, [$listener]);

        $this->assertSame([$listener, $listener], [...$provider->getListenersForEvent(new ChildEvent())]);
    }

    public function testListenerAddedToReturnedCollectionIsNotAddedToProvider(): void
    {
        $provider = new ListenerProvider();
        $collection = $provider->getListenersForEvent(new ChildEvent());

        $collection->addListener(static fn (): string => 'called');

        $this->assertCount(0, $provider->getListenersForEvent(new ChildEvent()));
    }

    public function testSubclassCanKeepExactMatching(): void
    {
        $provider = new ExactListenerProvider();
        $provider->addListenerForEvent(ParentEvent::class, static fn (): string => 'parent');
        $provider->addListenerForEvent(ChildEvent::class, static fn (): string => 'child');

        $this->assertSame(['child'], $this->callListeners($provider, new ChildEvent()));
    }

    /**
     * @return list<mixed>
     */
    private function callListeners(ListenerProvider $provider, object $event): array
    {
        return array_map(
            static fn (callable $listener): mixed => $listener($event),
            [...$provider->getListenersForEvent($event)],
        );
    }
}
