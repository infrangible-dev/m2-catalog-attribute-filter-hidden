<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogAttributeFilterHidden\Plugin\LayeredNavigation\Block;

use Infrangible\CatalogAttributeFilterHidden\Model\HiddenFilter;

/**
 * Leaves the filters of hidden attributes out of layered navigation. If only hidden filters are left, Magento does not
 * show the block.
 */
class Navigation
{
    /**
     * @param HiddenFilter $hiddenFilter
     */
    public function __construct(protected HiddenFilter $hiddenFilter)
    {
    }

    /**
     * Removes the filters of hidden attributes.
     *
     * @param \Magento\LayeredNavigation\Block\Navigation $subject
     * @param array $result
     *
     * @return array
     * @noinspection PhpUnusedParameterInspection
     * @phpstan-param array<int|string, mixed> $result
     * @phpstan-return list<mixed>
     */
    public function afterGetFilters(\Magento\LayeredNavigation\Block\Navigation $subject, array $result): array
    {
        return $this->hiddenFilter->removeHidden($result);
    }
}
