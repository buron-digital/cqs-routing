<?php

declare(strict_types=1);

namespace BuronDigital\CQSRouting;

use BuronDigital\CQSRouting\DependencyInjection\Compiler\RemoveDTODefinitionsPass;
use BuronDigital\CQSRouting\DependencyInjection\Compiler\TagComponentsPass;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\Bundle;

final class CQSRoutingBundle extends Bundle
{
    #[\Override]
    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        $container->addCompilerPass(
            new RemoveDTODefinitionsPass(),
            PassConfig::TYPE_BEFORE_OPTIMIZATION,
            RemoveDTODefinitionsPass::PRIORITY,
        );
        $container->addCompilerPass(
            new TagComponentsPass(),
            PassConfig::TYPE_BEFORE_OPTIMIZATION,
            TagComponentsPass::PRIORITY,
        );
    }
}
