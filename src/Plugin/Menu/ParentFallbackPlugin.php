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

namespace MagePsycho\AsyncOperationsUi\Plugin\Menu;

use Magento\Backend\Model\Menu\Config\Reader;

/**
 * Re-parents the module menu item when its declared parent does not survive the menu merge.
 *
 * menu.xml declares the item under Magento_AsynchronousOperations::system_magento_logging, the
 * "Action Logs" node of Magento Open Source. Adobe Commerce removes that node from Magento_Logging
 * (etc/adminhtml/menu.xml: <remove id="Magento_AsynchronousOperations::system_magento_logging"/>)
 * and declares Magento_Logging::system_magento_logging instead. Magento\Backend\Model\Menu\Builder::
 * getResult() skips every child of a removed parent, so on Commerce the item silently disappears.
 *
 * The parent cannot be picked in menu.xml: it is edition-agnostic, and Builder::getResult() throws
 * OutOfRangeException for a parent id that no module declares - pointing a second item at the
 * Commerce node would take the whole admin menu down on Open Source. dependsOnModule does not help
 * either, it is only evaluated later, when Menu\Item::isDisabled() hides an item at render time.
 *
 * So the choice is made here, on the merged menu config, where both the declared parents and the
 * remove commands are known. The result is cached with the menu object, this runs on cache miss only.
 */
class ParentFallbackPlugin
{
    /**
     * Menu item declared by this module
     */
    private const MENU_ITEM_ID = 'MagePsycho_AsyncOperationsUi::bulk';

    /**
     * Parents to fall back to, in order, when the declared one did not survive the merge:
     * the "Action Logs" node of Adobe Commerce, then the always-present "System" node.
     */
    private const FALLBACK_PARENT_IDS = [
        'Magento_Logging::system_magento_logging',
        'Magento_Backend::system',
    ];

    /**
     * Point the menu item at a parent that is actually present in the merged menu config.
     *
     * @param Reader $subject
     * @param array<int, array<string, mixed>> $result
     * @return array<int, array<string, mixed>>
     */
    public function afterRead(Reader $subject, array $result): array
    {
        $itemIndex = null;
        $added = [];
        $removed = [];
        foreach ($result as $index => $item) {
            $id = $item['id'] ?? null;
            if ($id === null) {
                continue;
            }
            switch ($item['type'] ?? '') {
                case 'add':
                    $added[$id] = true;
                    if ($id === self::MENU_ITEM_ID) {
                        $itemIndex = $index;
                    }
                    break;
                case 'remove':
                    $removed[$id] = true;
                    break;
            }
        }

        // Nothing to re-parent, or the item was removed on purpose by another module
        if ($itemIndex === null || isset($removed[self::MENU_ITEM_ID])) {
            return $result;
        }

        $parentId = $result[$itemIndex]['parent'] ?? null;
        if ($parentId !== null && isset($added[$parentId]) && !isset($removed[$parentId])) {
            return $result;
        }

        foreach (self::FALLBACK_PARENT_IDS as $fallbackId) {
            if (isset($added[$fallbackId]) && !isset($removed[$fallbackId])) {
                $result[$itemIndex]['parent'] = $fallbackId;
                break;
            }
        }

        return $result;
    }
}
