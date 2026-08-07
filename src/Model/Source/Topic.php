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

namespace MagePsycho\AsyncOperationsUi\Model\Source;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Data\OptionSourceInterface;

/**
 * Distinct queue topics present in magento_operation, for the operations grid filter.
 */
class Topic implements OptionSourceInterface
{
    /**
     * @var array<int, array<string, string>>|null
     */
    private $options;

    /**
     * @param ResourceConnection $resourceConnection
     */
    public function __construct(
        private ResourceConnection $resourceConnection
    ) {
    }

    /**
     * @inheritdoc
     * @return array<int, array<string, mixed>>
     */
    public function toOptionArray()
    {
        if ($this->options !== null) {
            return $this->options;
        }

        $connection = $this->resourceConnection->getConnection();
        $select     = $connection->select()
            ->distinct()
            ->from($this->resourceConnection->getTableName('magento_operation'), ['topic_name'])
            ->where('topic_name IS NOT NULL')
            ->order('topic_name ASC');

        $this->options = [];
        foreach ($connection->fetchCol($select) as $topic) {
            $this->options[] = ['value' => $topic, 'label' => $topic];
        }

        return $this->options;
    }
}
