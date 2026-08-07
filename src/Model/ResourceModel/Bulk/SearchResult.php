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

namespace MagePsycho\AsyncOperationsUi\Model\ResourceModel\Bulk;

use Magento\Framework\Bulk\OperationInterface;
use Magento\Framework\Data\Collection\Db\FetchStrategyInterface;
use Magento\Framework\Data\Collection\EntityFactoryInterface;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\View\Element\UiComponent\DataProvider\SearchResult as UiSearchResult;
use MagePsycho\AsyncOperationsUi\Model\ResourceModel\StatusExpression;
use Psr\Log\LoggerInterface;

/**
 * Grid collection for magento_bulk.
 *
 * Deliberately unlike Magento\AsynchronousOperations\Ui\Component\DataProvider\SearchResult, which
 * restricts the listing to bulks of the logged-in admin: this one lists every bulk regardless of
 * owner, which is the point of the module. Access is gated by ACL instead.
 */
class SearchResult extends UiSearchResult
{
    /**
     * @param EntityFactoryInterface $entityFactory
     * @param LoggerInterface $logger
     * @param FetchStrategyInterface $fetchStrategy
     * @param ManagerInterface $eventManager
     * @param StatusExpression $statusExpression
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
        private StatusExpression $statusExpression,
        $mainTable = 'magento_bulk',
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
        $expression = $this->statusExpression;

        $this->getSelect()->from(
            ['main_table' => $this->getMainTable()],
            [
                '*',
                'operations_total'    => new \Zend_Db_Expr($expression->countSql()),
                'operations_complete' => new \Zend_Db_Expr(
                    $expression->countSql([OperationInterface::STATUS_TYPE_COMPLETE])
                ),
                'operations_failed'   => new \Zend_Db_Expr(
                    $expression->countSql(StatusExpression::FAILED_STATUSES)
                ),
                'operations_open'     => new \Zend_Db_Expr(
                    $expression->countSql([OperationInterface::STATUS_TYPE_OPEN])
                ),
                'status'              => new \Zend_Db_Expr($expression->statusSql()),
            ]
        )->joinLeft(
            ['admin_user' => $this->getTable('admin_user')],
            'admin_user.user_id = main_table.user_id',
            ['user_name' => 'admin_user.username']
        );
    }

    /**
     * Filter on the derived status column.
     *
     * The status is an expression over sub-selects, so it is pushed into WHERE rather than HAVING:
     * that keeps the count query correct without grouping.
     *
     * @param string|array<int, string> $field
     * @param string|int|array<mixed>|null $condition
     * @return $this
     */
    public function addFieldToFilter($field, $condition = null)
    {
        if ($field === 'status') {
            $statuses = $this->flattenStatusCondition($condition);
            if ($statuses) {
                $this->getSelect()->where(
                    $this->statusExpression->statusSql() . ' IN (' . implode(',', $statuses) . ')'
                );
            }

            return $this;
        }

        /** @var string|array<mixed>|null $condition */
        return parent::addFieldToFilter($field, $condition);
    }

    /**
     * Reduce a UI filter condition to a flat list of integer statuses.
     *
     * @param string|int|array<mixed>|null $condition
     * @return int[]
     */
    private function flattenStatusCondition($condition): array
    {
        $values = [];
        foreach ((array)$condition as $value) {
            foreach ((array)$value as $item) {
                if (is_numeric($item)) {
                    $values[] = (int)$item;
                }
            }
        }

        return $values;
    }

    /**
     * Add the progress percentage, which has no useful SQL form for filtering.
     *
     * @return $this
     */
    protected function _afterLoad()
    {
        foreach ($this->getItems() as $item) {
            $total = (int)$item->getData('operations_total');
            $done  = (int)$item->getData('operations_complete') + (int)$item->getData('operations_failed');
            $item->setData('progress', $total > 0 ? (int)round($done / $total * 100) : 0);
        }

        return parent::_afterLoad();
    }
}
