<?php

declare(strict_types=1);

namespace BuronDigital\CQSRouting\DependencyInjection\Compiler;

use BuronDigital\CQSRouting\Command\Command;
use BuronDigital\CQSRouting\Test\Domain\Tasks\ReadSide\GetTasks\GetTasksQuery;
use BuronDigital\CQSRouting\Test\Domain\Tasks\ReadSide\GetTasks\GetTasksQueryHandler;
use BuronDigital\CQSRouting\Test\Domain\Tasks\WriteSide\CreateTask\CreateTaskCommand;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\Serializer\Attribute\Groups;

#[CoversClass(RemoveDTODefinitionsPass::class)]
final class RemoveDTODefinitionsPassTest extends TestCase
{
    #[\Override]
    protected function setUp(): void
    {
        parent::setUp();

        // Classes that are registered through a resource are loaded at this point.
        class_exists(CreateTaskCommand::class);
        class_exists(CreateTaskWithClassAttributeCommand::class);
        class_exists(CreateTaskWithMethodAttributeCommand::class);
        class_exists(CreateTaskWithParameterAttributeCommand::class);
        class_exists(CreateTaskWithPropertyAttributeCommand::class);
        class_exists(GetTasksQuery::class);
        class_exists(GetTasksQueryHandler::class);
    }

    #[Test]
    public function commands_and_queries_are_removed(): void
    {
        // -- Arrange
        $container = new ContainerBuilder();
        $container->register(CreateTaskCommand::class, CreateTaskCommand::class)->setAutowired(true)->setAutoconfigured(true);
        $container->register(GetTasksQuery::class)->setAutowired(true)->setAutoconfigured(true);
        $container->register(GetTasksQueryHandler::class)->setAutowired(true)->setAutoconfigured(true);

        // -- Act
        new RemoveDTODefinitionsPass()->process($container);

        // -- Assert
        self::assertFalse($container->hasDefinition(CreateTaskCommand::class));
        self::assertFalse($container->hasDefinition(GetTasksQuery::class));
        self::assertTrue($container->hasDefinition(GetTasksQueryHandler::class));
    }

    #[Test]
    #[DataProvider('configuredDefinitions')]
    public function configured_definition_is_kept(Definition $definition): void
    {
        // -- Arrange
        $container = new ContainerBuilder();
        $container->setDefinition(CreateTaskCommand::class, $definition);

        // -- Act
        new RemoveDTODefinitionsPass()->process($container);

        // -- Assert
        self::assertTrue($container->hasDefinition(CreateTaskCommand::class));
    }

    /**
     * @return array<string, array{Definition}>
     */
    public static function configuredDefinitions(): array
    {
        $definition = static fn (): Definition => new Definition(CreateTaskCommand::class);

        return [
            'child' => [new ChildDefinition('parent')->setClass(CreateTaskCommand::class)],
            'public' => [$definition()->setPublic(true)],
            'synthetic' => [$definition()->setSynthetic(true)],
            'abstract' => [$definition()->setAbstract(true)],
            'tag' => [$definition()->addTag('app.dto')],
            'argument' => [$definition()->setArgument('$title', 'Title')],
            'property' => [$definition()->setProperty('title', 'Title')],
            'method call' => [$definition()->addMethodCall('setTitle')],
            'factory' => [$definition()->setFactory('factory')],
            'configurator' => [$definition()->setConfigurator('configurator')],
            'decorator' => [$definition()->setDecoratedService('decorated')],
            'instanceof conditional' => [$definition()->setInstanceofConditionals([Command::class => new ChildDefinition('')])],
        ];
    }

    #[Test]
    #[DataProvider('commandsWithAttribute')]
    public function definition_with_attribute_is_kept(Command $command): void
    {
        // -- Arrange
        $container = new ContainerBuilder();
        $container->register('command', $command::class);

        // -- Act
        new RemoveDTODefinitionsPass()->process($container);

        // -- Assert
        self::assertTrue($container->hasDefinition('command'));
    }

    /**
     * @return array<string, array{Command}>
     */
    public static function commandsWithAttribute(): array
    {
        return [
            'class' => [new #[Groups('task')] class implements Command {}],
            'property' => [new class implements Command {
                #[Groups('task')]
                public string $title = '';
            }],
            'method' => [new class implements Command {
                #[Groups('task')]
                public function getTitle(): string
                {
                    return '';
                }
            }],
            'parameter' => [new class implements Command {
                public function setTitle(#[\SensitiveParameter] string $title): void
                {
                }
            }],
        ];
    }

    #[Test]
    public function definition_with_autoconfiguration_of_application_is_kept(): void
    {
        // -- Arrange
        $container = new ContainerBuilder();
        $container->registerForAutoconfiguration(Command::class)->addTag('app.command');
        $container->register(CreateTaskCommand::class)->setAutoconfigured(true);

        // -- Act
        new RemoveDTODefinitionsPass()->process($container);

        // -- Assert
        self::assertTrue($container->hasDefinition(CreateTaskCommand::class));
    }

    #[Test]
    public function definition_with_alias_is_kept(): void
    {
        // -- Arrange
        $container = new ContainerBuilder();
        $container->register(CreateTaskCommand::class);
        $container->setAlias(Command::class, CreateTaskCommand::class);

        // -- Act
        new RemoveDTODefinitionsPass()->process($container);

        // -- Assert
        self::assertTrue($container->hasDefinition(CreateTaskCommand::class));
    }
}
