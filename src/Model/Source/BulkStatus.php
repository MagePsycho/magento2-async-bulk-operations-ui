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

use Magento\Framework\Bulk\BulkSummaryInterface;
use Magento\Framework\Data\OptionSourceInterface;

/**
 * Derived bulk statuses, for the grid filter and the dashboard legend.
 */
class BulkStatus implements OptionSourceInterface
{
    /**
     * Status value to label.
     *
     * @return array<int, \Magento\Framework\Phrase>
     */
    public function getLabels(): array
    {
        return [
            BulkSummaryInterface::NOT_STARTED           => __('Not Started'),
            BulkSummaryInterface::IN_PROGRESS           => __('In Progress'),
            BulkSummaryInterface::FINISHED_SUCCESSFULLY => __('Finished Successfully'),
            BulkSummaryInterface::FINISHED_WITH_FAILURE => __('Finished With Failure'),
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
