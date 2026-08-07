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

namespace MagePsycho\AsyncOperationsUi\Ui\Component\Listing\Column;

use Magento\Ui\Component\Listing\Columns\Column;

/**
 * Renders the progress of a bulk as "done / total (nn%)".
 */
class Progress extends Column
{
    /**
     * @inheritdoc
     * @param array<string, mixed> $dataSource
     * @return array<string, mixed>
     */
    public function prepareDataSource(array $dataSource)
    {
        if (!isset($dataSource['data']['items'])) {
            return $dataSource;
        }

        $name = $this->getData('name');
        foreach ($dataSource['data']['items'] as &$item) {
            $total    = (int)($item['operations_total'] ?? 0);
            $done     = (int)($item['operations_complete'] ?? 0) + (int)($item['operations_failed'] ?? 0);
            $percent  = (int)($item['progress'] ?? 0);
            $item[$name] = $total > 0
                ? sprintf('%d / %d (%d%%)', $done, $total, $percent)
                : (string)__('No operations');
        }

        return $dataSource;
    }
}
