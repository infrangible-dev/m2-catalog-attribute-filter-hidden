<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogAttributeFilterHidden\Model;

use FeWeDev\Base\Variables;
use Magento\Catalog\Model\Layer\Filter\AbstractFilter;
use Magento\Catalog\Model\Layer\Filter\Item;
use Magento\Eav\Model\Entity\Attribute\AbstractAttribute;

/**
 * Recognizes the filters of layered navigation whose attribute is "Filterable (hidden)": they filter the products, but
 * are not shown.
 */
class HiddenFilter
{
    /** The value of "Use in Layered Navigation" (column is_filterable) for "Filterable (hidden)". */
    public const IS_FILTERABLE = 3;

    /**
     * @param Variables $variables
     */
    public function __construct(protected Variables $variables)
    {
    }

    /**
     * Checks whether the attribute is "Filterable (hidden)".
     *
     * @param mixed $attribute
     *
     * @return bool
     */
    public function isHiddenAttribute(mixed $attribute): bool
    {
        return $attribute instanceof AbstractAttribute &&
            $this->variables->intValue($attribute->getData('is_filterable')) === self::IS_FILTERABLE;
    }

    /**
     * Checks whether the filter belongs to an attribute that is "Filterable (hidden)".
     *
     * Filters without attribute (the category filter) are never hidden.
     *
     * @param mixed $filter
     *
     * @return bool
     */
    public function isHidden(mixed $filter): bool
    {
        return $filter instanceof AbstractFilter && $this->isHiddenAttribute($filter->getData('attribute_model'));
    }

    /**
     * Removes the filters of hidden attributes.
     *
     * @param array $filters
     *
     * @return array
     * @phpstan-param array<int|string, mixed> $filters
     * @phpstan-return list<mixed>
     */
    public function removeHidden(array $filters): array
    {
        return array_values(array_filter($filters, fn(mixed $filter): bool => ! $this->isHidden($filter)));
    }

    /**
     * Removes the active filters ("Now Shopping by") of hidden attributes.
     *
     * @param array $items
     *
     * @return array
     * @phpstan-param array<int|string, mixed> $items
     * @phpstan-return list<mixed>
     */
    public function removeHiddenItems(array $items): array
    {
        return array_values(
            array_filter(
                $items,
                fn(mixed $item): bool => ! ($item instanceof Item && $this->isHidden($item->getData('filter')))
            )
        );
    }
}
