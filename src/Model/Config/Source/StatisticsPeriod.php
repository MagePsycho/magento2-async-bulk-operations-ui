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
namespace MagePsycho\AsyncOperationsUi\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

/**
 * Periods offered by the statistics panel's range selector.
 */
class StatisticsPeriod implements OptionSourceInterface
{
    /**
     * Day counts the panel understands. Kept in one place so the admin
     * dropdown and the front-end selector can never drift apart.
     */
    public const PERIODS = [7, 30, 90];

    /**
     * @inheritDoc
     */
    public function toOptionArray()
    {
        $options = [];
        foreach (self::PERIODS as $days) {
            $options[] = [
                'value' => $days,
                'label' => __('Last %1 days', $days),
            ];
        }

        return $options;
    }
}
