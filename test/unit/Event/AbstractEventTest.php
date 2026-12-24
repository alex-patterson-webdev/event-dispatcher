<?php

declare(strict_types=1);

namespace ArpTest\EventDispatcher\Event;

use Arp\EventDispatcher\Event\AbstractEvent;
use Arp\EventDispatcher\Event\Parameters;
use ArpTest\EventDispatcher\Fixtures\ParameterizedEvent;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(AbstractEvent::class)]
final class AbstractEventTest extends MockeryTestCase
{
    public function testConstructorPreservesArrayParameters(): void
    {
        $params = [
            'foo' => 'bar',
            'baz' => 123,
        ];

        $event = new ParameterizedEvent($params);

        $this->assertSame($params, $event->getParameters()->getParams());
    }

    public function testConstructorPreservesTraversableParameters(): void
    {
        $params = [
            'foo' => 'bar',
            'baz' => 123,
        ];

        $event = new ParameterizedEvent(new \ArrayIterator($params));

        $this->assertSame($params, $event->getParameters()->getParams());
    }

    public function testConstructorPreservesParametersInterfaceInstance(): void
    {
        $params = new Parameters(['foo' => 'bar']);

        $event = new ParameterizedEvent($params);

        $this->assertSame($params, $event->getParameters());
    }

    public function testConstructorAcceptsNumericParameterNames(): void
    {
        $event = new ParameterizedEvent(new \ArrayIterator(['foo' => 'bar', '1' => 'one']));

        $this->assertSame(['foo', '1'], $event->getParameters()->getKeys());
        $this->assertSame('one', $event->getParam('1'));
    }
}
