<?php

declare(strict_types=1);

namespace ArpTest\EventDispatcher\Event;

use Arp\EventDispatcher\Event\Parameters;
use Arp\EventDispatcher\Event\ParametersInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Mockery\Adapter\Phpunit\MockeryTestCase;

#[CoversClass(Parameters::class)]
final class ParametersTest extends MockeryTestCase
{
    /**
     * Assert that the class implements the ParametersInterface
     */
    public function testImplementsParametersInterface(): void
    {
        $params = new Parameters([]);

        $this->assertInstanceOf(ParametersInterface::class, $params);
    }

    /**
     * Assert that the class implements \ArrayAccess
     */
    public function testImplementsArrayAccess(): void
    {
        $params = new Parameters([]);

        $this->assertInstanceOf(\ArrayAccess::class, $params);
    }

    /**
     * Assert that parameters can be set and fetched vis getParams() and setParams()
     *
     * @param array<mixed> $data The test case data
     */
    #[DataProvider('getGetSetParametersData')]
    public function testSetParamsReplacesParameters(array $data): void
    {
        $params = new Parameters();

        $params->setParams($data);

        $this->assertSame($data, $params->getParams());
    }

    public function testConstructorRejectsNonStringParameterKeys(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Parameter keys must be strings; int key provided');

        new Parameters(['foo' => 'bar', 0 => 'zero']);
    }

    public function testSetParamsRejectsNonStringParameterKeysWithoutChangingExistingParams(): void
    {
        $existing = ['foo' => 'bar'];
        $params = new Parameters($existing);

        try {
            $params->setParams(['baz' => 'bat', 0 => 'zero']);
        } catch (\InvalidArgumentException $e) {
            $this->assertSame('Parameter keys must be strings; int key provided', $e->getMessage());
            $this->assertSame($existing, $params->getParams());

            return;
        }

        $this->fail('Expected invalid parameter key to be rejected.');
    }

    public function testArrayAccessRejectsNonStringParameterKeys(): void
    {
        $params = new Parameters(['foo' => 'bar']);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Parameter keys must be strings; int key provided');

        $params->offsetSet(0, 'zero');
    }

    public function testRemoveParamsRejectsNonStringParameterNames(): void
    {
        $params = new Parameters(['foo' => 'bar']);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Parameter keys must be strings; int key provided');

        $params->removeParams([0]);
    }

    /**
     * @return array<mixed>
     */
    public static function getGetSetParametersData(): array
    {
        return [
            // Simple
            [
                [
                    'foo' => 'bar',
                ],
            ],

            // Extra data types
            [
                [
                    'test' => 'Red',
                    'blue' => true,
                    'Hello' => 455.667,
                ],
            ],

            // Complex data types.
            [
                [
                    'callable' => static function () {
                        return 'test';
                    },
                    'data' => [
                        'foo' => 'bar',
                        '789' => 123.456,
                    ],
                    'object' => new \stdClass(),
                ],
            ],
        ];
    }

    /**
     * Assert that parameter values can be set and get by name
     */
    public function testSetParamMakesValueAvailable(): void
    {
        $params = new Parameters([]);

        $params->setParam('foo', 123);

        $this->assertSame(123, $params->getParam('foo'));
    }

    /**
     * Assert that the default value is returned for calls to getParam() when the request parameter value cannot be
     * found within the collection
     */
    public function testGetParamReturnsDefaultForMissingParameter(): void
    {
        $params = new Parameters(['foo' => 123, 'bar' => 'Hello']);
        $defaultValue = 'default value';

        $this->assertSame($defaultValue, $params->getParam('test', $defaultValue));
    }

    /**
     * Assert that isEmpty() will return true when the params collection is empty
     */
    public function testIsEmptyReturnsTrueWhenEmpty(): void
    {
        $params = new Parameters([]);

        $this->assertTrue(
            $params->isEmpty(),
            'Method isEmpty() returned false when the params collection was empty',
        );
    }

    /**
     * Assert that getParams() will return true when the params collection is not empty
     */
    public function testIsEmptyReturnsFalseWhenNotEmpty(): void
    {
        $params = new Parameters([
            'foo' => 'bar',
            'bar' => 'baz',
        ]);

        $this->assertFalse(
            $params->isEmpty(),
            'Method isEmpty() returned true when the params collection was not empty',
        );
    }

    /**
     * Assert that the count method returns the correct count of the number of params within the collection.
     *
     * @param array<mixed> $data The data test set
     */
    #[DataProvider('getCountData')]
    public function testCountReturnsNumberOfParameters(array $data): void
    {
        $params = new Parameters($data);

        $this->assertSame(count($data), $params->count());
    }

    /**
     * @return array<mixed>
     */
    public static function getCountData(): array
    {
        return [
            [
                [],
            ],

            [
                ['foo' => 'bar'],
            ],

            [
                [
                    'foo' => 'bar',
                    'baz' => 'test',
                ],
            ],
        ];
    }

    /**
     * Assert that getValues() will return a numerically indexed array of the parameter values.
     *
     * @param array<mixed> $params The parameters that should be set.
     */
    #[DataProvider('getGetValuesWillReturnTheParametersValuesData')]
    public function testGetValuesWillReturnTheParametersValues(array $params): void
    {
        $parameters = new Parameters($params);

        $this->assertSame(array_values($params), $parameters->getValues());
    }

    /**
     * @return array<mixed>
     */
    public static function getGetValuesWillReturnTheParametersValuesData(): array
    {
        return [
            [
                [
                    'foo' => 'bar',
                    'baz' => 'boo',
                    'hello' => 'test',
                ],
            ],
        ];
    }

    /**
     * Assert that a parameter has been with calls to hasParam()
     */
    public function testHasParamReportsParameterPresence(): void
    {
        $data = [
            'foo' => 123,
            'bar' => 'baz',
            'bax' => 45,
            'null_test' => null,
        ];
        $parameters = new Parameters($data);

        $actual = [
            $parameters->hasParam('foo'),
            $parameters->hasParam('bar'),
            $parameters->hasParam('bax'),
            $parameters->hasParam('null_test'),
            $parameters->hasParam('test'),
            $parameters->hasParam('fred'),
            $parameters->hasParam('bob'),
        ];

        $this->assertSame([true, true, true, true, false, false, false], $actual);
    }

    /**
     * Assert that removeParam() with remove the provided key from the collection. If the parameter name provided
     * exists in the collection, the method should remove it and return boolean true, otherwise just return false
     */
    public function testRemoveParamDeletesNamedParameter(): void
    {
        $params = new Parameters([
            'foo' => 'bar',
            'bar' => 'baz',
            'abc' => 123,
        ]);

        $removedFoo = $params->removeParam('foo');
        $removedMissing = $params->removeParam('bob');
        $removedAbc = $params->removeParam('abc');
        $remaining = $params->getParams();

        $this->assertTrue($removedFoo);
        $this->assertFalse($removedMissing);
        $this->assertTrue($removedAbc);
        $this->assertSame(['bar' => 'baz'], $remaining);
    }

    /**
     * Assert that an array of parameters can be removed from the collection
     */
    public function testRemoveParamsDeletesNamedParameters(): void
    {
        $data = [
            'foo' => 'bar',
            'bar' => 'bsz',
            'test' => 'Hello World',
            'alex' => 'bye!',
        ];

        $params = new Parameters($data);

        $params->removeParams(['foo', 'bar']);
        unset($data['foo'], $data['bar']);

        $this->assertSame($data, $params->getParams());
    }

    /**
     * Assert that the offsetExists() method will check if the parameter is defined
     */
    public function testOffsetExistsReportsParameterPresence(): void
    {
        $params = new Parameters(['test' => 123]);

        $actual = [isset($params['test']), isset($params['hello'])];

        $this->assertSame([true, false], $actual);
    }

    /**
     * Assert that the parameters can be set and returned using the array access interface
     */
    public function testOffsetSetMakesValueAvailableThroughOffsetGet(): void
    {
        $params = new Parameters([]);

        $params['test'] = 123;
        $params['hello'] = 'Foo';

        $actual = [$params['test'], $params['hello']];

        $this->assertSame([123, 'Foo'], $actual);
    }

    /**
     * Assert that a parameter can be removed via the \ArrayAccess api
     */
    public function testOffsetUnsetDeletesParameter(): void
    {
        $data = [
            'foo' => 'fred',
            'bar' => 'bob',
            'baz' => 'alex',
        ];

        $params = new Parameters($data);

        unset($params['foo'], $data['foo']);

        $this->assertSame($data, $params->getParams());
    }

    /**
     * Assert that the getIterator() method will return an \ArrayIterator instance with a copy of the params collection
     */
    public function testGetIteratorWillReturnArrayIteratorWithParamsCollection(): void
    {
        $data = [
            'foo' => 'fred',
            'bar' => 'bob',
            'baz' => 'alex',
        ];

        $params = new Parameters($data);

        $iterator = $params->getIterator();

        $this->assertSame($data, $iterator->getArrayCopy());
    }
}
