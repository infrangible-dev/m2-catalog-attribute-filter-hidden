<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogAttributeFilterHidden\Plugin\LayeredNavigation\Model\Attribute\Source;

use Infrangible\CatalogAttributeFilterHidden\Model\HiddenFilter;

/**
 * Adds the option "Filterable (hidden)" to the options of "Use in Layered Navigation" in the UI components of the
 * product edit page: the form "New Attribute" and the grid of "Add Attribute".
 */
class FilterableOptions
{
    /**
     * Adds the option after "Filterable (no results)".
     *
     * @param \Magento\LayeredNavigation\Model\Attribute\Source\FilterableOptions $subject
     * @param array $result
     *
     * @return array
     * @noinspection PhpUnusedParameterInspection
     * @phpstan-param array<int|string, mixed> $result
     * @phpstan-return array<int|string, mixed>
     */
    public function afterToOptionArray(
        \Magento\LayeredNavigation\Model\Attribute\Source\FilterableOptions $subject,
        array $result
    ): array {
        $result[] = ['value' => HiddenFilter::IS_FILTERABLE, 'label' => __('Filterable (hidden)')];

        return $result;
    }
}
