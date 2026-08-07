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

use Magento\Framework\Data\OptionSourceInterface;

/**
 * Periods offered by the timeline chart, shared by the config field and the chart's own selector.
 */
class ChartPeriod implements OptionSourceInterface
{
    /**
     * Days to label.
     *
     * @return array<int, \Magento\Framework\Phrase>
     */
    public function getLabels(): array
    {
        return [
            7   => __('Last 7 days'),
            30  => __('Last 30 days'),
            90  => __('Last 90 days'),
            365 => __('Last year'),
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
