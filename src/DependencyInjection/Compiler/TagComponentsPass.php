<?php

declare(strict_types=1);

namespace BuronDigital\CQSRouting\DependencyInjection\Compiler;

use BuronDigital\CQSRouting\Command\CommandHandler;
use BuronDigital\CQSRouting\DTOConstructor\DTOConstructor;
use BuronDigital\CQSRouting\DTOValidator\DTOValidator;
use BuronDigital\CQSRouting\HandlerWrapper\HandlerWrapper;
use BuronDigital\CQSRouting\Query\QueryHandler;
use BuronDigital\CQSRouting\RequestDataTransformer\RequestDataTransformer;
use BuronDigital\CQSRouting\RequestDecoder\RequestDecoder;
use BuronDigital\CQSRouting\RequestValidator\RequestValidator;
use BuronDigital\CQSRouting\ResponseConstructor\ResponseConstructor;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Tags all autoconfigured services that implement one of the interfaces of the components.
 *
 * The result is the same as with `ContainerBuilder::registerForAutoconfiguration()`. But with that, Symfony creates two additional
 * definitions for every matching service, which all following compiler passes have to process. As there are at least as many handlers as
 * endpoints, this is a relevant part of the time (and memory) needed to build the container.
 *
 * @internal
 */
final readonly class TagComponentsPass implements CompilerPassInterface
{
    /**
     * Has to run directly after the passes of Symfony that resolve classes, attributes and instanceof conditionals (priority 100) and before
     * the passes of the application (priority 0 by default), which might depend on the tags.
     */
    public const int PRIORITY = 99;

    private const array TAGS = [
        RequestValidator::class => 'cqs_routing.request_validator',
        RequestDecoder::class => 'cqs_routing.request_decoder',
        RequestDataTransformer::class => 'cqs_routing.request_data_transformer',
        DTOConstructor::class => 'cqs_routing.dto_constructor',
        DTOValidator::class => 'cqs_routing.dto_validator',
        HandlerWrapper::class => 'cqs_routing.handler_wrapper',
        CommandHandler::class => 'cqs_routing.command_handler',
        QueryHandler::class => 'cqs_routing.query_handler',
        ResponseConstructor::class => 'cqs_routing.response_constructor',
    ];

    #[\Override]
    public function process(ContainerBuilder $container): void
    {
        foreach ($container->getDefinitions() as $definition) {
            if (!$definition->isAutoconfigured()
                || $definition->isAbstract()
                // Like Symfony, which doesn't add tags from autoconfiguration to decorators.
                || $definition->getDecoratedService() !== null
            ) {
                continue;
            }

            /** @var string|null $class */
            $class = $container->getParameterBag()->resolveValue($definition->getClass());

            // Not every class can be loaded, for example when it depends on a package that isn't installed.
            $reflectionClass = $container->getReflectionClass($class, false);
            if ($reflectionClass === null) {
                continue;
            }

            foreach (self::TAGS as $interface => $tag) {
                if ($reflectionClass->implementsInterface($interface)
                    && !$definition->hasTag($tag)
                ) {
                    $definition->addTag($tag);
                }
            }
        }
    }
}
