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
require dirname(__DIR__, 5) . '/app/bootstrap.php';

$mode      = $argv[1] ?? 'synthetic';
$bootstrap = \Magento\Framework\App\Bootstrap::create(BP, $_SERVER);
$om        = $bootstrap->getObjectManager();
$om->get(\Magento\Framework\App\State::class)->setAreaCode('adminhtml');
$om->configure($om->get(\Magento\Framework\ObjectManager\ConfigLoaderInterface::class)->load('adminhtml'));

$connection = $om->get(\Magento\Framework\App\ResourceConnection::class)->getConnection();

if ($mode === 'clean') {
    $connection->delete('magento_operation', ['bulk_uuid LIKE ?' => 'mp-seed-%']);
    $rows = $connection->delete('magento_bulk', ['uuid LIKE ?' => 'mp-seed-%']);
    printf("removed %d synthetic bulk(s) and their operations\n", $rows);

    return;
}

if ($mode === 'synthetic') {
    $connection->delete('magento_operation', ['bulk_uuid LIKE ?' => 'mp-seed-%']);
    $connection->delete('magento_bulk', ['uuid LIKE ?' => 'mp-seed-%']);

    $userId = (int)$connection->fetchOne('SELECT user_id FROM admin_user ORDER BY user_id LIMIT 1');
    /* topic => how many operations, and how they end up. Spread over the last two weeks. */
    $plan = [
        ['days' => 13, 'topic' => 'async.V1.products.POST', 'desc' => 'Bulk product import', 'ops' => [1, 1, 1, 1, 1, 1, 1, 1]],
        ['days' => 12, 'topic' => 'async.V1.products.PUT', 'desc' => 'Bulk price update', 'ops' => [1, 1, 1, 2, 3]],
        ['days' => 10, 'topic' => 'async.V1.orders.POST', 'desc' => 'Bulk order status sync', 'ops' => [1, 1, 1, 1, 1, 1]],
        ['days' => 9, 'topic' => 'async.V1.products.PUT', 'desc' => 'Bulk stock update', 'ops' => [1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 3]],
        ['days' => 7, 'topic' => 'async.V1.customers.POST', 'desc' => 'Bulk customer import', 'ops' => [1, 1, 5, 5]],
        ['days' => 5, 'topic' => 'async.V1.products.PUT', 'desc' => 'Bulk media gallery update', 'ops' => [1, 1, 1, 1]],
        ['days' => 4, 'topic' => 'async.V1.products.POST', 'desc' => 'Bulk product import', 'ops' => []],
        ['days' => 3, 'topic' => 'async.V1.orders.PUT', 'desc' => 'Bulk shipment create', 'ops' => [1, 1, 1, 2, 2, 3]],
        ['days' => 1, 'topic' => 'async.V1.products.PUT', 'desc' => 'Bulk attribute update', 'ops' => [1, 1, 1, 1, 4, 4, 4]],
        ['days' => 0, 'topic' => 'async.V1.products.PUT', 'desc' => 'Bulk price update', 'ops' => [1, 1, 4, 4, 4, 4]],
    ];

    $index = 0;
    foreach ($plan as $entry) {
        $uuid  = sprintf('mp-seed-%04d', ++$index);
        $start = date('Y-m-d H:i:s', (int)strtotime('-' . $entry['days'] . ' day +' . ($index * 37) . ' minute'));
        $connection->insert('magento_bulk', [
            'uuid'            => $uuid,
            'user_id'         => $userId ?: null,
            'user_type'       => 2,
            'description'     => $entry['desc'],
            'operation_count' => count($entry['ops']),
            'start_time'      => $start,
        ]);
        foreach ($entry['ops'] as $key => $status) {
            $failed = in_array($status, [2, 3, 5], true);
            $connection->insert('magento_operation', [
                'operation_key'         => $key,
                'bulk_uuid'             => $uuid,
                'topic_name'            => $entry['topic'],
                'serialized_data'       => json_encode(['entity_id' => $key + 1, 'store_id' => 1]),
                'result_serialized_data' => $failed ? json_encode(['error' => 'demo failure']) : null,
                'status'                => $status,
                'error_code'            => $failed ? 1000 + $status : null,
                'result_message'        => $failed ? 'Demo failure for status ' . $status : null,
                'started_at'            => $status === 4 ? null : $start,
            ]);
        }
    }
    printf("inserted %d synthetic bulks (uuid prefix mp-seed-)\n", count($plan));

    return;
}

if ($mode !== 'real') {
    echo "unknown mode: $mode\n";

    return;
}

/*
 * Real path: publish to the async queue exactly like the async REST API does, so the bulk and its
 * operations are created by Magento itself and later consumed by async.operations.all.
 * Only throwaway SKUs are touched - no existing catalog data is read or written.
 */
$massSchedule = $om->get(\Magento\AsynchronousOperations\Model\MassSchedule::class);
$userId       = (int)$connection->fetchOne('SELECT user_id FROM admin_user ORDER BY user_id LIMIT 1');
/* "Default" exists per entity type - the product one is the only valid set for a product save. */
$attributeSet = (int)$connection->fetchOne(
    'SELECT s.attribute_set_id FROM eav_attribute_set s'
    . ' INNER JOIN eav_entity_type t ON t.entity_type_id = s.entity_type_id'
    . " WHERE t.entity_type_code = 'catalog_product' AND s.attribute_set_name = 'Default'"
);

$skus = ['mp-async-demo-1', 'mp-async-demo-2', 'mp-async-demo-3'];

/*
 * The queue validator type-checks each topic parameter, so the payload has to carry real service
 * data objects - the same thing the async REST controller builds from the request body.
 */
$productFactory   = $om->get(\Magento\Catalog\Api\Data\ProductInterfaceFactory::class);
$dataObjectHelper = $om->get(\Magento\Framework\Api\DataObjectHelper::class);

$create = [];
foreach ($skus as $i => $sku) {
    $product = $productFactory->create();
    $dataObjectHelper->populateWithArray(
        $product,
        [
            'sku'              => $sku,
            'name'             => 'MagePsycho Async Demo ' . ($i + 1),
            'attribute_set_id' => $attributeSet,
            'price'            => 9.99,
            'status'           => 2,
            'visibility'       => 1,
            'type_id'          => 'simple',
        ],
        \Magento\Catalog\Api\Data\ProductInterface::class
    );
    $create[] = ['product' => $product, 'saveOptions' => false];
}

$saveTopic   = 'async.magento.catalog.api.productrepositoryinterface.save.post';
$deleteTopic = 'async.magento.catalog.api.productrepositoryinterface.deletebyid.delete';

$result = $massSchedule->publishMass($saveTopic, $create, null, $userId ?: null);
printf("bulk A (create %d products): %s\n", count($create), $result->getBulkUuid());

$missing = [];
foreach (['mp-does-not-exist-1', 'mp-does-not-exist-2', 'mp-does-not-exist-3', 'mp-does-not-exist-4'] as $sku) {
    $missing[] = ['sku' => $sku];
}
$result = $massSchedule->publishMass($deleteTopic, $missing, null, $userId ?: null);
printf("bulk B (delete %d unknown SKUs, expected to fail): %s\n", count($missing), $result->getBulkUuid());

$remove = [];
foreach ($skus as $sku) {
    $remove[] = ['sku' => $sku];
}
$result = $massSchedule->publishMass($deleteTopic, $remove, null, $userId ?: null);
printf("bulk C (delete the demo products again): %s\n", $result->getBulkUuid());

echo "published - now run: bin/magento queue:consumers:start async.operations.all --max-messages=20\n";
