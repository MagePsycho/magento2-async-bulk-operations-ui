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

namespace MagePsycho\AsyncOperationsUi\Model\Source;

use Magento\Framework\Bulk\OperationInterface;
use Magento\Framework\Data\OptionSourceInterface;

/**
 * Operation statuses as stored in magento_operation.status.
 */
class OperationStatus implements OptionSourceInterface
{
    /**
     * Status value to label.
     *
     * @return array<int, \Magento\Framework\Phrase>
     */
    public function getLabels(): array
    {
        return [
            OperationInterface::STATUS_TYPE_COMPLETE             => __('Complete'),
            OperationInterface::STATUS_TYPE_RETRIABLY_FAILED     => __('Retriably Failed'),
            OperationInterface::STATUS_TYPE_NOT_RETRIABLY_FAILED => __('Not Retriably Failed'),
            OperationInterface::STATUS_TYPE_OPEN                 => __('Open'),
            OperationInterface::STATUS_TYPE_REJECTED             => __('Rejected'),
        ];
    }

    /**
     * @inheritdoc
     * @return array<int, array<string, mixed>>
     */
    public function toOptionArray()
    {
        $options = [];
        foreach ($this->getLabels() as $value => $label) {
            $options[] = ['value' => $value, 'label' => $label];
        }

        return $options;
    }
}
