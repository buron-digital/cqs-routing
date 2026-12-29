<?php

declare(strict_types=1);

namespace BuronDigital\CQSRouting\DependencyInjection\Compiler;

use BuronDigital\CQSRouting\Command\Command;
use BuronDigital\CQSRouting\Query\Query;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;

/**
 * Commands and queries are never services, but applications usually register them as such, because they are part of the directories that are
 * registered through a resource (like `App\: resource: '../src/*'`). Symfony drops them as unused at the end of the compilation, but until
 * then, every compiler pass has to process them. Removing them first reduces the time (and memory) needed to build the container.
 *
 * Only definitions that nothing else could be interested in are removed. Everything that was configured in any way is kept.
 *
 * @internal
 */
final readonly class RemoveDTODefinitionsPass implements CompilerPassInterface
{
    /** Has to run before the passes of Symfony that resolve classes, attributes and instanceof conditionals (priority 100). */
    public const int PRIORITY = 200;

    #[\Override]
    public function process(ContainerBuilder $container): void
    {
        $aliasedIds = [];
        foreach ($container->getAliases() as $alias) {
            $aliasedIds[(string) $alias] = true;
        }

        $autoconfiguredInterfaces = $container->getAutoconfiguredInstanceof();

        foreach ($container->getDefinitions() as $id => $definition) {
            $class = $definition->getClass() ?? $id;

            // Classes registered through a resource are already loaded. Others aren't loaded just for this check.
            if (!class_exists($class, false)
                || (!is_subclass_of($class, Command::class) && !is_subclass_of($class, Query::class))
            ) {
                continue;
            }

            if (isset($aliasedIds[$id])
                || self::isConfigured($definition)
                || self::hasMatchingConditional($class, $autoconfiguredInterfaces + $definition->getInstanceofConditionals())
                || self::hasAttributes($class)
            ) {
                continue;
            }

            $container->removeDefinition($id);
        }
    }

    private static function isConfigured(Definition $definition): bool
    {
        return $definition instanceof ChildDefinition
            || $definition->isPublic()
            || $definition->isSynthetic()
            || $definition->isAbstract()
            || $definition->getTags() !== []
            || $definition->getArguments() !== []
            || $definition->getProperties() !== []
            || $definition->getMethodCalls() !== []
            || $definition->getFactory() !== null
            || $definition->getConfigurator() !== null
            || $definition->getDecoratedService() !== null;
    }

    /**
     * @param class-string                    $class
     * @param array<string, Definition|mixed> $conditionals
     */
    private static function hasMatchingConditional(string $class, array $conditionals): bool
    {
        /** @var class-string $type */
        foreach (array_keys($conditionals) as $type) {
            if (is_a($class, $type, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Attributes can be evaluated by other compiler passes. For example, Symfony collects the metadata of the serializer and validator
     * through the definitions of the classes with the relevant attributes.
     *
     * @param class-string $class
     */
    private static function hasAttributes(string $class): bool
    {
        $reflectionClass = new \ReflectionClass($class);
        do {
            if ($reflectionClass->getAttributes() !== []) {
                return true;
            }

            foreach ($reflectionClass->getProperties() as $property) {
                if ($property->getAttributes() !== []) {
                    return true;
                }
            }

            foreach ($reflectionClass->getMethods() as $method) {
                if ($method->getAttributes() !== []) {
                    return true;
                }

                foreach ($method->getParameters() as $parameter) {
                    if ($parameter->getAttributes() !== []) {
                        return true;
                    }
                }
            }

            $reflectionClass = $reflectionClass->getParentClass();
        } while ($reflectionClass !== false);

        return false;
    }
}
