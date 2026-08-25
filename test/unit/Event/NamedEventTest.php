<?php

declare(strict_types=1);

namespace ArpTest\EventDispatcher\Event;

use Arp\EventDispatcher\Event\NamedEvent;
use Arp\EventDispatcher\Event\ParametersInterface;
use Arp\EventDispatcher\Resolver\EventNameAwareInterface;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(NamedEvent::class)]
final class NamedEventTest extends MockeryTestCase
{
    /**
     * Assert that the class implements EventNameAwareInterface
     */
    public function testImplementsEventNameAwareInterface(): void
    {
        $namedEvent = new NamedEvent('test');

        $this->assertInstanceOf(EventNameAwareInterface::class, $namedEvent);
    }

    /**
     * Assert that getEventName() will return the name of the event
     */
    public function testGetEventNameWillReturnEventName(): void
    {
        $namedEvent = new NamedEvent('foo');

        $this->assertSame('foo', $namedEvent->getEventName());
    }

    /**
     * Assert that a empty parameters collection is set by default
     */
    public function testConstructorPreservesParameters(): void
    {
        $params = ['foo' => 'bar'];

        $namedEvent = new NamedEvent('foo', $params);

        $this->assertSame($params, $namedEvent->getParameters()->getParams());
    }

    public function testSetParametersReplacesParameterCollection(): void
    {
        $namedEvent = new NamedEvent('foo');

        /** @var ParametersInterface<mixed>&MockInterface $parameters */
        $parameters = \Mockery::mock(ParametersInterface::class);

        $namedEvent->setParameters($parameters);

        $this->assertSame($parameters, $namedEvent->getParameters());
    }

    /**
     * Assert that parameters can be added and fetched from the event instance
     */
    public function testGetParamReturnsDefaultForMissingParameter(): void
    {
        $event = new NamedEvent('foo');

        $actual = [$event->getParam('foo'), $event->getParam('foo', false)];

        $this->assertSame([null, false], $actual);
    }

    public function testSetParamMakesValueAvailable(): void
    {
        $event = new NamedEvent('foo');

        $event->setParam('test', 123);
        $event->setParam('hello', true);
        $actual = [$event->getParam('test'), $event->getParam('hello')];

        $this->assertSame([123, true], $actual);
    }
}
