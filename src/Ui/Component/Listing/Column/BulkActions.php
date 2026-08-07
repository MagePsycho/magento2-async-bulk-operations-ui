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

use Magento\Framework\AuthorizationInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Ui\Component\Listing\Columns\Column;

/**
 * Row actions of the bulk grid: view, retry failed operations, delete.
 *
 * Retry and delete are only offered when the admin holds the matching ACL resource, and both post
 * rather than link, since they change state.
 */
class BulkActions extends Column
{
    /**
     * @param ContextInterface $context
     * @param UiComponentFactory $uiComponentFactory
     * @param UrlInterface $urlBuilder
     * @param AuthorizationInterface $authorization
     * @param array<string, mixed> $components
     * @param array<string, mixed> $data
     */
    public function __construct(
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
        private UrlInterface $urlBuilder,
        private AuthorizationInterface $authorization,
        array $components = [],
        array $data = []
    ) {
        parent::__construct($context, $uiComponentFactory, $components, $data);
    }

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

        $name     = $this->getData('name');
        $canRetry = $this->authorization->isAllowed('MagePsycho_AsyncOperationsUi::retry');
        $canDelete = $this->authorization->isAllowed('MagePsycho_AsyncOperationsUi::delete');

        foreach ($dataSource['data']['items'] as &$item) {
            $uuid = (string)($item['uuid'] ?? '');
            if ($uuid === '') {
                continue;
            }

            $actions = [
                'view' => [
                    'href'  => $this->urlBuilder->getUrl('magepsycho_asyncoperationsui/bulk/view', ['uuid' => $uuid]),
                    'label' => __('View'),
                ],
            ];

            if ($canRetry && (int)($item['operations_failed'] ?? 0) > 0) {
                $actions['retry'] = [
                    'href'    => $this->urlBuilder->getUrl('magepsycho_asyncoperationsui/bulk/retry', ['uuid' => $uuid]),
                    'label'   => __('Retry Failed'),
                    'post'    => true,
                    'confirm' => [
                        'title'   => __('Retry failed operations'),
                        'message' => __('Re-queue every failed operation of this bulk?'),
                    ],
                ];
            }

            if ($canDelete) {
                $actions['delete'] = [
                    'href'    => $this->urlBuilder->getUrl('magepsycho_asyncoperationsui/bulk/delete', ['uuid' => $uuid]),
                    'label'   => __('Delete'),
                    'post'    => true,
                    'confirm' => [
                        'title'   => __('Delete bulk operation'),
                        'message' => __('This deletes the bulk and all of its operation records. Continue?'),
                    ],
                ];
            }

            $item[$name] = $actions;
        }

        return $dataSource;
    }
}
