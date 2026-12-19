<?php

declare(strict_types=1);

namespace SJS\Neos\MCP\Domain\ValueObject;

use Neos\Flow\Annotations as Flow;

#[Flow\Proxy(false)]
enum WorkspaceOperation
{
    case Read;
    case InspectChanges;
    case Write;
    case Publish;
    case Delete;
}
