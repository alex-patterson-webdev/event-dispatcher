<?php

declare(strict_types=1);

namespace ArpTest\EventDispatcher\Listener;

use Arp\EventDispatcher\Listener\Exception\EventListenerException;
use Arp\EventDispatcher\Listener\LazyListener;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\ExpectationFailedException;
use Mockery\Adapter\Phpunit\MockeryTestCase;

#[CoversClass(LazyListener::class)]
final class LazyListenerTest extends MockeryTestCase
{
    public function testInvokeMethodMakesListenerCallable(): void
    {
        $listener = new LazyListener(
            static function () {
            },
        );

        $this->assertInstanceOf(LazyListener::class, $listener);
    }

    /**
     * @throws EventListenerException
     */
    public function testInvokeWillThrowEventListenerExceptionIfTheFactoryMethodIsNotCallable(): void
    {
        $event = new \stdClass();
        $factory = new \stdClass();

        $lazyListener = new LazyListener($factory);

        $this->expectException(EventListenerException::class);
        $this->expectExceptionMessage(
            sprintf(
                'The method \'%s\' is not callable for lazy load factory \'%s\'',
                '__invoke',
                \stdClass::class,
            ),
        );

        $lazyListener($event);
    }

    /**
     * @throws EventListenerException
     */
    public function testInvokeWillThrowEventListenerExceptionIfTheListenerMethodIsNotCallable(): void
    {
        $event = new \stdClass();
        $listener = new \stdClass();
        $factory = static fn () => $listener;

        $lazyListener = new LazyListener($factory);

        $this->expectException(EventListenerException::class);
        $this->expectExceptionMessage(
            sprintf(
                'The method \'%s\' is not callable for lazy load event listener \'%s\'',
                '__invoke',
                \stdClass::class,
            ),
        );

        $lazyListener($event);
    }

    /**
     * @throws EventListenerException
     * @throws ExpectationFailedException
     */
    #[DataProvider('getLazyListenerWillCreateAndDispatchEventData')]
    public function testInvokeCreatesListenerAndReturnsDispatchResult(
        mixed $expected,
        callable|object $factory,
        ?string $factoryMethod = null,
        ?string $listenerMethod = null,
    ): void {
        $event = new \stdClass();
        $lazyListener = new LazyListener($factory, $factoryMethod, $listenerMethod);

        $this->assertSame($expected, $lazyListener($event));
    }

    public function testExplicitFactoryMethodTakesPrecedenceOverInvokableFactory(): void
    {
        $factory = new class () {
            public function __invoke(): callable
            {
                return static fn () => 'from-invoke';
            }

            public function create(): callable
            {
                return static fn () => 'from-create';
            }
        };

        $lazyListener = new LazyListener($factory, 'create');

        $this->assertSame('from-create', $lazyListener(new \stdClass()));
    }

    public function testExplicitListenerMethodTakesPrecedenceOverInvokableListener(): void
    {
        $listener = new class () {
            public function __invoke(object $event): string
            {
                return 'from-invoke';
            }

            public function handle(object $event): string
            {
                return 'from-handle';
            }
        };

        $lazyListener = new LazyListener(static fn () => $listener, null, 'handle');

        $this->assertSame('from-handle', $lazyListener(new \stdClass()));
    }

    public function testInvokeWillThrowEventListenerExceptionIfTheExplicitListenerMethodIsMissing(): void
    {
        $listener = static fn (): string => 'from-closure';

        $lazyListener = new LazyListener(static fn () => $listener, null, 'handle');

        $this->expectException(EventListenerException::class);
        $this->expectExceptionMessage(
            'The method \'handle\' is not callable for lazy load event listener \'Closure\'',
        );

        $lazyListener(new \stdClass());
    }

    public function testInvokableListenerIsCalledWithoutListenerMethod(): void
    {
        $listener = new class () {
            public function __invoke(object $event): string
            {
                return 'from-invoke';
            }
        };

        $lazyListener = new LazyListener(static fn () => $listener);

        $this->assertSame('from-invoke', $lazyListener(new \stdClass()));
    }

    /**
     * @return array<mixed>
     */
    public static function getLazyListenerWillCreateAndDispatchEventData(): array
    {
        $factory1 = new class () {
            public function create(): callable
            {
                return static fn () => 'hello123';
            }
        };

        $listener1 = new class () {
            public function doSomething(object $event): string
            {
                return 'test123';
            }
        };

        $factory2 = new class ($listener1) {
            private readonly object $listener;

            public function __construct(object $listener)
            {
                $this->listener = $listener;
            }

            public function create(): object
            {
                return $this->listener;
            }
        };

        return [
            [
                'hello123',
                static fn () => static fn () => 'hello123',
            ],

            [
                'hello123',
                $factory1,
                'create',
            ],

            [
                'test123',
                $factory2,
                'create',
                'doSomething',
            ],
        ];
    }
}
