<?php

declare(strict_types=1);

namespace ArpTest\EventDispatcher\Resolver;

use Arp\EventDispatcher\Resolver\EventNameAwareInterface;
use Arp\EventDispatcher\Resolver\EventNameResolver;
use Arp\EventDispatcher\Resolver\EventNameResolverInterface;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(EventNameResolver::class)]
final class EventNameResolverTest extends MockeryTestCase
{
    public function testImplementsEventNameResolverInterface(): void
    {
        $this->assertInstanceOf(EventNameResolverInterface::class, new EventNameResolver());
    }

    #[DataProvider('getResolveEventNameWillResolveStringEventNameData')]
    public function testResolveEventNameWillResolveStringEventName(string $eventName): void
    {
        $resolver = new EventNameResolver();

        $this->assertSame($eventName, $resolver->resolveEventName($eventName));
    }

    /**
     * @return array<mixed>
     */
    public static function getResolveEventNameWillResolveStringEventNameData(): array
    {
        return [
            ['FooEvent'],
            ['BarEvent'],
            ['HelloWorld'],
        ];
    }

    public function testResolveEventNameWillResolveObjectEventName(): void
    {
        $resolver = new EventNameResolver();

        $event = new \stdClass();

        $this->assertSame(get_class($event), $resolver->resolveEventName($event));
    }

    public function testResolveEventNameWillResolveEventNameAwareEventName(): void
    {
        $resolver = new EventNameResolver();

        $eventName = 'FooEvent';
        /** @var EventNameAwareInterface&MockInterface $event */
        $event = \Mockery::mock(EventNameAwareInterface::class);

        $event->shouldReceive('getEventName')
            ->once()
            ->andReturn($eventName);

        $this->assertSame($eventName, $resolver->resolveEventName($event));
    }
}
