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

namespace MagePsycho\AsyncOperationsUi\Ui\DataProvider;

use Magento\Framework\View\Element\UiComponent\DataProvider\DataProvider;

/**
 * Data provider of the operations grid on the bulk detail page.
 *
 * The grid rebuilds its own mui/index/render URL for every fetch - first load, paging, sorting,
 * filtering - and that URL carries none of the page's route params, so the collection would filter
 * on an empty uuid and the grid would come back empty.
 *
 * The framework's own filter_url_params mechanism cannot be used here: it appends to update_url in
 * the constructor, while update_url itself is merged into the provider config only afterwards, so
 * the append lands on nothing and is then overwritten. Appending at read time instead is immune to
 * that ordering.
 */
class BulkOperationDataProvider extends DataProvider
{
    /**
     * @inheritdoc
     * @return array<string, mixed>
     */
    public function getConfigData()
    {
        $config = parent::getConfigData();
        $uuid   = trim((string)$this->request->getParam('uuid', ''));

        if ($uuid !== '' && !empty($config['update_url'])) {
            $config['update_url'] = rtrim((string)$config['update_url'], '/') . '/uuid/' . rawurlencode($uuid) . '/';
        }

        return $config;
    }
}
