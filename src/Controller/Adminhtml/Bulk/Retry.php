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
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\LocalizedException;
use MagePsycho\AsyncOperationsUi\Model\BulkRepository;
use MagePsycho\AsyncOperationsUi\Model\BulkRetry as BulkRetryService;

/**
 * Re-queue the failed operations of one bulk.
 */
class Retry extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'MagePsycho_AsyncOperationsUi::retry';

    /**
     * @param Action\Context $context
     * @param BulkRetryService $bulkRetry
     * @param BulkRepository $bulkRepository
     */
    public function __construct(
        Action\Context $context,
        private BulkRetryService $bulkRetry,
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
            $affected     = $this->bulkRetry->retry($uuid);
            $unretriable  = $this->bulkRetry->getUnretriableCount($uuid);

            if ($affected > 0) {
                $this->messageManager->addSuccessMessage(
                    (string)__('%1 operation(s) have been scheduled for retry.', $affected)
                );
            } else {
                $this->messageManager->addNoticeMessage(
                    (string)__('No operation of this bulk could be retried.')
                );
            }
            if ($unretriable > 0) {
                $this->messageManager->addNoticeMessage(
                    (string)__('%1 failed operation(s) carry no error code and cannot be retried.', $unretriable)
                );
            }
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        } catch (\Exception $e) {
            $this->messageManager->addExceptionMessage($e, (string)__('The bulk could not be retried.'));
        } catch (\Throwable $e) {
            $this->messageManager->addErrorMessage((string)__('The bulk could not be retried.'));
        }

        return $redirect->setPath('*/*/view', ['uuid' => $uuid]);
    }
}
