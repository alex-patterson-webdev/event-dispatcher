<?php

declare(strict_types=1);

namespace ArpTest\EventDispatcher;

use Arp\EventDispatcher\AbstractEventDispatcher;
use Arp\EventDispatcher\Event\NamedEvent;
use Arp\EventDispatcher\EventDispatcher;
use Arp\EventDispatcher\Listener\ListenerCollection;
use Arp\EventDispatcher\Listener\ListenerProvider;
use Arp\EventDispatcher\Listener\PriorityQueue;
use Arp\EventDispatcher\Resolver\EventNameResolver;
use ArpTest\EventDispatcher\Fixtures\ChildEvent;
use ArpTest\EventDispatcher\Fixtures\EventLog;
use ArpTest\EventDispatcher\Fixtures\ParentEvent;
use ArpTest\EventDispatcher\Fixtures\StoppableEvent;
use PHPUnit\Framework\Attributes\CoversClass;
use Mockery\Adapter\Phpunit\MockeryTestCase;

#[CoversClass(AbstractEventDispatcher::class)]
#[CoversClass(NamedEvent::class)]
#[CoversClass(EventDispatcher::class)]
#[CoversClass(ListenerCollection::class)]
#[CoversClass(ListenerProvider::class)]
#[CoversClass(PriorityQueue::class)]
#[CoversClass(EventNameResolver::class)]
final class EventDispatcherIntegrationTest extends MockeryTestCase
{
    public function testDispatchInvokesListenersWithSameEventInPriorityOrderAndIgnoresReturnValues(): void
    {
        $event = new \stdClass();
        $events = new EventLog();
        $provider = new ListenerProvider();
        $dispatcher = new EventDispatcher($provider);

        $provider->addListenerForEvent(
            $event,
            static function (object $receivedEvent) use ($event, $events): string {
                self::assertSame($event, $receivedEvent);
                $events->record('low');

                return 'ignored-low';
            },
            -10,
        );
        $provider->addListenerForEvent(
            $event,
            static function (object $receivedEvent) use ($event, $events): string {
                self::assertSame($event, $receivedEvent);
                $events->record('high');

                return 'ignored-high';
            },
            100,
        );
        $provider->addListenerForEvent(
            $event,
            static function (object $receivedEvent) use ($event, $events): string {
                self::assertSame($event, $receivedEvent);
                $events->record('same-priority');

                return 'ignored-same';
            },
            100,
        );

        self::assertSame($event, $dispatcher->dispatch($event));
        self::assertSame(['high', 'same-priority', 'low'], $events->all());
    }

    public function testEmptyProviderDispatchReturnsSameEvent(): void
    {
        $event = new \stdClass();
        $dispatcher = new EventDispatcher(new ListenerProvider());

        self::assertSame($event, $dispatcher->dispatch($event));
    }

    public function testListenerExceptionsPropagateUnchanged(): void
    {
        $event = new \stdClass();
        $provider = new ListenerProvider();
        $dispatcher = new EventDispatcher($provider);
        $exception = new \RuntimeException('Listener failed');

        $provider->addListenerForEvent(
            $event,
            static function () use ($exception): void {
                throw $exception;
            },
        );

        try {
            $dispatcher->dispatch($event);
        } catch (\Throwable $e) {
            self::assertSame($exception, $e);

            return;
        }

        self::fail('Expected listener exception to propagate.');
    }

    public function testMultipleDispatchCallsReuseListeners(): void
    {
        $event = new \stdClass();
        $events = new EventLog();
        $provider = new ListenerProvider();
        $dispatcher = new EventDispatcher($provider);

        $provider->addListenerForEvent(
            $event,
            static function () use ($events): void {
                $events->record('called');
            },
        );

        $dispatcher->dispatch($event);
        $dispatcher->dispatch($event);

        self::assertSame(['called', 'called'], $events->all());
    }

    public function testPreStoppedEventsDoNotCallListeners(): void
    {
        $event = new StoppableEvent(true);
        $events = new EventLog();
        $provider = new ListenerProvider();
        $dispatcher = new EventDispatcher($provider);

        $provider->addListenerForEvent(
            $event,
            static function () use ($events): void {
                $events->record('called');
            },
        );

        self::assertSame($event, $dispatcher->dispatch($event));
        self::assertSame([], $events->all());
    }

    public function testEventsStoppedDuringDispatchPreventLaterListeners(): void
    {
        $event = new StoppableEvent();
        $events = new EventLog();
        $provider = new ListenerProvider();
        $dispatcher = new EventDispatcher($provider);

        $provider->addListenerForEvent(
            $event,
            static function () use ($events): void {
                $events->record('first');
            },
        );
        $provider->addListenerForEvent(
            $event,
            static function (StoppableEvent $event) use ($events): void {
                $events->record('stop');
                $event->stop();
            },
        );
        $provider->addListenerForEvent(
            $event,
            static function () use ($events): void {
                $events->record('after-stop');
            },
        );

        self::assertSame($event, $dispatcher->dispatch($event));
        self::assertSame(['first', 'stop'], $events->all());
    }

    public function testNonStoppableEventsContinueThroughAllMatchingListeners(): void
    {
        $event = new \stdClass();
        $events = new EventLog();
        $provider = new ListenerProvider();
        $dispatcher = new EventDispatcher($provider);

        $provider->addListenersForEvent(
            $event,
            [
                static function () use ($events): void {
                    $events->record('first');
                },
                static function () use ($events): void {
                    $events->record('second');
                },
                static function () use ($events): void {
                    $events->record('third');
                },
            ],
        );

        self::assertSame($event, $dispatcher->dispatch($event));
        self::assertSame(['first', 'second', 'third'], $events->all());
    }

    public function testStringEventRegistrationMatchesNamedEvent(): void
    {
        $event = new NamedEvent('custom.event');
        $events = new EventLog();
        $provider = new ListenerProvider();
        $dispatcher = new EventDispatcher($provider);

        $provider->addListenerForEvent(
            'custom.event',
            static function (NamedEvent $receivedEvent) use ($event, $events): void {
                self::assertSame($event, $receivedEvent);
                $events->record($receivedEvent->getEventName());
            },
        );

        self::assertSame($event, $dispatcher->dispatch($event));
        self::assertSame(['custom.event'], $events->all());
    }

    public function testExactEventNameMatchingDoesNotMatchParentClassRegistration(): void
    {
        $event = new ChildEvent();
        $events = new EventLog();
        $provider = new ListenerProvider();
        $dispatcher = new EventDispatcher($provider);

        $provider->addListenerForEvent(
            ParentEvent::class,
            static function () use ($events): void {
                $events->record('parent');
            },
        );

        self::assertSame($event, $dispatcher->dispatch($event));
        self::assertSame([], $events->all());
    }

    public function testListenersAddedDuringDispatchDoNotAffectActiveDispatchButAffectLaterDispatches(): void
    {
        $event = new \stdClass();
        $events = new EventLog();
        $provider = new ListenerProvider();
        $dispatcher = new EventDispatcher($provider);

        $provider->addListenerForEvent(
            $event,
            static function () use ($event, $events, $provider): void {
                $events->record('first');
                $provider->addListenerForEvent(
                    $event,
                    static function () use ($events): void {
                        $events->record('added');
                    },
                );
            },
        );
        $provider->addListenerForEvent(
            $event,
            static function () use ($events): void {
                $events->record('second');
            },
        );

        $dispatcher->dispatch($event);
        self::assertSame(['first', 'second'], $events->all());

        $events->clear();

        $dispatcher->dispatch($event);
        self::assertSame(['first', 'second', 'added'], $events->all());
    }
}
