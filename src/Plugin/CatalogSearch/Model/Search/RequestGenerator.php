<?php /** @noinspection PhpDeprecationInspection Magento builds the search requests with it, there is no replacement. */

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogAttributeFilterHidden\Plugin\CatalogSearch\Model\Search;

use Infrangible\CatalogAttributeFilterHidden\Model\HiddenFilter;
use FeWeDev\Base\Variables;
use Magento\Catalog\Model\ResourceModel\Eav\Attribute;
use Magento\Catalog\Model\ResourceModel\Product\Attribute\CollectionFactory;
use Magento\CatalogSearch\Model\Search\RequestGenerator\GeneratorResolver;
use Magento\Framework\Search\Request\QueryInterface;

/**
 * Adds the hidden attributes to the search request of the category pages (catalog_view_container), with filter and
 * aggregation like Magento adds the attributes that are shown in layered navigation. Magento takes only attributes
 * with "Use in Layered Navigation" 1 or 2 (or attributes that are searchable); without the request filter a link with
 * the attribute did not filter the products, and without the aggregation Magento logged "The bucket doesn't exist".
 */
class RequestGenerator
{
    /** The search request of the category pages. */
    public const CONTAINER = 'catalog_view_container';

    /**
     * @param CollectionFactory $attributeCollectionFactory
     * @param GeneratorResolver $generatorResolver
     * @param Variables $variables
     */
    public function __construct(
        protected CollectionFactory $attributeCollectionFactory,
        protected GeneratorResolver $generatorResolver,
        protected Variables $variables
    ) {
    }

    /**
     * Adds query, filter and aggregation of the hidden attributes that Magento did not add.
     *
     * @param \Magento\CatalogSearch\Model\Search\RequestGenerator $subject
     * @param array $result
     *
     * @return array
     * @noinspection PhpUnusedParameterInspection
     * @phpstan-param array<string, mixed> $result
     * @phpstan-return array<string, mixed>
     */
    public function afterGenerate(\Magento\CatalogSearch\Model\Search\RequestGenerator $subject, array $result): array
    {
        $request = $this->arrayValue($result[ self::CONTAINER ] ?? []);
        $queries = $this->arrayValue($request[ 'queries' ] ?? []);
        $filters = $this->arrayValue($request[ 'filters' ] ?? []);
        $aggregations = $this->arrayValue($request[ 'aggregations' ] ?? []);
        $container = $this->arrayValue($queries[ self::CONTAINER ] ?? []);
        $references = $this->arrayValue($container[ 'queryReference' ] ?? []);
        $added = false;

        foreach ($this->getHiddenAttributes() as $attribute) {
            $attributeCode = $attribute->getAttributeCode();
            $filterName = $attributeCode . \Magento\CatalogSearch\Model\Search\RequestGenerator::FILTER_SUFFIX;

            // price and categories have their own requests, attributes that Magento added already stay as they are
            if (in_array($attributeCode, ['price', 'category_ids'], true) || array_key_exists($filterName, $filters)) {
                continue;
            }

            $queryName = $attributeCode . '_query';
            $bucketName = $attributeCode . \Magento\CatalogSearch\Model\Search\RequestGenerator::BUCKET_SUFFIX;
            // the resolver returns the default generator for unknown types
            $generator = $this->generatorResolver->getGeneratorForType(
                $this->variables->stringValueOrDefault($attribute->getBackendType())
            );

            $references[] = ['clause' => 'must', 'ref' => $queryName];
            $queries[ $queryName ] = [
                'name'            => $queryName,
                'type'            => QueryInterface::TYPE_FILTER,
                'filterReference' => [['clause' => 'must', 'ref' => $filterName]],
            ];
            $filters[ $filterName ] = $generator->getFilterData($attribute, $filterName);
            $aggregations[ $bucketName ] = $generator->getAggregationData($attribute, $bucketName);
            $added = true;
        }

        if ($added) {
            $container[ 'queryReference' ] = $references;
            $queries[ self::CONTAINER ] = $container;
            $request[ 'queries' ] = $queries;
            $request[ 'filters' ] = $filters;
            $request[ 'aggregations' ] = $aggregations;
            $result[ self::CONTAINER ] = $request;
        }

        return $result;
    }

    /**
     * Returns the product attributes that are "Filterable (hidden)".
     *
     * @return Attribute[]
     */
    protected function getHiddenAttributes(): array
    {
        $collection = $this->attributeCollectionFactory->create();
        $collection->addFieldToFilter('is_filterable', (string)HiddenFilter::IS_FILTERABLE);

        return array_values(
            array_filter($collection->getItems(), static fn(mixed $item): bool => $item instanceof Attribute)
        );
    }

    /**
     * Returns the value if it is an array, an empty array otherwise.
     *
     * @param mixed $value
     *
     * @return array
     * @phpstan-return array<int|string, mixed>
     */
    protected function arrayValue(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }
}
