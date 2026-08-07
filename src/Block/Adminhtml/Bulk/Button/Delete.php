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
 * "Delete Bulk" header button of the bulk detail page.
 */
class Delete extends AbstractButton implements ButtonProviderInterface
{
    /**
     * @inheritdoc
     * @return array<string, mixed>
     */
    public function getButtonData()
    {
        if (!$this->getBulk()) {
            return [];
        }

        return [
            'label'       => __('Delete Bulk'),
            'class'       => 'delete',
            'aclResource' => 'MagePsycho_AsyncOperationsUi::delete',
            'on_click'    => $this->getConfirmPostClick(
                __('This deletes the bulk and all of its operation records. Continue?'),
                $this->getUrl('magepsycho_asyncoperationsui/bulk/delete', ['uuid' => $this->getUuid()])
            ),
            'sort_order'  => 30,
        ];
    }
}
