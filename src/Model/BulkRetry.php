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

use Magento\AsynchronousOperations\Model\BulkManagement;
use Magento\AsynchronousOperations\Model\BulkNotificationManagement;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\LocalizedException;
use MagePsycho\AsyncOperationsUi\Model\ResourceModel\StatusExpression;

/**
 * Re-queues the failed operations of a bulk.
 *
 * BulkManagement::retryBulk() selects the operations to republish by error code, so the codes of the
 * bulk's own failures are collected first - the equivalent of ticking every row in the core retry
 * modal, without the modal.
 */
class BulkRetry
{
    /**
     * @param BulkManagement $bulkManagement
     * @param BulkNotificationManagement $notificationManagement
     * @param ResourceConnection $resourceConnection
     * @param StatusExpression $statusExpression
     */
    public function __construct(
        private BulkManagement $bulkManagement,
        private BulkNotificationManagement $notificationManagement,
        private ResourceConnection $resourceConnection,
        private StatusExpression $statusExpression
    ) {
    }

    /**
     * Retry every failed operation of the bulk. Returns the number of re-queued operations.
     *
     * @param string $bulkUuid
     * @return int
     * @throws LocalizedException when the operations could not be re-queued
     */
    public function retry(string $bulkUuid): int
    {
        $errorCodes = $this->getFailedErrorCodes($bulkUuid);
        if (!$errorCodes) {
            return 0;
        }

        /*
         * BulkManagement::retryBulk() reopens the rows and commits, then publishes. When publishing
         * throws - which it does for async.* API topics, whose stored payload the message encoder
         * cannot re-encode - the operations are left Open with nothing in the queue, and the bulk
         * reads as In Progress forever. Snapshot first so that failure is a no-op.
         */
        $snapshot = $this->snapshotOperations($bulkUuid, $errorCodes);

        try {
            $affected = (int)$this->bulkManagement->retryBulk($bulkUuid, $errorCodes);
        } catch (\Throwable $e) {
            $this->restoreOperations($snapshot);

            throw new LocalizedException(
                __('The operations could not be re-queued, so they were left untouched: %1', $e->getMessage()),
                $e instanceof \Exception ? $e : null
            );
        }

        if ($affected > 0) {
            $this->notificationManagement->ignoreBulks([$bulkUuid]);
        }

        return $affected;
    }

    /**
     * Current state of the operations retryBulk() is about to touch.
     *
     * @param string $bulkUuid
     * @param int[] $errorCodes
     * @return array<int, array<string, mixed>>
     */
    private function snapshotOperations(string $bulkUuid, array $errorCodes): array
    {
        $connection = $this->resourceConnection->getConnection();
        $select     = $connection->select()
            ->from(
                $this->statusExpression->getOperationTable(),
                ['id', 'status', 'error_code', 'result_message', 'result_serialized_data', 'started_at']
            )
            ->where('bulk_uuid = ?', $bulkUuid)
            ->where('error_code IN (?)', $errorCodes);

        return $connection->fetchAll($select);
    }

    /**
     * Put the operations back the way they were before a failed retry.
     *
     * @param array<int, array<string, mixed>> $snapshot
     * @return void
     */
    private function restoreOperations(array $snapshot): void
    {
        $connection = $this->resourceConnection->getConnection();
        foreach ($snapshot as $row) {
            $id = (int)$row['id'];
            unset($row['id']);
            $connection->update($this->statusExpression->getOperationTable(), $row, ['id = ?' => $id]);
        }
    }

    /**
     * Distinct error codes across the bulk's failed operations.
     *
     * Operations that failed without an error code cannot be targeted by retryBulk() and are left
     * alone - see getUnretriableCount() for reporting them.
     *
     * @param string $bulkUuid
     * @return int[]
     */
    public function getFailedErrorCodes(string $bulkUuid): array
    {
        $connection = $this->resourceConnection->getConnection();
        $select     = $connection->select()
            ->distinct()
            ->from($this->statusExpression->getOperationTable(), ['error_code'])
            ->where('bulk_uuid = ?', $bulkUuid)
            ->where('status IN (?)', StatusExpression::FAILED_STATUSES)
            ->where('error_code IS NOT NULL');

        return array_map('intval', $connection->fetchCol($select));
    }

    /**
     * Failed operations of the bulk that carry no error code, so cannot be retried.
     *
     * @param string $bulkUuid
     * @return int
     */
    public function getUnretriableCount(string $bulkUuid): int
    {
        $connection = $this->resourceConnection->getConnection();
        $select     = $connection->select()
            ->from($this->statusExpression->getOperationTable(), ['total' => 'COUNT(*)'])
            ->where('bulk_uuid = ?', $bulkUuid)
            ->where('status IN (?)', StatusExpression::FAILED_STATUSES)
            ->where('error_code IS NULL');

        return (int)$connection->fetchOne($select);
    }
}
