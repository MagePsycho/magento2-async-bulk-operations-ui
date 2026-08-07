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

namespace MagePsycho\AsyncOperationsUi\Model\ResourceModel\Operation;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\Data\Collection\Db\FetchStrategyInterface;
use Magento\Framework\Data\Collection\EntityFactoryInterface;
use Magento\Framework\Event\ManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Operations of a single bulk, for the grid embedded in the bulk detail page.
 */
class BulkSearchResult extends SearchResult
{
    /**
     * @param EntityFactoryInterface $entityFactory
     * @param LoggerInterface $logger
     * @param FetchStrategyInterface $fetchStrategy
     * @param ManagerInterface $eventManager
     * @param RequestInterface $request
     * @param string $mainTable
     * @param string|null $resourceModel
     * @param string $identifierName
     * @SuppressWarnings(PHPMD.ExcessiveParameterList)
     */
    public function __construct(
        EntityFactoryInterface $entityFactory,
        LoggerInterface $logger,
        FetchStrategyInterface $fetchStrategy,
        ManagerInterface $eventManager,
        private RequestInterface $request,
        $mainTable = 'magento_operation',
        $resourceModel = null,
        $identifierName = 'id'
    ) {
        parent::__construct(
            $entityFactory,
            $logger,
            $fetchStrategy,
            $eventManager,
            $mainTable,
            $resourceModel,
            $identifierName
        );
    }

    /**
     * Restrict to the bulk in the URL. An unknown uuid must return nothing, never everything.
     *
     * @return void
     */
    protected function _initSelect()
    {
        parent::_initSelect();

        $uuid = (string)$this->request->getParam('uuid', '');
        $this->getSelect()->where('main_table.bulk_uuid = ?', $uuid);
    }

    /**
     * A "uuid" filter can only mean the parent bulk - the operations table has no such column.
     *
     * @param string|array<int, string> $field
     * @param string|array<mixed>|null $condition
     * @return $this
     */
    public function addFieldToFilter($field, $condition = null)
    {
        if ($field === 'uuid') {
            $field = 'main_table.bulk_uuid';
        }

        return parent::addFieldToFilter($field, $condition);
    }
}
