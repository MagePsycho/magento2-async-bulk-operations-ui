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

use Magento\Authorization\Model\UserContextInterface;
use Magento\Framework\Data\OptionSourceInterface;

/**
 * User types that can own a bulk.
 */
class UserType implements OptionSourceInterface
{
    /**
     * Type value to label.
     *
     * @return array<int, \Magento\Framework\Phrase>
     */
    public function getLabels(): array
    {
        return [
            UserContextInterface::USER_TYPE_INTEGRATION => __('Integration'),
            UserContextInterface::USER_TYPE_ADMIN       => __('Admin'),
            UserContextInterface::USER_TYPE_CUSTOMER    => __('Customer'),
            UserContextInterface::USER_TYPE_GUEST       => __('Guest'),
        ];
    }

    /**
     * @inheritdoc
     * @return array<int, array<string, mixed>>
     */
    public function toOptionArray()
    {
        $options = [];
        foreach ($this->getLabels() as $value => $label) {
            $options[] = ['value' => $value, 'label' => $label];
        }

        return $options;
    }
}
