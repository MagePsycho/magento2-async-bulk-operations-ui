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
define([
    'jquery',
    'chartJs'
], function ($, Chart) {
    'use strict';

    /**
     * Stacked bars: one bar per day, split by operation status.
     *
     * @param {Object} timeline
     * @returns {Object}
     */
    function timelineConfig(timeline) {
        return {
            type: 'bar',
            data: {
                labels: timeline.labels,
                datasets: timeline.datasets.map(function (set) {
                    return {
                        label: set.label,
                        data: set.data,
                        backgroundColor: set.color,
                        borderWidth: 0
                    };
                })
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false
                },
                scales: {
                    x: {
                        stacked: true,
                        ticks: {
                            maxRotation: 0,
                            autoSkip: true,
                            maxTicksLimit: 12
                        }
                    },
                    y: {
                        stacked: true,
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    }
                },
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        };
    }

    /**
     * @param {Object} series
     * @returns {Object}
     */
    function doughnutConfig(series) {
        return {
            type: 'doughnut',
            data: {
                labels: series.labels,
                datasets: [{
                    data: series.data,
                    backgroundColor: series.colors,
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '55%',
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        };
    }

    return function (config, element) {
        var $root = $(element),
            charts = {},
            payload;

        try {
            payload = JSON.parse($root.attr('data-payload') || '{}');
        } catch (e) {
            payload = {};
        }

        /**
         * @param {String} name
         * @param {Object} chartConfig
         */
        function draw(name, chartConfig) {
            var canvas = $root.find('canvas[data-chart="' + name + '"]').get(0);

            if (!canvas || !chartConfig) {
                return;
            }

            if (charts[name]) {
                charts[name].destroy();
            }
            charts[name] = new Chart(canvas, chartConfig);
        }

        /**
         * @param {Object} data
         */
        function render(data) {
            if (data.timeline) {
                draw('timeline', timelineConfig(data.timeline));
            }

            if (data.bulk_status) {
                draw('bulkStatus', doughnutConfig(data.bulk_status));
            }

            if (data.operation_status) {
                draw('operationStatus', doughnutConfig(data.operation_status));
            }
        }

        render(payload);

        $root.on('change', '.mp-asyncops-period', function () {
            var days = $(this).val();

            $.ajax({
                url: config.dataUrl,
                data: {
                    days: days
                },
                dataType: 'json',
                showLoader: true
            }).done(function (data) {
                if (data && data.timeline) {
                    draw('timeline', timelineConfig(data.timeline));
                }
            });
        });
    };
});
