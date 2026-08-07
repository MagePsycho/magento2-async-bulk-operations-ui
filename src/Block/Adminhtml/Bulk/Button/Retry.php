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

namespace MagePsycho\AsyncOperationsUi\Block\Adminhtml\Bulk\Button;

use Magento\Framework\View\Element\UiComponent\Control\ButtonProviderInterface;

/**
 * "Retry Failed Operations" header button, shown only when the bulk actually has failures.
 */
class Retry extends AbstractButton implements ButtonProviderInterface
{
    /**
     * @inheritdoc
     * @return array<string, mixed>
     */
    public function getButtonData()
    {
        $bulk = $this->getBulk();
        if (!$bulk || (int)($bulk['operations_failed'] ?? 0) === 0) {
            return [];
        }

        return [
            'label'       => __('Retry Failed Operations'),
            'class'       => 'primary',
            'aclResource' => 'MagePsycho_AsyncOperationsUi::retry',
            'on_click'    => $this->getConfirmPostClick(
                __('Re-queue every failed operation of this bulk?'),
                $this->getUrl('magepsycho_asyncoperationsui/bulk/retry', ['uuid' => $this->getUuid()])
            ),
            'sort_order'  => 20,
        ];
    }
}
