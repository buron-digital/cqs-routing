<?php

declare(strict_types=1);

namespace BuronDigital\CQSRouting\DependencyInjection\Compiler;

use BuronDigital\CQSRouting\CQSRoutingBundle;
use BuronDigital\CQSRouting\Query\QueryHandler;
use BuronDigital\CQSRouting\RequestDecoder\JsonRequestDecoder;
use BuronDigital\CQSRouting\ResponseConstructor\EmptyResponseConstructor;
use BuronDigital\CQSRouting\Test\Application\AddActionIdRequestDataTransformer;
use BuronDigital\CQSRouting\Test\Application\ConnectionTransactionWrapper;
use BuronDigital\CQSRouting\Test\Application\UserIdValidator;
use BuronDigital\CQSRouting\Test\Domain\Tasks\ReadSide\GetTasks\GetTasksQueryHandler;
use BuronDigital\CQSRouting\Test\Domain\Tasks\WriteSide\CreateTask\CreateTaskCommandHandler;
use BuronDigital\CQSRouting\Test\Domain\Tasks\WriteSide\CreateTask\CreateTaskDTOConstructor;
use BuronDigital\CQSRouting\Test\RequestValidator\GuardAgainstTokenInHeaderRequestValidator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;

#[CoversClass(TagComponentsPass::class)]
#[CoversClass(CQSRoutingBundle::class)]
final class TagComponentsPassTest extends TestCase
{
    /**
     * @param class-string $class
     */
    #[Test]
    #[DataProvider('components')]
    public function component_is_tagged(string $class, string $tag): void
    {
        // -- Arrange
        $container = self::container();
        $container->register($class)->setAutoconfigured(true);

        // -- Act
        $container->compile();

        // -- Assert
        $tags = array_filter(
            $container->getDefinition($class)->getTags(),
            static fn (string $name): bool => str_starts_with($name, 'cqs_routing.'),
            ARRAY_FILTER_USE_KEY,
        );
        self::assertSame([$tag => [[]]], $tags);
    }

    /**
     * @return array<string, array{class-string, string}>
     */
    public static function components(): array
    {
        return [
            'request validator' => [GuardAgainstTokenInHeaderRequestValidator::class, 'cqs_routing.request_validator'],
            'request decoder' => [JsonRequestDecoder::class, 'cqs_routing.request_decoder'],
            'request data transformer' => [AddActionIdRequestDataTransformer::class, 'cqs_routing.request_data_transformer'],
            'dto constructor' => [CreateTaskDTOConstructor::class, 'cqs_routing.dto_constructor'],
            'dto validator' => [UserIdValidator::class, 'cqs_routing.dto_validator'],
            'handler wrapper' => [ConnectionTransactionWrapper::class, 'cqs_routing.handler_wrapper'],
            'command handler' => [CreateTaskCommandHandler::class, 'cqs_routing.command_handler'],
            'query handler' => [GetTasksQueryHandler::class, 'cqs_routing.query_handler'],
            'response constructor' => [EmptyResponseConstructor::class, 'cqs_routing.response_constructor'],
        ];
    }

    #[Test]
    public function class_from_parameter_is_tagged(): void
    {
        // -- Arrange
        $container = self::container();
        $container->setParameter('decoder.class', JsonRequestDecoder::class);
        $container->register('decoder', '%decoder.class%')->setAutoconfigured(true);

        // -- Act
        $container->compile();

        // -- Assert
        self::assertTrue($container->getDefinition('decoder')->hasTag('cqs_routing.request_decoder'));
    }

    #[Test]
    public function existing_tag_is_not_duplicated(): void
    {
        // -- Arrange
        $container = self::container();
        $container->register(JsonRequestDecoder::class)
            ->setAutoconfigured(true)
            ->addTag('cqs_routing.request_decoder');

        // -- Act
        $container->compile();

        // -- Assert
        self::assertCount(1, $container->getDefinition(JsonRequestDecoder::class)->getTag('cqs_routing.request_decoder'));
    }

    #[Test]
    public function component_with_other_autoconfiguration_is_tagged(): void
    {
        // -- Arrange
        $container = self::container();
        $container->registerForAutoconfiguration(QueryHandler::class)->addTag('app.query_handler');
        $container->register(GetTasksQueryHandler::class)->setAutoconfigured(true);

        // -- Act
        $container->compile();

        // -- Assert
        $definition = $container->getDefinition(GetTasksQueryHandler::class);
        self::assertTrue($definition->hasTag('app.query_handler'));
        self::assertTrue($definition->hasTag('cqs_routing.query_handler'));
    }

    #[Test]
    public function irrelevant_definitions_are_not_tagged(): void
    {
        // -- Arrange
        $container = self::container();
        $container->register('not_autoconfigured', JsonRequestDecoder::class);
        $container->register('decorator', JsonRequestDecoder::class)
            ->setAutoconfigured(true)
            ->setDecoratedService('not_autoconfigured');
        $container->register('abstract', JsonRequestDecoder::class)
            ->setAutoconfigured(true)
            ->setAbstract(true);
        $container->setDefinition('child_without_class', new ChildDefinition('not_autoconfigured'))
            ->setAutoconfigured(true);
        $container->register('missing_class', 'App\Missing')->setAutoconfigured(true);
        $container->register('no_component', \ArrayObject::class)->setAutoconfigured(true);

        // -- Act
        new TagComponentsPass()->process($container);

        // -- Assert
        self::assertCount(0, $container->findTaggedServiceIds('cqs_routing.request_decoder'));
    }

    private static function container(): ContainerBuilder
    {
        $container = new ContainerBuilder();
        new CQSRoutingBundle()->build($container);

        // Keeps the definitions, which would be removed because they aren't used.
        $passConfig = $container->getCompilerPassConfig();
        $passConfig->setOptimizationPasses([]);
        $passConfig->setRemovingPasses([]);

        return $container;
    }
}
