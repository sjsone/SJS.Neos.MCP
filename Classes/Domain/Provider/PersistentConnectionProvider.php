<?php

declare(strict_types=1);

namespace SJS\Neos\MCP\Domain\Provider;

use Neos\Flow\Annotations as Flow;
use Neos\Flow\Configuration\ConfigurationManager;
use SJS\Flow\MCP\Domain\Connection\Connection;
use SJS\Flow\MCP\Domain\Connection\ConnectionProviderInterface;
use SJS\Neos\MCP\Domain\Repository\ConnectionDataRepository;

class PersistentConnectionProvider implements ConnectionProviderInterface
{
    #[Flow\Inject]
    protected ConnectionDataRepository $connectionDataRepository;

    #[Flow\Inject]
    protected ConfigurationManager $configurationManager;

    /**
     * @return array<string>
     */
    protected function getAllowedSourceIdentifiers(): array
    {
        $identifiers = $this->configurationManager->getConfiguration(
            ConfigurationManager::CONFIGURATION_TYPE_SETTINGS,
            'SJS.Neos.MCP.PersistentConnectionProvider.allowedSourceIdentifiers'
        ) ?? ['neos-backend'];
        if (!\is_array($identifiers)) {
            throw new \UnexpectedValueException('allowedSourceIdentifiers must be an array of strings.');
        }
        foreach ($identifiers as $identifier) {
            if (!\is_string($identifier)) {
                throw new \UnexpectedValueException('allowedSourceIdentifiers must contain only strings.');
            }
        }
        return \array_values($identifiers);
    }

    public function getConnectionByTokenAndServerName(string $token, string $serverName): ?Connection
    {
        $connectionData = $this->connectionDataRepository->findOneByToken($token);
        if ($connectionData === null) {
            return null;
        }

        // Only handle tokens from allowed source identifiers.
        $sourceIdentifier = $connectionData->getSourceIdentifier();
        $allowed = $this->getAllowedSourceIdentifiers();
        if (!\in_array($sourceIdentifier, $allowed, true)) {
            return null;
        }

        return $connectionData->createConnection();
    }
}
