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

namespace MagePsycho\AsyncOperationsUi\Block\Adminhtml\Bulk\Button;

use Magento\Backend\Block\Widget\Context;
use MagePsycho\AsyncOperationsUi\Model\BulkRepository;

/**
 * Shared plumbing for the page-header buttons of the bulk detail page.
 *
 * The buttons are declared on the page's listing (see the <buttons> block in
 * magepsycho_asyncoperationsui_bulk_operation_listing.xml); the UI context resolves each class, drops any
 * button whose getButtonData() comes back empty, and applies the aclResource key itself.
 */
abstract class AbstractButton
{
    /**
     * @var Context
     */
    protected $context;

    /**
     * @var BulkRepository
     */
    protected $bulkRepository;

    /**
     * @param Context $context
     * @param BulkRepository $bulkRepository
     */
    public function __construct(Context $context, BulkRepository $bulkRepository)
    {
        $this->context        = $context;
        $this->bulkRepository = $bulkRepository;
    }

    /**
     * Bulk uuid of the page being rendered.
     *
     * @return string
     */
    protected function getUuid(): string
    {
        return trim((string)$this->context->getRequest()->getParam('uuid', ''));
    }

    /**
     * The bulk row, or an empty array when the uuid is unknown.
     *
     * @return array<string, mixed>
     */
    protected function getBulk(): array
    {
        $uuid = $this->getUuid();

        return $uuid !== '' ? ($this->bulkRepository->getByUuid($uuid) ?? []) : [];
    }

    /**
     * @param string $route
     * @param array<string, mixed> $params
     * @return string
     */
    protected function getUrl(string $route = '', array $params = []): string
    {
        return $this->context->getUrlBuilder()->getUrl($route, $params);
    }

    /**
     * Confirm-then-POST handler, the same helper core uses for its own delete buttons.
     *
     * window.deleteConfirm() posts through dataPost() when a data object is passed, which keeps the
     * target controllers POST-only instead of falling back to a GET navigation.
     *
     * @param \Magento\Framework\Phrase $message
     * @param string $url
     * @return string
     */
    protected function getConfirmPostClick(\Magento\Framework\Phrase $message, string $url): string
    {
        $escaper = $this->context->getEscaper();
        /** @var string $escaped escapeHtml() returns an array only when handed one */
        $escaped = $escaper->escapeHtml((string)$message);
        $confirm = $escaper->escapeJs($escaped);

        return 'deleteConfirm(\'' . $confirm . '\', \'' . $url . '\', {"data": {}})';
    }
}
