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

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * Store configuration of the module, under MagePsycho > Async Bulk Operations.
 */
class Config implements ConfigInterface
{
    public const XML_PATH_DASHBOARD_ENABLED = 'magepsycho_asyncoperationsui/dashboard/enabled';
    public const XML_PATH_DASHBOARD_PERIOD  = 'magepsycho_asyncoperationsui/dashboard/default_period';

    private const FALLBACK_PERIOD = 30;

    public function __construct(
        private ScopeConfigInterface $scopeConfig
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getConfigFlag($xmlPath, $storeId = null)
    {
        return $this->scopeConfig->isSetFlag(
            $xmlPath,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * @inheritDoc
     */
    public function getConfigValue($xmlPath, $storeId = null)
    {
        return $this->scopeConfig->getValue(
            $xmlPath,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * Whether the KPI tiles and charts are rendered above the grids.
     *
     * @return bool
     */
    public function isDashboardEnabled(): bool
    {
        return $this->getConfigFlag(self::XML_PATH_DASHBOARD_ENABLED);
    }

    /**
     * Period preselected in the timeline chart, in days.
     *
     * @return int
     */
    public function getDefaultPeriod(): int
    {
        $period = (int)$this->getConfigValue(self::XML_PATH_DASHBOARD_PERIOD);

        return $period > 0 ? $period : self::FALLBACK_PERIOD;
    }
}
