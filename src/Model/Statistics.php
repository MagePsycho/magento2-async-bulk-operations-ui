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
use Magento\Framework\Bulk\BulkSummaryInterface;
use Magento\Framework\Bulk\OperationInterface;
use MagePsycho\AsyncOperationsUi\Model\ResourceModel\StatusExpression;
use MagePsycho\AsyncOperationsUi\Model\Source\BulkStatus;
use MagePsycho\AsyncOperationsUi\Model\Source\OperationStatus;

/**
 * Aggregates for the dashboard shown above the bulk grid: KPI tiles, a status breakdown and a
 * per-day timeline.
 */
class Statistics
{
    /**
     * Colours are shared by the doughnut and the stacked bars so a status reads the same in both.
     */
    public const BULK_STATUS_COLORS = [
        BulkSummaryInterface::NOT_STARTED           => '#9e9e9e',
        BulkSummaryInterface::IN_PROGRESS           => '#2196f3',
        BulkSummaryInterface::FINISHED_SUCCESSFULLY => '#4caf50',
        BulkSummaryInterface::FINISHED_WITH_FAILURE => '#e02b27',
    ];

    public const OPERATION_STATUS_COLORS = [
        OperationInterface::STATUS_TYPE_COMPLETE             => '#4caf50',
        OperationInterface::STATUS_TYPE_RETRIABLY_FAILED     => '#ff9800',
        OperationInterface::STATUS_TYPE_NOT_RETRIABLY_FAILED => '#e02b27',
        OperationInterface::STATUS_TYPE_OPEN                 => '#2196f3',
        OperationInterface::STATUS_TYPE_REJECTED             => '#7b1fa2',
    ];

    private const DEFAULT_DAYS = 30;
    private const MAX_DAYS     = 365;

    /**
     * @param ResourceConnection $resourceConnection
     * @param StatusExpression $statusExpression
     * @param BulkStatus $bulkStatusSource
     * @param OperationStatus $operationStatusSource
     */
    public function __construct(
        private ResourceConnection $resourceConnection,
        private StatusExpression $statusExpression,
        private BulkStatus $bulkStatusSource,
        private OperationStatus $operationStatusSource
    ) {
    }

    /**
     * Everything the dashboard needs, in one payload.
     *
     * @param int $days
     * @return array<string, mixed>
     */
    public function getDashboardData(int $days = self::DEFAULT_DAYS): array
    {
        $days              = max(1, min($days, self::MAX_DAYS));
        $bulkCounts        = $this->getBulkStatusCounts();
        $operationCounts   = $this->getOperationStatusCounts();
        $failedOperations  = $this->sumStatuses($operationCounts, StatusExpression::FAILED_STATUSES);
        $totalOperations   = array_sum($operationCounts);
        $completeOperations = $operationCounts[OperationInterface::STATUS_TYPE_COMPLETE] ?? 0;
        $doneOperations    = $completeOperations + $failedOperations;

        return [
            'days' => $days,
            'kpi'  => [
                'bulks'            => array_sum($bulkCounts),
                'bulks_in_progress' => $bulkCounts[BulkSummaryInterface::IN_PROGRESS] ?? 0,
                'bulks_failed'     => $bulkCounts[BulkSummaryInterface::FINISHED_WITH_FAILURE] ?? 0,
                'operations'       => $totalOperations,
                'operations_open'  => $operationCounts[OperationInterface::STATUS_TYPE_OPEN] ?? 0,
                'operations_failed' => $failedOperations,
                'success_rate'     => $doneOperations > 0
                    ? round(($completeOperations / $doneOperations) * 100, 1)
                    : 0.0,
            ],
            'bulk_status'      => $this->toChartSeries(
                $bulkCounts,
                $this->bulkStatusSource->getLabels(),
                self::BULK_STATUS_COLORS
            ),
            'operation_status' => $this->toChartSeries(
                $operationCounts,
                $this->operationStatusSource->getLabels(),
                self::OPERATION_STATUS_COLORS
            ),
            'timeline'         => $this->getTimeline($days),
        ];
    }

    /**
     * Bulk count per derived status.
     *
     * @return array<int, int>
     */
    private function getBulkStatusCounts(): array
    {
        $connection = $this->resourceConnection->getConnection();
        $inner      = $connection->select()->from(
            ['main_table' => $this->statusExpression->getBulkTable()],
            ['status' => new \Zend_Db_Expr($this->statusExpression->statusSql())]
        );
        $select = $connection->select()
            ->from(['bulk_status' => new \Zend_Db_Expr('(' . $inner . ')')], ['status', 'total' => 'COUNT(*)'])
            ->group('status');

        $counts = [];
        foreach ($connection->fetchAll($select) as $row) {
            $counts[(int)$row['status']] = (int)$row['total'];
        }

        return $counts;
    }

    /**
     * Operation count per status.
     *
     * @return array<int, int>
     */
    private function getOperationStatusCounts(): array
    {
        $connection = $this->resourceConnection->getConnection();
        $select     = $connection->select()
            ->from($this->statusExpression->getOperationTable(), ['status', 'total' => 'COUNT(*)'])
            ->group('status');

        $counts = [];
        foreach ($connection->fetchAll($select) as $row) {
            $counts[(int)$row['status']] = (int)$row['total'];
        }

        return $counts;
    }

    /**
     * Operations per day, split into complete / failed / open.
     *
     * Grouped by the parent bulk start time rather than magento_operation.started_at, which stays
     * null until a consumer picks the operation up - open operations would otherwise be undatable.
     *
     * @param int $days
     * @return array<string, mixed>
     */
    private function getTimeline(int $days): array
    {
        $connection = $this->resourceConnection->getConnection();
        $failed     = implode(',', array_map('intval', StatusExpression::FAILED_STATUSES));

        $select = $connection->select()
            ->from(
                ['op' => $this->statusExpression->getOperationTable()],
                [
                    'day'      => new \Zend_Db_Expr('DATE(bulk.start_time)'),
                    'complete' => new \Zend_Db_Expr(
                        'SUM(op.status = ' . OperationInterface::STATUS_TYPE_COMPLETE . ')'
                    ),
                    'failed'   => new \Zend_Db_Expr('SUM(op.status IN (' . $failed . '))'),
                    'open'     => new \Zend_Db_Expr(
                        'SUM(op.status = ' . OperationInterface::STATUS_TYPE_OPEN . ')'
                    ),
                ]
            )
            ->join(
                ['bulk' => $this->statusExpression->getBulkTable()],
                'bulk.uuid = op.bulk_uuid',
                []
            )
            ->where('bulk.start_time >= DATE_SUB(CURDATE(), INTERVAL ' . $days . ' DAY)')
            ->group(new \Zend_Db_Expr('DATE(bulk.start_time)'))
            ->order('day ASC');

        $rows = [];
        foreach ($connection->fetchAll($select) as $row) {
            $rows[(string)$row['day']] = $row;
        }

        /* Days with no bulk at all must still appear, otherwise the bars lie about the cadence. */
        $labels   = [];
        $complete = [];
        $failedIn = [];
        $open     = [];
        for ($offset = $days - 1; $offset >= 0; $offset--) {
            $day      = date('Y-m-d', (int)strtotime('-' . $offset . ' day'));
            $labels[] = $day;
            $complete[] = isset($rows[$day]) ? (int)$rows[$day]['complete'] : 0;
            $failedIn[] = isset($rows[$day]) ? (int)$rows[$day]['failed'] : 0;
            $open[]     = isset($rows[$day]) ? (int)$rows[$day]['open'] : 0;
        }

        return [
            'labels'   => $labels,
            'datasets' => [
                [
                    'label' => (string)__('Complete'),
                    'data'  => $complete,
                    'color' => self::OPERATION_STATUS_COLORS[OperationInterface::STATUS_TYPE_COMPLETE],
                ],
                [
                    'label' => (string)__('Failed'),
                    'data'  => $failedIn,
                    'color' => self::OPERATION_STATUS_COLORS[OperationInterface::STATUS_TYPE_NOT_RETRIABLY_FAILED],
                ],
                [
                    'label' => (string)__('Open'),
                    'data'  => $open,
                    'color' => self::OPERATION_STATUS_COLORS[OperationInterface::STATUS_TYPE_OPEN],
                ],
            ],
        ];
    }

    /**
     * Shape a status => count map into labels/data/colors arrays for Chart.js.
     *
     * @param array<int, int> $counts
     * @param array<int, \Magento\Framework\Phrase> $labels
     * @param array<int, string> $colors
     * @return array<string, array<int, mixed>>
     */
    private function toChartSeries(array $counts, array $labels, array $colors): array
    {
        $series = ['labels' => [], 'data' => [], 'colors' => [], 'values' => []];
        foreach ($labels as $status => $label) {
            $series['labels'][] = (string)$label;
            $series['data'][]   = $counts[$status] ?? 0;
            $series['colors'][] = $colors[$status] ?? '#cccccc';
            $series['values'][] = $status;
        }

        return $series;
    }

    /**
     * @param array<int, int> $counts
     * @param int[] $statuses
     * @return int
     */
    private function sumStatuses(array $counts, array $statuses): int
    {
        $total = 0;
        foreach ($statuses as $status) {
            $total += $counts[$status] ?? 0;
        }

        return $total;
    }
}
