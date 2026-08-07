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

use Magento\Framework\Data\Collection\Db\FetchStrategyInterface;
use Magento\Framework\Data\Collection\EntityFactoryInterface;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\View\Element\UiComponent\DataProvider\SearchResult as UiSearchResult;
use Psr\Log\LoggerInterface;

/**
 * Grid collection for magento_operation, with the parent bulk description joined in.
 */
class SearchResult extends UiSearchResult
{
    /**
     * @param EntityFactoryInterface $entityFactory
     * @param LoggerInterface $logger
     * @param FetchStrategyInterface $fetchStrategy
     * @param ManagerInterface $eventManager
     * @param string $mainTable
     * @param string|null $resourceModel
     * @param string $identifierName
     *
     * The override exists for the $mainTable default - the parent would be constructed without a
     * table when the UI CollectionFactory instantiates it.
     *
     * phpcs:disable Generic.CodeAnalysis.UselessOverridingMethod
     */
    public function __construct(
        EntityFactoryInterface $entityFactory,
        LoggerInterface $logger,
        FetchStrategyInterface $fetchStrategy,
        ManagerInterface $eventManager,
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
     * @inheritdoc
     * @return void
     */
    protected function _initSelect()
    {
        $this->getSelect()->from(
            ['main_table' => $this->getMainTable()],
            [
                'id',
                'operation_key',
                'bulk_uuid',
                'topic_name',
                'status',
                'error_code',
                'result_message',
                'started_at',
                /* Payload blobs - rendered through the Payload column, never as raw grid text. */
                'serialized_data',
                'result_serialized_data',
            ]
        )->joinLeft(
            ['bulk' => $this->getTable('magento_bulk')],
            'bulk.uuid = main_table.bulk_uuid',
            [
                'bulk_description' => 'bulk.description',
                'bulk_start_time'  => 'bulk.start_time',
            ]
        );
    }
}
