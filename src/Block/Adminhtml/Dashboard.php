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
use Magento\Framework\Serialize\Serializer\Json;
use MagePsycho\AsyncOperationsUi\Model\Config;
use MagePsycho\AsyncOperationsUi\Model\Source\ChartPeriod;
use MagePsycho\AsyncOperationsUi\Model\Statistics;

/**
 * Chart panel rendered above the bulk grid.
 *
 * The first payload is embedded server-side so the charts draw without a round trip; changing the
 * period then re-fetches from the chart controller. Switching the panel off in the store
 * configuration skips the aggregate queries as well, not just the markup.
 */
class Dashboard extends Template
{
    /**
     * @var array<string, mixed>|null
     */
    private $data;

    /**
     * @param Context $context
     * @param Statistics $statistics
     * @param Json $json
     * @param Config $config
     * @param ChartPeriod $chartPeriod
     * @param array<string, mixed> $data
     * @SuppressWarnings(PHPMD.ExcessiveParameterList)
     */
    public function __construct(
        Context $context,
        private Statistics $statistics,
        private Json $json,
        private Config $config,
        private ChartPeriod $chartPeriod,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Nothing is rendered - and no aggregate query is run - when the panel is switched off.
     *
     * @return string
     */
    protected function _toHtml()
    {
        return $this->config->isDashboardEnabled() ? parent::_toHtml() : '';
    }

    /**
     * Selectable periods for the timeline chart.
     *
     * @return array<int, \Magento\Framework\Phrase>
     */
    public function getPeriods(): array
    {
        return $this->chartPeriod->getLabels();
    }

    /**
     * @return int
     */
    public function getDefaultPeriod(): int
    {
        return $this->config->getDefaultPeriod();
    }

    /**
     * Aggregated dashboard data. A failure here must not take the grid down with it.
     *
     * @return array<string, mixed>
     */
    public function getDashboardData(): array
    {
        if ($this->data !== null) {
            return $this->data;
        }

        try {
            return $this->data = $this->statistics->getDashboardData($this->getDefaultPeriod());
        } catch (\Throwable $e) {
            $this->_logger->error('MagePsycho_AsyncOperationsUi dashboard: ' . $e->getMessage());

            return $this->data = [];
        }
    }

    /**
     * @return string
     */
    public function getDashboardDataJson(): string
    {
        return (string)$this->json->serialize($this->getDashboardData());
    }

    /**
     * @return string
     */
    public function getChartDataUrl(): string
    {
        return $this->getUrl('magepsycho_asyncoperationsui/chart/data');
    }

    /**
     * KPI tiles, in display order.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getKpiTiles(): array
    {
        $kpi = $this->getDashboardData()['kpi'] ?? [];
        if (!$kpi) {
            return [];
        }

        return [
            ['label' => __('Bulks'), 'value' => (string)$kpi['bulks'], 'modifier' => ''],
            ['label' => __('Bulks In Progress'), 'value' => (string)$kpi['bulks_in_progress'], 'modifier' => 'progress'],
            ['label' => __('Bulks With Failures'), 'value' => (string)$kpi['bulks_failed'], 'modifier' => 'failed'],
            ['label' => __('Operations'), 'value' => (string)$kpi['operations'], 'modifier' => ''],
            ['label' => __('Operations Open'), 'value' => (string)$kpi['operations_open'], 'modifier' => 'progress'],
            ['label' => __('Operations Failed'), 'value' => (string)$kpi['operations_failed'], 'modifier' => 'failed'],
            ['label' => __('Success Rate'), 'value' => $kpi['success_rate'] . '%', 'modifier' => 'success'],
        ];
    }
}
