<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogAttributeFilterHidden\Plugin\LayeredNavigation\Observer;

use Infrangible\CatalogAttributeFilterHidden\Model\HiddenFilter;
use Magento\Framework\Data\Form;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\Event\Observer;
use Magento\LayeredNavigation\Observer\Edit\Tab\Front\ProductAttributeFormBuildFrontTabObserver;

/**
 * Adds the option "Filterable (hidden)" to the field "Use in Layered Navigation" of the product attribute form
 * (Stores > Attributes > Product, tab "Storefront Properties"), which Magento's layered navigation adds.
 */
class AttributeForm
{
    /**
     * Adds the option after "Filterable (no results)" if Magento added the field.
     *
     * @param ProductAttributeFormBuildFrontTabObserver $subject
     * @param mixed $result
     * @param Observer $observer
     *
     * @return void
     * @noinspection PhpUnusedParameterInspection
     */
    public function afterExecute(
        ProductAttributeFormBuildFrontTabObserver $subject,
        mixed $result,
        Observer $observer
    ): void {
        $form = $observer->getData('form');
        $element = $form instanceof Form ? $form->getElement('is_filterable') : null;

        // the field is missing if the output of Magento_LayeredNavigation is disabled
        if (! $element instanceof AbstractElement) {
            return;
        }

        $values = $element->getData('values');
        $values = is_array($values) ? $values : [];

        $hidden = (string)HiddenFilter::IS_FILTERABLE;

        foreach ($values as $value) {
            if (is_array($value) && in_array($value[ 'value' ] ?? null, [HiddenFilter::IS_FILTERABLE, $hidden], true)) {
                return;
            }
        }

        $values[] = ['value' => $hidden, 'label' => __('Filterable (hidden)')];

        $element->setData('values', $values);
    }
}
