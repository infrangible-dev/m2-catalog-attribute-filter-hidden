<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogAttributeFilterHidden\Test\Unit\Model;

use FeWeDev\Base\Variables;
use Infrangible\CatalogAttributeFilterHidden\Model\HiddenFilter;
use Magento\Catalog\Model\Layer\Filter\AbstractFilter;
use Magento\Catalog\Model\Layer\Filter\Item;
use Magento\Catalog\Model\ResourceModel\Eav\Attribute;
use PHPUnit\Framework\TestCase;

/**
 * Tests recognizing and removing the filters of hidden attributes.
 */
class HiddenFilterTest extends TestCase
{
    /**
     * Creates an attribute with the value of "Use in Layered Navigation" as the database returns it.
     *
     * @param string $isFilterable
     *
     * @return Attribute
     */
    private function createAttribute(string $isFilterable): Attribute
    {
        $attribute = $this->createStub(Attribute::class);
        $attribute->method('getData')->willReturnCallback(
            fn(string $key = ''): ?string => $key === 'is_filterable' ? $isFilterable : null
        );

        return $attribute;
    }

    /**
     * Creates a filter with the attribute, or without attribute like the category filter.
     *
     * @param Attribute|null $attribute
     *
     * @return AbstractFilter
     */
    private function createFilter(?Attribute $attribute): AbstractFilter
    {
        $filter = $this->createStub(AbstractFilter::class);
        $filter->method('getData')->willReturnCallback(
            fn(string $key = ''): ?Attribute => $key === 'attribute_model' ? $attribute : null
        );

        return $filter;
    }

    /**
     * Creates an active filter ("Now Shopping by") of the filter.
     *
     * @param AbstractFilter $filter
     *
     * @return Item
     */
    private function createItem(AbstractFilter $filter): Item
    {
        $item = $this->createStub(Item::class);
        $item->method('getData')->willReturnCallback(
            fn(string $key = ''): ?AbstractFilter => $key === 'filter' ? $filter : null
        );

        return $item;
    }

    /**
     * @return void
     */
    public function testRecognizesHiddenAttributes(): void
    {
        $hiddenFilter = new HiddenFilter(new Variables());

        $this->assertTrue($hiddenFilter->isHiddenAttribute($this->createAttribute('3')));
        $this->assertFalse($hiddenFilter->isHiddenAttribute($this->createAttribute('1')));
        $this->assertFalse($hiddenFilter->isHiddenAttribute($this->createAttribute('0')));
        $this->assertFalse($hiddenFilter->isHiddenAttribute(null));
    }

    /**
     * @return void
     */
    public function testRemovesFiltersOfHiddenAttributes(): void
    {
        $hiddenFilter = new HiddenFilter(new Variables());
        $hidden = $this->createFilter($this->createAttribute('3'));
        $shown = $this->createFilter($this->createAttribute('1'));
        $category = $this->createFilter(null);

        $this->assertSame([$shown, $category], $hiddenFilter->removeHidden([$hidden, $shown, $category]));
    }

    /**
     * @return void
     */
    public function testRemovesActiveFiltersOfHiddenAttributes(): void
    {
        $hiddenFilter = new HiddenFilter(new Variables());
        $hidden = $this->createItem($this->createFilter($this->createAttribute('3')));
        $shown = $this->createItem($this->createFilter($this->createAttribute('2')));

        $this->assertSame([$shown], $hiddenFilter->removeHiddenItems([3 => $hidden, 5 => $shown]));
    }
}
