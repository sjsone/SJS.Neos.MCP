<?php

declare(strict_types=1);

namespace SJS\Neos\MCP\Controller\Backend;

use Neos\Flow\Annotations as Flow;
use Neos\Flow\Mvc\Controller\ActionController;
use Neos\Neos\Domain\Service\UserService;
use Neos\Party\Domain\Repository\PartyRepository;
use Neos\Fusion\View\FusionView;
use SJS\Neos\MCP\Domain\Model\ConnectionData;
use SJS\Neos\MCP\Domain\Repository\ConnectionDataRepository;

class UserConnectionController extends ActionController
{
    use FusionViewTrait;

    protected $defaultViewObjectName = FusionView::class;

    #[Flow\Inject]
    protected ConnectionDataRepository $connectionDataRepository;

    #[Flow\Inject]
    protected UserService $userService;

    #[Flow\Inject]
    protected PartyRepository $partyRepository;

    public function indexAction(): void
    {
        $currentUser = $this->userService->getCurrentUser();
        $currentAccountIdentifiers = [];
        if ($currentUser !== null) {
            foreach ($currentUser->getAccounts() as $account) {
                $currentAccountIdentifiers[] = $account->getAccountIdentifier();
            }
        }

        $connections = [];
        foreach ($this->connectionDataRepository->findAll() as $connectionData) {
            $connectionAccount = $connectionData->getAccount();
            if ($connectionAccount === null || !\in_array($connectionAccount->getAccountIdentifier(), $currentAccountIdentifiers, true)) {
                continue;
            }
            $connections[] = $connectionData;
        }
        $this->view->assign('connections', $connections);
    }

    public function newAction(): void
    {
    }

    public function createAction(string $name): void
    {
        $connection = new ConnectionData();
        $connection->setName($name);
        $connection->setToken(\bin2hex(\random_bytes(32)));
        $connection->setSourceIdentifier('neos-backend');

        $currentUser = $this->userService->getCurrentUser();
        if ($currentUser === null) {
            $this->addFlashMessage('Could not determine the current user.', 'Error', \Neos\Error\Messages\Message::SEVERITY_ERROR);
            $this->redirect('index');
        }

        $connection->setParty($currentUser);

        foreach ($currentUser->getAccounts() as $account) {
            if (!$account instanceof \Neos\Flow\Security\Account) {
                throw new \UnexpectedValueException('The current user has an invalid account.');
            }
            $connection->setAccount($account);
            break;
        }

        $this->connectionDataRepository->add($connection);
        $this->redirect('index');
    }

    public function editAction(ConnectionData $connection): void
    {
        $this->view->assign('connection', $connection);
    }

    public function updateAction(ConnectionData $connection, string $name): void
    {
        $connection->setName($name);
        $this->connectionDataRepository->update($connection);
        $this->redirect('index');
    }

    public function deleteAction(ConnectionData $connection): void
    {
        $this->connectionDataRepository->remove($connection);
        $this->redirect('index');
    }
}
