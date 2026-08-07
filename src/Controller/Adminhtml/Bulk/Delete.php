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

use Magento\AsynchronousOperations\Model\BulkManagement;
use Magento\Backend\App\Action;
use Magento\Backend\Model\View\Result\Redirect;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use MagePsycho\AsyncOperationsUi\Model\BulkRepository;

/**
 * Delete one bulk and its operations.
 */
class Delete extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'MagePsycho_AsyncOperationsUi::delete';

    /**
     * @param Action\Context $context
     * @param BulkManagement $bulkManagement
     * @param BulkRepository $bulkRepository
     */
    public function __construct(
        Action\Context $context,
        private BulkManagement $bulkManagement,
        private BulkRepository $bulkRepository
    ) {
        parent::__construct($context);
    }

    /**
     * @return Redirect
     */
    public function execute()
    {
        /** @var Redirect $redirect */
        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
        $uuid     = (string)$this->getRequest()->getParam('uuid', '');

        if ($uuid === '' || $this->bulkRepository->getByUuid($uuid) === null) {
            $this->messageManager->addErrorMessage((string)__('This bulk operation no longer exists.'));

            return $redirect->setPath('*/*/index');
        }

        try {
            /*
             * deleteBulk() takes the uuid, not the table's primary key: etc/di.xml of
             * Magento_AsynchronousOperations declares uuid as the identifierField of
             * BulkSummaryInterface, so the entity manager loads by it.
             */
            $this->bulkManagement->deleteBulk($uuid);
            $this->messageManager->addSuccessMessage((string)__('The bulk operation has been deleted.'));
        } catch (\Exception $e) {
            $this->messageManager->addExceptionMessage($e, (string)__('The bulk could not be deleted.'));
        } catch (\Throwable $e) {
            $this->messageManager->addErrorMessage((string)__('The bulk could not be deleted.'));
        }

        return $redirect->setPath('*/*/index');
    }
}
