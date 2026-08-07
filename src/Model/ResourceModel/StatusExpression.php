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

namespace MagePsycho\AsyncOperationsUi\Model\ResourceModel;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Bulk\BulkSummaryInterface;
use Magento\Framework\Bulk\OperationInterface;

/**
 * SQL fragments that derive a bulk status from its operation rows.
 *
 * Magento's own CalculatedStatusSql takes MAX(status) over the operations, which reports a bulk as
 * "Finished with failure" as soon as one operation is rejected - even while other operations are
 * still open. These expressions count each status separately instead, so a bulk stays "In Progress"
 * until nothing is left to process.
 */
class StatusExpression
{
    /**
     * Operation statuses that count as a failure.
     */
    public const FAILED_STATUSES = [
        OperationInterface::STATUS_TYPE_RETRIABLY_FAILED,
        OperationInterface::STATUS_TYPE_NOT_RETRIABLY_FAILED,
        OperationInterface::STATUS_TYPE_REJECTED,
    ];

    /**
     * @param ResourceConnection $resourceConnection
     */
    public function __construct(
        private ResourceConnection $resourceConnection
    ) {
    }

    /**
     * Operation table name, resolved through the table prefix.
     *
     * @return string
     */
    public function getOperationTable(): string
    {
        return $this->resourceConnection->getTableName('magento_operation');
    }

    /**
     * Bulk table name, resolved through the table prefix.
     *
     * @return string
     */
    public function getBulkTable(): string
    {
        return $this->resourceConnection->getTableName('magento_bulk');
    }

    /**
     * Correlated count of operations of the given bulk, optionally restricted to statuses.
     *
     * @param int[] $statuses
     * @param string $bulkAlias
     * @return string
     */
    public function countSql(array $statuses = [], string $bulkAlias = 'main_table'): string
    {
        $where = '';
        if ($statuses) {
            $where = ' AND op.status IN (' . implode(',', array_map('intval', $statuses)) . ')';
        }

        return '(SELECT COUNT(*) FROM ' . $this->getOperationTable() . ' AS op'
            . ' WHERE op.bulk_uuid = ' . $bulkAlias . '.uuid' . $where . ')';
    }

    /**
     * Bulk status derived from the operation counts, as a raw SQL expression.
     *
     * Not started when there are no operations yet, in progress while any operation is still open,
     * finished with failure when anything failed, finished successfully otherwise.
     *
     * @param string $bulkAlias
     * @return string
     */
    public function statusSql(string $bulkAlias = 'main_table'): string
    {
        return 'IF(' . $this->countSql([], $bulkAlias) . ' = 0, ' . BulkSummaryInterface::NOT_STARTED . ','
            . ' IF(' . $this->countSql([OperationInterface::STATUS_TYPE_OPEN], $bulkAlias) . ' > 0, '
            . BulkSummaryInterface::IN_PROGRESS . ','
            . ' IF(' . $this->countSql(self::FAILED_STATUSES, $bulkAlias) . ' > 0, '
            . BulkSummaryInterface::FINISHED_WITH_FAILURE . ', '
            . BulkSummaryInterface::FINISHED_SUCCESSFULLY . ')))';
    }
}
