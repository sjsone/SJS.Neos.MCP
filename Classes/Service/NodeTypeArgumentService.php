<?php

declare(strict_types=1);

namespace SJS\Neos\MCP\Service;

use Neos\ContentRepository\Core\NodeType\NodeTypeManager;
use Neos\ContentRepository\Core\NodeType\NodeTypeName;
use Neos\Flow\Annotations as Flow;

#[Flow\Scope('singleton')]
class NodeTypeArgumentService
{
    /** @return list<string> */
    public function getNames(NodeTypeManager $manager, ?string $baseType = null, bool $includeAbstract = true): array
    {
        $names = [];
        foreach ($manager->getNodeTypes($includeAbstract) as $nodeType) {
            if ($baseType === null || $nodeType->isOfType(NodeTypeName::fromString($baseType))) {
                $names[] = $nodeType->name->value;
            }
        }
        \sort($names, SORT_STRING);
        return $names;
    }
}
