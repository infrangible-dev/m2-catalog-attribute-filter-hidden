<?php /** @noinspection PhpDeprecationInspection The attribute grid of Magento is a legacy grid widget. */

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogAttributeFilterHidden\Test\Unit\Plugin\LayeredNavigation;

use Infrangible\CatalogAttributeFilterHidden\Plugin\LayeredNavigation\Model\Attribute\Source\FilterableOptions;
use Infrangible\CatalogAttributeFilterHidden\Plugin\LayeredNavigation\Observer\AttributeForm;
use Infrangible\CatalogAttributeFilterHidden\Plugin\LayeredNavigation\Observer\AttributeGrid;
use Magento\Backend\Block\Widget\Grid\Column;
use Magento\Catalog\Block\Adminhtml\Product\Attribute\Grid;
use Magento\Framework\Data\Form;
use Magento\Framework\Data\Form\Element\Select;
use Magento\Framework\Event\Observer;
use Magento\Framework\Phrase;
use Magento\LayeredNavigation\Observer\Edit\Tab\Front\ProductAttributeFormBuildFrontTabObserver;
use Magento\LayeredNavigation\Observer\Grid\ProductAttributeGridBuildObserver;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;

/**
 * Tests the option "Filterable (hidden)" in the product attribute form and grid. The form element and the grid column
 * are partial mocks without mocked methods, so that they keep their data like the real objects.
 */
#[AllowMockObjectsWithoutExpectations]
class AdminOptionsTest extends TestCase
{
    /**
     * Returns the labels of the options as text.
     *
     * @param mixed $options
     *
     * @return array<int|string, mixed>
     */
    private function texts(mixed $options): array
    {
        $this->assertIsArray($options);

        $texts = [];

        foreach ($options as $key => $option) {
            if (is_array($option) && array_key_exists('label', $option)) {
                $option[ 'label' ] = $this->text($option[ 'label' ]);
                $texts[ $key ] = $option;
            } else {
                $texts[ $key ] = $this->text($option);
            }
        }

        return $texts;
    }

    /**
     * Returns the text of a translatable label, other values as they are.
     *
     * @param mixed $label
     *
     * @return mixed
     */
    private function text(mixed $label): mixed
    {
        return $label instanceof Phrase ? $label->getText() : $label;
    }

    /**
     * @return void
     */
    public function testAddsTheOptionToTheForm(): void
    {
        $element = $this->getMockBuilder(Select::class)->disableOriginalConstructor()->onlyMethods([])->getMock();
        $element->setData(
            'values',
            [
                ['value' => '0', 'label' => 'No'],
                ['value' => '1', 'label' => 'Filterable (with results)'],
                ['value' => '2', 'label' => 'Filterable (no results)'],
            ]
        );

        $form = $this->createStub(Form::class);
        $form->method('getElement')->willReturnCallback(
            fn(string $elementId): Select|false => $elementId === 'is_filterable' ? $element : false
        );

        $plugin = new AttributeForm();
        $subject = $this->createStub(
            ProductAttributeFormBuildFrontTabObserver::class
        );
        $observer = new Observer(['form' => $form]);

        $plugin->afterExecute($subject, null, $observer);
        // a second run, e.g. the event dispatched twice, adds no second option
        $plugin->afterExecute($subject, null, $observer);

        $this->assertSame(
            [
                ['value' => '0', 'label' => 'No'],
                ['value' => '1', 'label' => 'Filterable (with results)'],
                ['value' => '2', 'label' => 'Filterable (no results)'],
                ['value' => '3', 'label' => 'Filterable (hidden)'],
            ],
            $this->texts($element->getData('values'))
        );
    }

    /**
     * @return void
     */
    public function testAddsTheOptionToTheGrid(): void
    {
        $column = $this->getMockBuilder(Column::class)->disableOriginalConstructor()->onlyMethods([])->getMock();
        $column->setData(
            'options',
            ['1' => 'Filterable (with results)', '2' => 'Filterable (no results)', '0' => 'No']
        );

        $grid = $this->createStub(Grid::class);
        $grid->method('getColumn')->willReturnCallback(
            fn(string $columnId): Column|false => $columnId === 'is_filterable' ? $column : false
        );

        (new AttributeGrid())->afterExecute(
            $this->createStub(ProductAttributeGridBuildObserver::class),
            null,
            new Observer(['grid' => $grid])
        );

        $this->assertSame(
            [1 => 'Filterable (with results)', 2 => 'Filterable (no results)', 3 => 'Filterable (hidden)', 0 => 'No'],
            $this->texts($column->getData('options'))
        );
    }

    /**
     * @return void
     */
    public function testAddsTheOptionToTheUiComponents(): void
    {
        $result = (new FilterableOptions())->afterToOptionArray(
            $this->createStub(\Magento\LayeredNavigation\Model\Attribute\Source\FilterableOptions::class),
            [['value' => 0, 'label' => 'No'], ['value' => 2, 'label' => 'Filterable (no results)']]
        );

        $this->assertSame(
            [
                ['value' => 0, 'label' => 'No'],
                ['value' => 2, 'label' => 'Filterable (no results)'],
                ['value' => 3, 'label' => 'Filterable (hidden)'],
            ],
            $this->texts($result)
        );
    }

    /**
     * @return void
     */
    public function testIgnoresMissingFields(): void
    {
        $form = $this->createStub(Form::class);
        $form->method('getElement')->willReturn(false);

        (new AttributeForm())->afterExecute(
            $this->createStub(
                ProductAttributeFormBuildFrontTabObserver::class
            ),
            null,
            new Observer(['form' => $form])
        );

        $grid = $this->createStub(Grid::class);
        $grid->method('getColumn')->willReturn(false);

        (new AttributeGrid())->afterExecute(
            $this->createStub(ProductAttributeGridBuildObserver::class),
            null,
            new Observer(['grid' => $grid])
        );

        $this->addToAssertionCount(1);
    }
}
