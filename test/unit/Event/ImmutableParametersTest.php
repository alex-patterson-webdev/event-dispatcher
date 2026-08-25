<?php

declare(strict_types=1);

namespace ArpTest\EventDispatcher\Event;

use Arp\EventDispatcher\Event\ImmutableParameters;
use Arp\EventDispatcher\Event\Parameters;
use Arp\EventDispatcher\Event\ParametersInterface;
use Mockery\Adapter\Phpunit\MockeryTestCase;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(ImmutableParameters::class)]
final class ImmutableParametersTest extends MockeryTestCase
{
    private ParametersInterface&MockInterface $parameters;

    public function setUp(): void
    {
        $this->parameters = \Mockery::mock(ParametersInterface::class);
    }

    public function testImplementsParametersInterface(): void
    {
        $params = new ImmutableParameters($this->parameters);

        $this->assertInstanceOf(ParametersInterface::class, $params);
    }

    public function testImplementsArrayAccess(): void
    {
        $params = new ImmutableParameters($this->parameters);

        $this->assertInstanceOf(\ArrayAccess::class, $params);
    }

    public function testGetParamsReturnsWrappedParameters(): void
    {
        $data = [
            'hello' => 123,
        ];

        $this->parameters->shouldReceive('getParams')
            ->once()
            ->andReturn($data);

        $params = new ImmutableParameters($this->parameters);

        $this->assertSame($data, $params->getParams());
    }

    public function testSetParamsPerformsNoModifications(): void
    {
        $data = ['hello' => 123];
        $params = new ImmutableParameters(new Parameters($data));

        $params->setParams(['foo' => 'bar']);

        $this->assertSame($data, $params->getParams());
    }

    public function testCountWillReturnParameterCount(): void
    {
        $parameters = new ImmutableParameters($this->parameters);

        $this->parameters->shouldReceive('count')
            ->once()
            ->andReturn(5);

        $this->assertSame(5, $parameters->count());
    }

    public function testIsEmptyReturnsTrueForEmptyCollection(): void
    {
        $immutableParameters = new ImmutableParameters(new Parameters([]));

        $this->assertTrue($immutableParameters->isEmpty());
    }

    public function testIsEmptyReturnsFalseForPopulatedCollection(): void
    {
        $immutableParameters = new ImmutableParameters(
            new Parameters(
                [
                    'foo' => 123,
                ],
            ),
        );

        $this->assertFalse($immutableParameters->isEmpty());
    }

    public function testHasParamWillProxyToInternalParametersCollection(): void
    {
        $immutableParameters = new ImmutableParameters(
            new Parameters(
                [
                    'foo' => 123,
                    'bar' => true,
                ],
            ),
        );

        $actual = [
            $immutableParameters->hasParam('foo'),
            $immutableParameters->hasParam('bar'),
            $immutableParameters->hasParam('baz'),
        ];

        $this->assertSame([true, true, false], $actual);
    }

    public function testGetParamWillProxyToInternalParametersCollection(): void
    {
        $immutableParameters = new ImmutableParameters(
            new Parameters(
                [
                    'foo' => 456,
                    'bar' => 'Hello World!',
                ],
            ),
        );

        $actual = [
            $immutableParameters->getParam('foo'),
            $immutableParameters->getParam('bar'),
            $immutableParameters->getParam('baz'),
            $immutableParameters->getParam('baz', false),
            $immutableParameters->getParam('test', 123),
        ];

        $this->assertSame([456, 'Hello World!', null, false, 123], $actual);
    }

    public function testRemoveParamWillReturnFalse(): void
    {
        $params = ['test' => 123];

        $immutableParameters = new ImmutableParameters(new Parameters($params));

        $this->assertFalse($immutableParameters->removeParam('test'));
        $this->assertSame($params, $immutableParameters->getParams());
    }

    public function testGetKeysWillProxyToInternalParametersCollection(): void
    {
        $params = [
            'foo' => 'Hello',
            'bar' => 'test',
            'baz' => 123,
        ];

        $immutableParameters = new ImmutableParameters(new Parameters($params));

        $this->assertSame(array_keys($params), $immutableParameters->getKeys());
    }

    public function testGetValuesWillProxyToInternalParametersCollection(): void
    {
        $params = [
            'foo' => 'Hello',
            'bar' => 'test',
            'baz' => 123,
        ];

        $immutableParameters = new ImmutableParameters(new Parameters($params));

        $this->assertSame(array_values($params), $immutableParameters->getValues());
    }

    public function testGetIteratorWillProxyToInternalParametersCollection(): void
    {
        $iterator = new \ArrayIterator(
            [
                'foo' => 'Hello',
                'bar' => 'test',
                'baz' => 123,
            ],
        );

        $this->parameters->shouldReceive('getIterator')
            ->once()
            ->andReturn($iterator);

        $immutableParameters = new ImmutableParameters($this->parameters);

        $this->assertSame($iterator, $immutableParameters->getIterator());
    }

    public function testOffsetExistsWillProxyToInternalParametersCollection(): void
    {
        $params = [
            'foo' => 'Hello',
            'bar' => 'test',
            'baz' => 123,
        ];

        $immutableParameters = new ImmutableParameters(new Parameters($params));

        $actual = [
            isset($immutableParameters['foo']),
            isset($immutableParameters['bar']),
            isset($immutableParameters['test']),
        ];

        $this->assertSame([true, true, false], $actual);
    }

    public function testOffsetGetWillProxyToInternalParametersCollection(): void
    {
        $params = [
            'foo' => 'testing',
            'bar' => 999,
            'baz' => 3.14,
        ];

        $immutableParameters = new ImmutableParameters(new Parameters($params));

        $actual = [
            $immutableParameters['foo'],
            $immutableParameters['bar'],
            $immutableParameters['baz'],
            $immutableParameters['test'],
        ];

        $this->assertSame(['testing', 999, 3.14, null], $actual);
    }

    public function testSetParamPerformsNoModifications(): void
    {
        $data = [
            'foo' => 123,
            'bar' => 'test',
        ];

        $params = new ImmutableParameters(new Parameters($data));

        $params->setParam('foo', true);
        $params->setParam('baz', 'Testing setter');
        $actual = [$params->getParam('foo'), $params->hasParam('baz'), $params->getParams()];

        $this->assertSame([123, false, $data], $actual);
    }

    public function testOffsetSetParamPerformsNoModifications(): void
    {
        $data = [
            'foo' => 456,
            'bar' => 'test123',
        ];

        $params = new ImmutableParameters(new Parameters($data));

        $params->offsetSet('foo', true);
        $params->offsetSet('baz', 'Testing setter');
        $actual = [$params->getParam('foo'), $params->hasParam('baz'), $params->getParams()];

        $this->assertSame([456, false, $data], $actual);
    }

    public function testInvalidSetOperationsPerformNoModifications(): void
    {
        $data = [
            'foo' => 456,
            'bar' => 'test123',
        ];

        $params = new ImmutableParameters(new Parameters($data));

        $params->setParams([0 => 'zero']);
        $params->offsetSet(0, 'zero');

        $this->assertSame($data, $params->getParams());
    }

    public function testRemoveParamsWillPerformsNoModifications(): void
    {
        $data = [
            'foo' => 123,
            'bar' => 'test',
            'baz' => true,
        ];

        $params = new ImmutableParameters(new Parameters($data));

        $params->removeParams(['foo', 'baz']);
        $params->removeParams(['baz']);

        $actual = [$params->hasParam('foo'), $params->getParams()];

        $this->assertSame([true, $data], $actual);
    }

    public function testOffsetUnsetWillPerformsNoModifications(): void
    {
        $data = [
            'foo' => 123,
            'bar' => 'test',
            'baz' => true,
        ];

        $params = new ImmutableParameters(new Parameters($data));

        $params->offsetUnset('foo');
        $params->offsetUnset('baz');

        $actual = [$params->hasParam('foo'), $params->hasParam('baz'), $params->getParams()];

        $this->assertSame([true, true, $data], $actual);
    }
}
