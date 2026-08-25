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

    public function testConstructorRejectsNonStringParameterKeys(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Parameter keys must be strings; int key provided');

        /** @phpstan-ignore-next-line intentionally testing invalid parameter keys */
        new ParameterizedEvent(['foo' => 'bar', 0 => 'zero']);
    }
}
