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

namespace MagePsycho\AsyncOperationsUi\Controller\Adminhtml\Bulk;

use Magento\Backend\App\Action;
use Magento\Backend\Model\View\Result\Redirect;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Backend\Model\View\Result\Page;
use MagePsycho\AsyncOperationsUi\Model\BulkRepository;

/**
 * Single bulk: summary panel plus its operations grid.
 */
class View extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'MagePsycho_AsyncOperationsUi::bulk';

    /**
     * @param Action\Context $context
     * @param BulkRepository $bulkRepository
     */
    public function __construct(
        Action\Context $context,
        private BulkRepository $bulkRepository
    ) {
        parent::__construct($context);
    }

    /**
     * @return Page|Redirect
     */
    public function execute()
    {
        $uuid = (string)$this->getRequest()->getParam('uuid', '');
        if ($uuid === '' || !$this->bulkRepository->getByUuid($uuid)) {
            $this->messageManager->addErrorMessage((string)__('This bulk operation no longer exists.'));

            /** @var Redirect $redirect */
            $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);

            return $redirect->setPath('*/*/index');
        }

        /** @var Page $resultPage */
        $resultPage = $this->resultFactory->create(ResultFactory::TYPE_PAGE);
        $resultPage->setActiveMenu(self::ADMIN_RESOURCE);
        $resultPage->getConfig()->getTitle()->prepend((string)__('Bulk Operation %1', $uuid));

        return $resultPage;
    }
}
