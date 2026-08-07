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
    'Magento_Ui/js/grid/columns/column',
    'mage/translate',
    'Magento_Ui/js/modal/modal'
], function ($, Column, $t) {
    'use strict';

    return Column.extend({
        defaults: {
            bodyTmpl: 'MagePsycho_AsyncOperationsUi/grid/cells/payload'
        },

        /**
         * @param {Object} row
         * @returns {Boolean}
         */
        hasPayload: function (row) {
            var value = row[this.index];

            return !!(value && value['has_data']);
        },

        /**
         * Build the modal once and reuse it - a grid page would otherwise leave 20 of them behind.
         *
         * @returns {jQuery}
         * @private
         */
        _getModal: function () {
            if (this.$modal) {
                return this.$modal;
            }

            this.$modal = $(
                '<div class="mp-asyncops-payload">' +
                    '<div class="mp-asyncops-payload__section">' +
                        '<span class="mp-asyncops-payload__title">' + $t('Request Payload') + '</span>' +
                        '<pre data-role="payload-request"></pre>' +
                    '</div>' +
                    '<div class="mp-asyncops-payload__section">' +
                        '<span class="mp-asyncops-payload__title">' + $t('Response') + '</span>' +
                        '<pre data-role="payload-result"></pre>' +
                    '</div>' +
                '</div>'
            ).appendTo('body');

            this.$modal.modal({
                type: 'slide',
                title: $t('Operation Payload'),
                buttons: []
            });

            return this.$modal;
        },

        /**
         * @param {String} value
         * @returns {String}
         * @private
         */
        _escapeHtml: function (value) {
            return value
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');
        },

        /**
         * Wrap JSON tokens in spans so CSS can colour them.
         *
         * The input is escaped first and only our own markup is added afterwards, so a payload can
         * never inject HTML into the modal.
         *
         * @param {String} json
         * @returns {String}
         * @private
         */
        _highlight: function (json) {
            var pattern = /("(\\u[a-zA-Z0-9]{4}|\\[^u]|[^\\"])*"\s*:?|\b(?:true|false|null)\b|-?\d+(?:\.\d+)?(?:[eE][+-]?\d+)?)/g;

            return this._escapeHtml(json).replace(pattern, function (match) {
                var cls = 'mp-json-number';

                if (/^"/.test(match)) {
                    cls = /:$/.test(match.trim()) ? 'mp-json-key' : 'mp-json-string';
                } else if (/^(?:true|false)$/.test(match)) {
                    cls = 'mp-json-boolean';
                } else if (match === 'null') {
                    cls = 'mp-json-null';
                }

                return '<span class="' + cls + '">' + match + '</span>';
            });
        },

        /**
         * Highlight when the pane holds JSON; fall back to plain text for raw blobs and notices.
         *
         * @param {jQuery} $pane
         * @param {String} content
         * @private
         */
        _renderPane: function ($pane, content) {
            if (!content) {
                $pane.empty();

                return;
            }

            try {
                JSON.parse(content);
            } catch (e) {
                $pane.text(content);

                return;
            }

            $pane.html(this._highlight(content));
        },

        /**
         * @param {Object} row
         */
        showPayload: function (row) {
            var value = row[this.index],
                $modal = this._getModal();

            if (!value) {
                return;
            }

            /* Both panes always carry text - the column supplies a notice when a payload is absent. */
            this._renderPane($modal.find('[data-role="payload-request"]'), value.request);
            this._renderPane($modal.find('[data-role="payload-result"]'), value.result);

            $modal.modal('openModal');
        }
    });
});
