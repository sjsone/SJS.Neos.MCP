<?php

declare(strict_types=1);

namespace SJS\Neos\MCP\Service;

use Neos\ContentRepository\Core\SharedModel\ContentRepository\ContentRepositoryId;
use Neos\ContentRepository\Core\SharedModel\Workspace\Workspaces;
use Neos\Flow\Annotations as Flow;
use Neos\Flow\Security\Policy\PolicyService;
use Neos\Neos\Domain\Model\User;
use Neos\Neos\Security\Authorization\ContentRepositoryAuthorizationService;
use Neos\Party\Domain\Repository\PartyRepository;
use SJS\Flow\MCP\Domain\Connection\ServerContext;
use SJS\Neos\MCP\Domain\ValueObject\WorkspaceOperation;

#[Flow\Scope('singleton')]
class WorkspaceArgumentService
{
    #[Flow\Inject]
    protected ContentRepositoryAuthorizationService $authorizationService;

    #[Flow\Inject]
    protected PartyRepository $partyRepository;

    #[Flow\Inject]
    protected PolicyService $policyService;

    /** @return list<string> */
    public function getNames(ServerContext $context, ContentRepositoryId $contentRepositoryId, Workspaces $workspaces, WorkspaceOperation $operation): array
    {
        // Use the bearer account, including inherited roles, rather than other browser-session accounts.
        $account = $context->connection->account;
        $roles = [];
        foreach (['Neos.Flow:Everybody', 'Neos.Flow:AuthenticatedUser'] as $identifier) {
            $roles[$identifier] = $this->policyService->getRole($identifier);
        }
        foreach ($account->getRoles() as $role) {
            $roles[$role->getIdentifier()] = $role;
            $roles = \array_merge($roles, $role->getAllParentRoles());
        }
        $party = $this->partyRepository->findOneHavingAccount($account);
        $userId = $party instanceof User ? $party->getId() : null;
        $permissions = [];
        foreach ($workspaces as $workspace) {
            $permissions[$workspace->workspaceName->value] = $this->authorizationService->getWorkspacePermissions(
                $contentRepositoryId, $workspace->workspaceName, $roles, $userId
            );
        }

        $names = [];
        foreach ($workspaces as $workspace) {
            $permission = $permissions[$workspace->workspaceName->value];
            $basePermission = $workspace->baseWorkspaceName === null ? null : ($permissions[$workspace->baseWorkspaceName->value] ?? null);
            $allowed = match ($operation) {
                WorkspaceOperation::Read => $permission->read,
                WorkspaceOperation::InspectChanges => !$workspace->isRootWorkspace() && $permission->read,
                WorkspaceOperation::Write => !$workspace->isRootWorkspace() && $permission->write,
                WorkspaceOperation::Publish => !$workspace->isRootWorkspace() && $permission->write && ($basePermission?->write ?? false),
                WorkspaceOperation::Delete => !$workspace->isRootWorkspace() && $permission->manage && $workspaces->getDependantWorkspaces($workspace->workspaceName)->isEmpty(),
            };
            if ($allowed) {
                $names[] = $workspace->workspaceName->value;
            }
        }
        \sort($names, SORT_STRING);
        return $names;
    }
}
