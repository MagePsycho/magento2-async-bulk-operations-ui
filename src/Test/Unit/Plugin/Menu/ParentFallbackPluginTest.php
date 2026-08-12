<?php
/**
 * This file is part of the MagePsycho_AsyncOperationsUi package.
 *
 * DISCLAIMER
 *
 * Do not edit or add to this file if you wish to upgrade this package
 * to newer versions in the future.
 *
 * @author   Raj KB <rajkb@magepsycho.com>
 * @license  Open Software License (OSL 3.0)
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
declare(strict_types=1);

namespace MagePsycho\AsyncOperationsUi\Test\Unit\Plugin\Menu;

use Magento\Backend\Model\Menu\Config\Reader;
use MagePsycho\AsyncOperationsUi\Plugin\Menu\ParentFallbackPlugin;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ParentFallbackPluginTest extends TestCase
{
    private const ITEM_ID = 'MagePsycho_AsyncOperationsUi::bulk';
    private const OPEN_SOURCE_PARENT = 'Magento_AsynchronousOperations::system_magento_logging';
    private const COMMERCE_PARENT = 'Magento_Logging::system_magento_logging';

    /**
     * @var ParentFallbackPlugin
     */
    private ParentFallbackPlugin $plugin;

    /**
     * @var Reader&MockObject
     */
    private $reader;

    protected function setUp(): void
    {
        $this->plugin = new ParentFallbackPlugin();
        $this->reader = $this->createMock(Reader::class);
    }

    public function testKeepsDeclaredParentWhenItSurvivedTheMerge(): void
    {
        $result = $this->plugin->afterRead($this->reader, $this->openSourceConfig());

        $this->assertSame(self::OPEN_SOURCE_PARENT, $this->parentOfMenuItem($result));
    }

    public function testFallsBackToCommerceParentWhenDeclaredOneWasRemoved(): void
    {
        $result = $this->plugin->afterRead($this->reader, $this->commerceConfig());

        $this->assertSame(self::COMMERCE_PARENT, $this->parentOfMenuItem($result));
    }

    public function testFallsBackToSystemNodeWhenNoActionLogsNodeIsLeft(): void
    {
        $config = $this->commerceConfig();
        $config[] = ['type' => 'remove', 'id' => self::COMMERCE_PARENT];

        $result = $this->plugin->afterRead($this->reader, $config);

        $this->assertSame('Magento_Backend::system', $this->parentOfMenuItem($result));
    }

    public function testLeavesConfigUntouchedWhenTheMenuItemIsRemoved(): void
    {
        $config = $this->commerceConfig();
        $config[] = ['type' => 'remove', 'id' => self::ITEM_ID];

        $this->assertSame($config, $this->plugin->afterRead($this->reader, $config));
    }

    public function testLeavesConfigUntouchedWhenTheMenuItemIsAbsent(): void
    {
        $config = [['type' => 'add', 'id' => 'Magento_Backend::system']];

        $this->assertSame($config, $this->plugin->afterRead($this->reader, $config));
    }

    /**
     * Merged menu config as it looks on Magento Open Source
     *
     * @return array<int, array<string, mixed>>
     */
    private function openSourceConfig(): array
    {
        return [
            ['type' => 'add', 'id' => 'Magento_Backend::system'],
            ['type' => 'add', 'id' => self::OPEN_SOURCE_PARENT, 'parent' => 'Magento_Backend::system'],
            ['type' => 'add', 'id' => self::ITEM_ID, 'parent' => self::OPEN_SOURCE_PARENT],
        ];
    }

    /**
     * Merged menu config as it looks on Adobe Commerce, where Magento_Logging replaces the node
     *
     * @return array<int, array<string, mixed>>
     */
    private function commerceConfig(): array
    {
        return array_merge($this->openSourceConfig(), [
            ['type' => 'add', 'id' => self::COMMERCE_PARENT, 'parent' => 'Magento_Backend::system'],
            ['type' => 'remove', 'id' => self::OPEN_SOURCE_PARENT],
        ]);
    }

    /**
     * @param array<int, array<string, mixed>> $config
     * @return string|null
     */
    private function parentOfMenuItem(array $config): ?string
    {
        foreach ($config as $item) {
            if (($item['type'] ?? '') === 'add' && ($item['id'] ?? '') === self::ITEM_ID) {
                return $item['parent'] ?? null;
            }
        }

        return null;
    }
}
