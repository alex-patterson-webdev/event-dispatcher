<?php

declare(strict_types=1);

namespace ArpTest\EventDispatcher;

use Arp\EventDispatcher\Event\NamedEvent;
use Arp\EventDispatcher\EventDispatcher;
use Arp\EventDispatcher\Listener\ListenerProvider;
use ArpTest\EventDispatcher\Fixtures\ChildEvent;
use ArpTest\EventDispatcher\Fixtures\EventLog;
use ArpTest\EventDispatcher\Fixtures\ParentEvent;
use ArpTest\EventDispatcher\Fixtures\StoppableEvent;
use PHPUnit\Framework\Attributes\CoversClass;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Psr\EventDispatcher\StoppableEventInterface;

#[CoversClass(EventDispatcher::class)]
final class EventDispatcherBehaviourTest extends MockeryTestCase
{
    public function testDispatchInvokesListenersWithSameEventInPriorityOrderAndIgnoresReturnValues(): void
    {
        $event = new \stdClass();
        $events = new EventLog();
        $provider = new ListenerProvider();
        $dispatcher = new EventDispatcher($provider);

        $provider->addListenerForEvent(
            $event,
            function (object $receivedEvent) use ($event, $events): string {
                $this->assertSame($event, $receivedEvent);
                $events->record('low');

                return 'ignored-low';
            },
            -10,
        );
        $provider->addListenerForEvent(
            $event,
            function (object $receivedEvent) use ($event, $events): string {
                $this->assertSame($event, $receivedEvent);
                $events->record('high');

                return 'ignored-high';
            },
            100,
        );
        $provider->addListenerForEvent(
            $event,
            function (object $receivedEvent) use ($event, $events): string {
                $this->assertSame($event, $receivedEvent);
                $events->record('same-priority');

                return 'ignored-same';
            },
            100,
        );

        $this->assertSame($event, $dispatcher->dispatch($event));
        $this->assertSame(['high', 'same-priority', 'low'], $events->all());
    }

    public function testEmptyProviderDispatchReturnsSameEvent(): void
    {
        $event = new \stdClass();
        $dispatcher = new EventDispatcher(new ListenerProvider());

        $this->assertSame($event, $dispatcher->dispatch($event));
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
            $this->assertSame($exception, $e);

            return;
        }

        $this->fail('Expected listener exception to propagate.');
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

        $this->assertSame(['called', 'called'], $events->all());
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

        $this->assertSame($event, $dispatcher->dispatch($event));
        $this->assertSame([], $events->all());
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

        $this->assertSame($event, $dispatcher->dispatch($event));
        $this->assertSame(['first', 'stop'], $events->all());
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

        $this->assertSame($event, $dispatcher->dispatch($event));
        $this->assertSame(['first', 'second', 'third'], $events->all());
    }

    public function testStringEventRegistrationMatchesNamedEvent(): void
    {
        $event = new NamedEvent('custom.event');
        $events = new EventLog();
        $provider = new ListenerProvider();
        $dispatcher = new EventDispatcher($provider);

        $provider->addListenerForEvent(
            'custom.event',
            function (NamedEvent $receivedEvent) use ($event, $events): void {
                $this->assertSame($event, $receivedEvent);
                $events->record($receivedEvent->getEventName());
            },
        );

        $this->assertSame($event, $dispatcher->dispatch($event));
        $this->assertSame(['custom.event'], $events->all());
    }

    public function testParentClassListenerReceivesChildEvent(): void
    {
        $event = new ChildEvent();
        $events = new EventLog();
        $provider = new ListenerProvider();
        $dispatcher = new EventDispatcher($provider);

        $provider->addListenerForEvent(
            ParentEvent::class,
            function (ParentEvent $receivedEvent) use ($event, $events): void {
                $this->assertSame($event, $receivedEvent);
                $events->record('parent');
            },
        );

        $this->assertSame($event, $dispatcher->dispatch($event));
        $this->assertSame(['parent'], $events->all());
    }

    public function testEventStoppedByInterfaceListenerPreventsLaterClassListeners(): void
    {
        $event = new StoppableEvent();
        $events = new EventLog();
        $provider = new ListenerProvider();
        $dispatcher = new EventDispatcher($provider);

        $provider->addListenerForEvent(
            StoppableEventInterface::class,
            static function (StoppableEvent $event) use ($events): void {
                $events->record('interface');
                $event->stop();
            },
        );
        $provider->addListenerForEvent(
            StoppableEvent::class,
            static function () use ($events): void {
                $events->record('class');
            },
        );

        $dispatcher->dispatch($event);

        $this->assertSame(['interface'], $events->all());
    }

    public function testParentListenerAddedDuringDispatchOnlyAffectsLaterDispatches(): void
    {
        $events = new EventLog();
        $provider = new ListenerProvider();
        $dispatcher = new EventDispatcher($provider);

        $provider->addListenerForEvent(
            ChildEvent::class,
            static function () use ($events, $provider): void {
                $events->record('child');
                $provider->addListenerForEvent(
                    ParentEvent::class,
                    static function () use ($events): void {
                        $events->record('parent');
                    },
                );
            },
        );

        $dispatcher->dispatch(new ChildEvent());
        $this->assertSame(['child'], $events->all());

        $events->clear();

        $dispatcher->dispatch(new ChildEvent());
        $this->assertSame(['child', 'parent'], $events->all());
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
        $this->assertSame(['first', 'second'], $events->all());

        $events->clear();

        $dispatcher->dispatch($event);
        $this->assertSame(['first', 'second', 'added'], $events->all());
    }
}
