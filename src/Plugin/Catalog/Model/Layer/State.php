<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogAttributeFilterHidden\Plugin\Catalog\Model\Layer;

use Infrangible\CatalogAttributeFilterHidden\Model\HiddenFilter;

/**
 * Leaves the active filters of hidden attributes out of "Now Shopping by", also of its "Clear All" link: the products
 * stay filtered.
 */
class State
{
    /**
     * @param HiddenFilter $hiddenFilter
     */
    public function __construct(protected HiddenFilter $hiddenFilter)
    {
    }

    /**
     * Removes the active filters of hidden attributes.
     *
     * @param \Magento\Catalog\Model\Layer\State $subject
     * @param array $result
     *
     * @return array
     * @noinspection PhpUnusedParameterInspection
     * @phpstan-param array<int|string, mixed> $result
     * @phpstan-return list<mixed>
     */
    public function afterGetFilters(\Magento\Catalog\Model\Layer\State $subject, array $result): array
    {
        return $this->hiddenFilter->removeHiddenItems($result);
    }
}
