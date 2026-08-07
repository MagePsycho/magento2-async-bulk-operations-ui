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

namespace MagePsycho\AsyncOperationsUi\Block\Adminhtml;

use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use MagePsycho\AsyncOperationsUi\Model\BulkRepository;
use MagePsycho\AsyncOperationsUi\Model\Source\BulkStatus;
use MagePsycho\AsyncOperationsUi\Model\Source\UserType;

/**
 * Summary of a single bulk, rendered above its operations grid as a label/value table.
 *
 * The page actions live in Block\Adminhtml\Bulk\Button\* instead - they are declared on the
 * listing and rendered by the admin page header.
 */
class BulkView extends Template
{
    /**
     * @param Context $context
     * @param BulkRepository $bulkRepository
     * @param BulkStatus $bulkStatusSource
     * @param UserType $userTypeSource
     * @param TimezoneInterface $timezone
     * @param array<string, mixed> $data
     */
    public function __construct(
        Context $context,
        private BulkRepository $bulkRepository,
        private BulkStatus $bulkStatusSource,
        private UserType $userTypeSource,
        private TimezoneInterface $timezone,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * @return string
     */
    public function getUuid(): string
    {
        return (string)$this->getRequest()->getParam('uuid', '');
    }

    /**
     * @return array<string, mixed>
     */
    public function getBulk(): array
    {
        return $this->bulkRepository->getByUuid($this->getUuid()) ?? [];
    }

    /**
     * Label/value rows of the summary table.
     *
     * @return array<int, array<string, string>>
     */
    public function getSummaryRows(): array
    {
        $bulk = $this->getBulk();
        if (!$bulk) {
            return [];
        }

        $statusLabels = $this->bulkStatusSource->getLabels();
        $typeLabels   = $this->userTypeSource->getLabels();
        $status       = (int)($bulk['status'] ?? 0);
        $userType     = (int)($bulk['user_type'] ?? 0);
        $userName     = (string)($bulk['user_name'] ?? '');

        return [
            ['label' => (string)__('UUID'), 'value' => (string)$bulk['uuid']],
            ['label' => (string)__('Description'), 'value' => (string)($bulk['description'] ?? '')],
            ['label' => (string)__('Status'), 'value' => (string)($statusLabels[$status] ?? $status)],
            ['label' => (string)__('Started'), 'value' => $this->formatStartTime((string)($bulk['start_time'] ?? ''))],
            [
                'label' => (string)__('User'),
                'value' => ($userName !== '' ? $userName : (string)__('n/a'))
                    . ' (' . (string)($typeLabels[$userType] ?? $userType) . ')',
            ],
            ['label' => (string)__('Operations'), 'value' => (string)($bulk['operations_total'] ?? 0)],
            ['label' => (string)__('Complete'), 'value' => (string)($bulk['operations_complete'] ?? 0)],
            ['label' => (string)__('Failed'), 'value' => (string)($bulk['operations_failed'] ?? 0)],
            ['label' => (string)__('Open'), 'value' => (string)($bulk['operations_open'] ?? 0)],
        ];
    }

    /**
     * The column is stored in UTC; the admin expects its own locale and timezone.
     *
     * @param string $startTime
     * @return string
     */
    private function formatStartTime(string $startTime): string
    {
        if ($startTime === '') {
            return '';
        }

        try {
            return $this->timezone->formatDateTime(
                new \DateTime($startTime, new \DateTimeZone('UTC')),
                \IntlDateFormatter::MEDIUM,
                \IntlDateFormatter::MEDIUM
            );
        } catch (\Exception $e) {
            return $startTime;
        }
    }
}
