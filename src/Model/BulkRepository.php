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

namespace MagePsycho\AsyncOperationsUi\Model;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Bulk\OperationInterface;
use MagePsycho\AsyncOperationsUi\Model\ResourceModel\StatusExpression;

/**
 * Thin read layer over magento_bulk for the detail page and the row actions.
 *
 * Magento's BulkSummary model is bound to the current user through AccessValidator; this module is
 * ACL-gated and intentionally reads any bulk, so it queries the table directly.
 */
class BulkRepository
{
    /**
     * @var array<string, array<string, mixed>|null>
     */
    private $cache = [];

    /**
     * @param ResourceConnection $resourceConnection
     * @param StatusExpression $statusExpression
     */
    public function __construct(
        private ResourceConnection $resourceConnection,
        private StatusExpression $statusExpression
    ) {
    }

    /**
     * Bulk row with its operation counts, or null when it no longer exists.
     *
     * @param string $uuid
     * @return array<string, mixed>|null
     */
    public function getByUuid(string $uuid): ?array
    {
        if (array_key_exists($uuid, $this->cache)) {
            return $this->cache[$uuid];
        }

        $connection = $this->resourceConnection->getConnection();
        $select     = $connection->select()
            ->from(
                ['main_table' => $this->statusExpression->getBulkTable()],
                [
                    '*',
                    'operations_total'    => new \Zend_Db_Expr($this->statusExpression->countSql()),
                    'operations_complete' => new \Zend_Db_Expr(
                        $this->statusExpression->countSql([OperationInterface::STATUS_TYPE_COMPLETE])
                    ),
                    'operations_failed'   => new \Zend_Db_Expr(
                        $this->statusExpression->countSql(StatusExpression::FAILED_STATUSES)
                    ),
                    'operations_open'     => new \Zend_Db_Expr(
                        $this->statusExpression->countSql([OperationInterface::STATUS_TYPE_OPEN])
                    ),
                    'status'              => new \Zend_Db_Expr($this->statusExpression->statusSql()),
                ]
            )
            ->joinLeft(
                ['admin_user' => $this->resourceConnection->getTableName('admin_user')],
                'admin_user.user_id = main_table.user_id',
                ['user_name' => 'admin_user.username']
            )
            ->where('main_table.uuid = ?', $uuid)
            ->limit(1);

        $row = $connection->fetchRow($select);

        return $this->cache[$uuid] = $row ?: null;
    }

    /**
     * Primary key of a bulk, as required by BulkManagement::deleteBulk().
     *
     * @param string $uuid
     * @return int|null
     */
    public function getIdByUuid(string $uuid): ?int
    {
        $bulk = $this->getByUuid($uuid);

        return $bulk !== null ? (int)$bulk['id'] : null;
    }
}
