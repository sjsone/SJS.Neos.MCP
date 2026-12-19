<?php

declare(strict_types=1);

namespace SJS\Neos\MCP\Tests\Unit\Service;

use Neos\ContentRepository\Core\SharedModel\ContentRepository\ContentRepositoryId;
use Neos\ContentRepository\Core\SharedModel\Workspace\ContentStreamId;
use Neos\ContentRepository\Core\SharedModel\Workspace\Workspace;
use Neos\ContentRepository\Core\SharedModel\Workspace\WorkspaceName;
use Neos\ContentRepository\Core\SharedModel\Workspace\Workspaces;
use Neos\ContentRepository\Core\SharedModel\Workspace\WorkspaceStatus;
use Neos\Flow\Mvc\ActionRequest;
use Neos\Flow\Security\Account;
use Neos\Flow\Security\Policy\PolicyService;
use Neos\Flow\Security\Policy\Role;
use Neos\Neos\Domain\Model\User;
use Neos\Neos\Domain\Model\UserId;
use Neos\Neos\Domain\Repository\WorkspaceMetadataAndRoleRepository;
use Neos\Flow\Security\Authorization\PrivilegeManagerInterface;
use Doctrine\DBAL\Connection as DbalConnection;
use Neos\Neos\Security\Authorization\ContentRepositoryAuthorizationService;
use Neos\Party\Domain\Repository\PartyRepository;
use PHPUnit\Framework\TestCase;
use SJS\Flow\MCP\Domain\Connection\Connection;
use SJS\Flow\MCP\Domain\Connection\ServerContext;
use SJS\Neos\MCP\Domain\ValueObject\WorkspaceOperation;
use SJS\Neos\MCP\Service\WorkspaceArgumentService;

final class WorkspaceArgumentServiceTest extends TestCase
{
    public function testChoicesRespectSourceBaseAndManagementPermissionsForTheBearerAccount(): void
    {
        $account = new Account();
        $account->setRoles([new Role('Example:Agent', [new Role('Example:Editor')])]);
        $context = new ServerContext(new Connection('agent', $account, ''), $this->createMock(ActionRequest::class));
        $userId = UserId::fromString('agent-user');
        $user = $this->createMock(User::class);
        $user->method('getId')->willReturn($userId);
        $partyRepository = $this->createMock(PartyRepository::class);
        $partyRepository->method('findOneHavingAccount')->with($account)->willReturn($user);
        $policyService = $this->createMock(PolicyService::class);
        $policyService->method('getRole')->willReturnCallback(static fn(string $id): Role => new Role($id));
        $workspaceRoles = [
            'live' => 'COLLABORATOR',
            'editorial' => 'MANAGER',
            'hidden' => false,
            'locked' => 'VIEWER',
            'staging' => 'MANAGER',
            'child' => 'VIEWER',
        ];
        $dbal = $this->createMock(DbalConnection::class);
        $dbal->method('fetchAssociative')->willReturnCallback(static function ($sql, array $parameters): array|false {
            if ($parameters['workspaceName'] !== 'personal') {
                return false;
            }
            return ['title' => 'Personal', 'description' => '', 'classification' => 'PERSONAL', 'owner_user_id' => 'agent-user'];
        });
        $dbal->method('fetchOne')->willReturnCallback(static function ($sql, array $parameters) use ($workspaceRoles): string|false {
            self::assertContains('agent-user', $parameters['userSubjectValues']);
            self::assertContains('Example:Editor', $parameters['groupSubjectValues']);
            self::assertNotContains('Neos.Neos:Administrator', $parameters['groupSubjectValues']);
            return $workspaceRoles[$parameters['workspaceName']] ?? false;
        });
        $authorization = new ContentRepositoryAuthorizationService(
            new WorkspaceMetadataAndRoleRepository($dbal), $policyService, $this->createMock(PrivilegeManagerInterface::class)
        );
        $service = new WorkspaceArgumentService();
        foreach (['authorizationService' => $authorization, 'partyRepository' => $partyRepository, 'policyService' => $policyService] as $property => $value) {
            (new \ReflectionProperty(WorkspaceArgumentService::class, $property))->setValue($service, $value);
        }
        $workspaces = [];
        foreach (['live' => null, 'editorial' => 'live', 'hidden' => 'live', 'locked' => null, 'staging' => 'locked', 'personal' => 'live', 'child' => 'editorial'] as $name => $base) {
            $workspaces[] = Workspace::create(WorkspaceName::fromString($name), $base === null ? null : WorkspaceName::fromString($base), ContentStreamId::create(), WorkspaceStatus::UP_TO_DATE, false);
        }
        $workspaces = Workspaces::fromArray($workspaces);
        $repositoryId = ContentRepositoryId::fromString('default');
        self::assertSame(['editorial', 'personal'], $service->getNames($context, $repositoryId, $workspaces, WorkspaceOperation::Publish));
        self::assertSame(['personal', 'staging'], $service->getNames($context, $repositoryId, $workspaces, WorkspaceOperation::Delete));
        self::assertSame(['child', 'editorial', 'live', 'locked', 'personal', 'staging'], $service->getNames($context, $repositoryId, $workspaces, WorkspaceOperation::Read));
        self::assertSame(['editorial', 'personal', 'staging'], $service->getNames($context, $repositoryId, $workspaces, WorkspaceOperation::Write));
    }
}
