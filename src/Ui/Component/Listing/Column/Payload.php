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

use Magento\Framework\Bulk\OperationInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Ui\Component\Listing\Columns\Column;
use MagePsycho\AsyncOperationsUi\Model\ResourceModel\StatusExpression;

/**
 * Prepares the operation payload blobs for the "View Payload" modal: pretty-printed request and
 * result JSON, plus the flag that decides whether the cell offers a link at all.
 *
 * The payload travels with the row data - it is already loaded - so opening the modal costs no
 * request. Blobs above MAX_BYTES are not shipped to the browser: a handful of oversized rows would
 * otherwise dwarf the rest of the grid response.
 */
class Payload extends Column
{
    /**
     * Largest payload shipped to the grid, per field.
     */
    private const MAX_BYTES = 16384;

    /**
     * @param ContextInterface $context
     * @param UiComponentFactory $uiComponentFactory
     * @param Json $json
     * @param array<string, mixed> $components
     * @param array<string, mixed> $data
     */
    public function __construct(
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
        private Json $json,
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

        $name = $this->getData('name');
        foreach ($dataSource['data']['items'] as &$item) {
            $request = $this->formatRequest((string)($item['serialized_data'] ?? ''));
            $result  = $this->format((string)($item['result_serialized_data'] ?? ''));

            /*
             * Both panes always say something. The consumer clears serialized_data once an
             * operation completes, and result_serialized_data only ever holds the body of a
             * successful synchronous call - so an empty pane is normal and needs explaining,
             * not hiding.
             */
            $item[$name] = [
                'request'  => $request !== '' ? $request : $this->missingRequestNotice($result),
                'result'   => $result !== '' ? $result : $this->missingResultNotice((int)($item['status'] ?? 0)),
                'has_data' => $request !== '' || $result !== '',
            ];

            /* The raw blobs have served their purpose - keep them out of the grid response. */
            unset($item['serialized_data'], $item['result_serialized_data']);
        }

        return $dataSource;
    }

    /**
     * The request body, unwrapped from the operation envelope.
     *
     * serialized_data is not the API request: it is {entity_id, entity_link, meta_information},
     * where meta_information carries the request body as a JSON string of its own - encoded twice.
     * Showing the envelope means showing three fields nobody needs and hiding the one that matters.
     *
     * @param string $blob
     * @return string
     */
    private function formatRequest(string $blob): string
    {
        if ($blob === '') {
            return '';
        }
        if (strlen($blob) > self::MAX_BYTES) {
            return $this->tooLarge($blob);
        }

        try {
            $decoded = $this->json->unserialize($blob);
        } catch (\InvalidArgumentException $e) {
            return $blob;
        }

        if (is_array($decoded) && array_key_exists('meta_information', $decoded)) {
            $meta = $decoded['meta_information'];
            if (is_string($meta) && $meta !== '') {
                try {
                    $meta = $this->json->unserialize($meta);
                } catch (\InvalidArgumentException $e) {
                    /* Not JSON after all - show the string as stored. */
                    return $meta;
                }
            }
            $decoded = $meta;
        }

        return $this->prettyPrint($decoded, $blob);
    }

    /**
     * Pretty-print when the blob is JSON, hand back the raw string when it is not, and refuse
     * anything oversized.
     *
     * @param string $blob
     * @return string
     */
    private function format(string $blob): string
    {
        if ($blob === '') {
            return '';
        }
        if (strlen($blob) > self::MAX_BYTES) {
            return $this->tooLarge($blob);
        }

        try {
            $decoded = $this->json->unserialize($blob);
        } catch (\InvalidArgumentException $e) {
            return $blob;
        }

        return $this->prettyPrint($decoded, $blob);
    }

    /**
     * @param mixed $decoded
     * @param string $fallback
     * @return string
     */
    private function prettyPrint($decoded, string $fallback): string
    {
        if (is_string($decoded)) {
            return $decoded;
        }

        $pretty = json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return $pretty !== false ? $pretty : $fallback;
    }

    /**
     * Why the request pane is empty.
     *
     * @param string $result
     * @return string
     */
    private function missingRequestNotice(string $result): string
    {
        return $result !== ''
            ? (string)__('Cleared when the operation completed.')
            : (string)__('No request payload stored.');
    }

    /**
     * Why the response pane is empty.
     *
     * Magento only writes result_serialized_data when the underlying synchronous call returned a
     * body, so a failed or still-open operation legitimately has none.
     *
     * @param int $status
     * @return string
     */
    private function missingResultNotice(int $status): string
    {
        if ($status === OperationInterface::STATUS_TYPE_OPEN) {
            return (string)__('Not processed yet - this operation is still open.');
        }
        if (in_array($status, StatusExpression::FAILED_STATUSES, true)) {
            return (string)__('No response stored - the operation failed before returning a body. See the Result Message column.');
        }

        return (string)__('No response stored.');
    }

    /**
     * @param string $blob
     * @return string
     */
    private function tooLarge(string $blob): string
    {
        return (string)__('Payload is %1 KB - too large to display here.', round(strlen($blob) / 1024, 1));
    }
}
