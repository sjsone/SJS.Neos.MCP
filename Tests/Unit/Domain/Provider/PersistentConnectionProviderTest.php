<?php

declare(strict_types=1);

namespace SJS\Neos\MCP\Tests\Unit\Domain\Provider;

use Neos\Flow\Configuration\ConfigurationManager;
use PHPUnit\Framework\TestCase;
use SJS\Neos\MCP\Domain\Provider\PersistentConnectionProvider;

final class PersistentConnectionProviderTest extends TestCase
{
    /** @dataProvider invalidIdentifiers */
    public function testInvalidSourceIdentifierConfigurationIsRejected(mixed $identifiers): void
    {
        $provider = $this->provider($identifiers);
        $this->expectException(\UnexpectedValueException::class);
        $provider->identifiers();
    }

    public static function invalidIdentifiers(): array
    {
        return [
            'scalar' => ['neos-backend'],
            'non-string entry' => [['neos-backend', 42]],
        ];
    }

    public function testValidSourceIdentifiersAndDefaultsArePreserved(): void
    {
        self::assertSame(['neos-backend'], $this->provider(null)->identifiers());
        self::assertSame([], $this->provider([])->identifiers());
        self::assertSame(['custom'], $this->provider(['custom'])->identifiers());
    }

    private function provider(mixed $identifiers): TestablePersistentConnectionProvider
    {
        $manager = $this->createMock(ConfigurationManager::class);
        $manager->expects(self::once())->method('getConfiguration')
            ->with(ConfigurationManager::CONFIGURATION_TYPE_SETTINGS, 'SJS.Neos.MCP.PersistentConnectionProvider.allowedSourceIdentifiers')
            ->willReturn($identifiers);
        $provider = new TestablePersistentConnectionProvider();
        (new \ReflectionProperty(PersistentConnectionProvider::class, 'configurationManager'))->setValue($provider, $manager);
        return $provider;
    }
}

class TestablePersistentConnectionProvider extends PersistentConnectionProvider
{
    public function identifiers(): array
    {
        return $this->getAllowedSourceIdentifiers();
    }
}
