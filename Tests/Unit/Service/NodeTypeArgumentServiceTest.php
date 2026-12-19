<?php

declare(strict_types=1);

namespace SJS\Neos\MCP\Tests\Unit\Service;

use Neos\ContentRepository\Core\NodeType\NodeTypeManager;
use PHPUnit\Framework\TestCase;
use SJS\Neos\MCP\Service\NodeTypeArgumentService;

final class NodeTypeArgumentServiceTest extends TestCase
{
    public function testCreationChoicesExcludeAbstractAndUnrelatedNodeTypes(): void
    {
        $manager = NodeTypeManager::createFromArrayConfiguration([
            'Example:Content' => ['abstract' => true],
            'Example:Text' => ['superTypes' => ['Example:Content' => true]],
            'Example:Document' => [],
        ]);
        $service = new NodeTypeArgumentService();
        self::assertSame(['Example:Text'], $service->getNames($manager, 'Example:Content', false));
        self::assertSame(['Example:Content', 'Example:Text'], $service->getNames($manager, 'Example:Content'));
        self::assertSame(['Example:Content', 'Example:Document', 'Example:Text', 'Neos.ContentRepository:Root'], $service->getNames($manager));
    }
}
