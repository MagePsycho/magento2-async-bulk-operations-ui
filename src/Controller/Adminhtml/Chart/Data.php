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

namespace MagePsycho\AsyncOperationsUi\Controller\Adminhtml\Chart;

use Magento\Backend\App\Action;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\ResultFactory;
use MagePsycho\AsyncOperationsUi\Model\Config;
use MagePsycho\AsyncOperationsUi\Model\Statistics;

/**
 * JSON feed behind the dashboard charts, so the period selector does not reload the grid.
 */
class Data extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'MagePsycho_AsyncOperationsUi::bulk';

    /**
     * @param Action\Context $context
     * @param Statistics $statistics
     * @param Config $config
     */
    public function __construct(
        Action\Context $context,
        private Statistics $statistics,
        private Config $config
    ) {
        parent::__construct($context);
    }

    /**
     * @return Json
     */
    public function execute()
    {
        /** @var Json $result */
        $result = $this->resultFactory->create(ResultFactory::TYPE_JSON);

        /* With the panel switched off the endpoint has no caller - do not run the aggregates. */
        if (!$this->config->isDashboardEnabled()) {
            return $result->setHttpResponseCode(404)->setData(['error' => (string)__('The dashboard is disabled.')]);
        }

        $days = (int)$this->getRequest()->getParam('days', $this->config->getDefaultPeriod());

        try {
            return $result->setData($this->statistics->getDashboardData($days));
        } catch (\Throwable $e) {
            return $result->setHttpResponseCode(500)->setData(['error' => $e->getMessage()]);
        }
    }
}
