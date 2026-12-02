<?php /** @noinspection PhpDeprecationInspection The attribute grid of Magento is a legacy grid widget. */

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogAttributeFilterHidden\Plugin\LayeredNavigation\Observer;

use Infrangible\CatalogAttributeFilterHidden\Model\HiddenFilter;
use Magento\Backend\Block\Widget\Grid\Extended;
use Magento\Framework\DataObject;
use Magento\Framework\Event\Observer;
use Magento\LayeredNavigation\Observer\Grid\ProductAttributeGridBuildObserver;

/**
 * Adds the option "Filterable (hidden)" to the column "Use in Layered Navigation" of the product attribute grid
 * (Stores > Attributes > Product), which Magento's layered navigation adds: the grid shows it for hidden attributes and
 * can be filtered by it.
 */
class AttributeGrid
{
    /**
     * Adds the option before "No" if Magento added the column.
     *
     * @param ProductAttributeGridBuildObserver $subject
     * @param mixed $result
     * @param Observer $observer
     *
     * @return void
     * @noinspection PhpUnusedParameterInspection
     */
    public function afterExecute(
        ProductAttributeGridBuildObserver $subject,
        mixed $result,
        Observer $observer
    ): void {
        $grid = $observer->getData('grid');
        $column = $grid instanceof Extended ? $grid->getColumn('is_filterable') : null;

        // the column is missing if the output of Magento_LayeredNavigation is disabled
        if (! $column instanceof DataObject) {
            return;
        }

        $options = $column->getData('options');
        $options = is_array($options) ? $options : [];
        $no = $options[ 0 ] ?? null;

        unset($options[ 0 ]);
        $options[ HiddenFilter::IS_FILTERABLE ] = __('Filterable (hidden)');

        if ($no !== null) {
            $options[ 0 ] = $no;
        }

        $column->setData('options', $options);
    }
}
