<?php

declare(strict_types=1);

namespace Arp\EventDispatcher\Event;

/**
 * Parameter names are strings. PHP turns numeric names, such as '1', into integer keys in arrays and when iterating.
 *
 * @extends \IteratorAggregate<array-key, mixed>
 * @extends \ArrayAccess<array-key, mixed>
 */
interface ParametersInterface extends \IteratorAggregate, \Countable, \ArrayAccess
{
    public function hasParam(string $name): bool;

    public function getParam(string $name, mixed $default = null): mixed;

    /**
     * @return array<array-key, mixed>
     */
    public function getParams(): array;

    /**
     * @param array<array-key, mixed> $params
     */
    public function setParams(array $params): void;

    public function setParam(string $name, mixed $value): void;

    /**
     * @param list<int|string> $params
     */
    public function removeParams(array $params = []): void;

    public function removeParam(string $name): bool;

    public function count(): int;

    public function isEmpty(): bool;

    /**
     * @return list<string>
     */
    public function getKeys(): array;

    /**
     * @return list<mixed>
     */
    public function getValues(): array;
}
