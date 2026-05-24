<?php

declare(strict_types=1);

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Messages are sent as JSON and escaped where they are shown.

namespace NCanvas;

/**
 * Builds each engine service once, from the classes its constructor names.
 * What only a factory can know (a folder, a WordPress adapter) is bound.
 */
final class Container
{
    /** @var array<string, object> */
    private array $made = [];

    /** @param array<string, \Closure(self): object> $factories */
    public function __construct(private readonly array $factories)
    {
    }

    /**
     * @template T of object
     * @param class-string<T> $class
     * @return T
     */
    public function make(string $class): object
    {
        return $this->made[$class] ??= isset($this->factories[$class]) ? $this->factories[$class]($this) : $this->build($class);
    }

    private function build(string $class): object
    {
        $arguments = [];
        foreach ((new \ReflectionClass($class))->getConstructor()?->getParameters() ?? [] as $parameter) {
            $type = $parameter->getType();
            $name = $type instanceof \ReflectionNamedType && !$type->isBuiltin() ? $type->getName() : null;
            if ($name !== null && $name !== \Closure::class && (isset($this->factories[$name]) || (class_exists($name) && (new \ReflectionClass($name))->isInstantiable()))) {
                $arguments[$parameter->getName()] = $this->make($name);
            } elseif (!$parameter->isDefaultValueAvailable()) {
                throw new \LogicException("{$class} needs a factory for \${$parameter->getName()}.");
            }
        }

        return new $class(...$arguments);
    }
}
