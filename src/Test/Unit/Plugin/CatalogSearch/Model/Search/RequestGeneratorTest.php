<?php /** @noinspection PhpDeprecationInspection Magento builds the search requests with it, there is no replacement. */

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogAttributeFilterHidden\Test\Unit\Plugin\CatalogSearch\Model\Search;

use FeWeDev\Base\Variables;
use Infrangible\CatalogAttributeFilterHidden\Plugin\CatalogSearch\Model\Search\RequestGenerator;
use Magento\Catalog\Model\ResourceModel\Eav\Attribute;
use Magento\Catalog\Model\ResourceModel\Product\Attribute\Collection;
use Magento\Catalog\Model\ResourceModel\Product\Attribute\CollectionFactory;
use Magento\CatalogSearch\Model\Search\RequestGenerator\GeneratorInterface;
use Magento\CatalogSearch\Model\Search\RequestGenerator\GeneratorResolver;
use PHPUnit\Framework\TestCase;

/**
 * Tests adding the hidden attributes to the search request of the category pages.
 */
class RequestGeneratorTest extends TestCase
{
    /**
     * Runs the plugin with the hidden attributes on the request that Magento generated.
     *
     * @param list<string> $attributeCodes codes of the hidden attributes
     * @param array<string, mixed> $result
     *
     * @return array<string, mixed>
     */
    private function generate(array $attributeCodes, array $result): array
    {
        $attributes = [];

        foreach ($attributeCodes as $attributeCode) {
            $attribute = $this->createStub(Attribute::class);
            $attribute->method('getAttributeCode')->willReturn($attributeCode);
            $attribute->method('getBackendType')->willReturn('int');
            $attributes[] = $attribute;
        }

        $collection = $this->createStub(Collection::class);
        $collection->method('getItems')->willReturn($attributes);

        $collectionFactory = $this->createStub(CollectionFactory::class);
        $collectionFactory->method('create')->willReturn($collection);

        $generator = $this->createStub(GeneratorInterface::class);
        $generator->method('getFilterData')->willReturnCallback(
            fn(Attribute $attribute, string $name): array => ['name' => $name, 'type' => 'termFilter']
        );
        $generator->method('getAggregationData')->willReturnCallback(
            fn(Attribute $attribute, string $name): array => ['name' => $name, 'type' => 'termBucket']
        );

        $generatorResolver = $this->createStub(GeneratorResolver::class);
        $generatorResolver->method('getGeneratorForType')->willReturn($generator);

        $plugin = new RequestGenerator($collectionFactory, $generatorResolver, new Variables());

        return $plugin->afterGenerate(
            $this->createStub(\Magento\CatalogSearch\Model\Search\RequestGenerator::class),
            $result
        );
    }

    /**
     * @return void
     */
    public function testAddsHiddenAttributes(): void
    {
        $magentoRequest = [
            'queries'      => [
                'catalog_view_container' => [
                    'queryReference' => [['clause' => 'must', 'ref' => 'color_query']],
                ],
            ],
            'filters'      => ['color_filter' => ['name' => 'color_filter']],
            'aggregations' => ['color_bucket' => ['name' => 'color_bucket']],
        ];

        $result = $this->generate(
            ['brand'],
            ['catalog_view_container' => $magentoRequest, 'quick_search_container' => ['filters' => []]]
        );

        $this->assertSame(
            [
                'queries'      => [
                    'catalog_view_container' => [
                        'queryReference' => [
                            ['clause' => 'must', 'ref' => 'color_query'],
                            ['clause' => 'must', 'ref' => 'brand_query'],
                        ],
                    ],
                    'brand_query'            => [
                        'name'            => 'brand_query',
                        'type'            => 'filteredQuery',
                        'filterReference' => [['clause' => 'must', 'ref' => 'brand_filter']],
                    ],
                ],
                'filters'      => [
                    'color_filter' => ['name' => 'color_filter'],
                    'brand_filter' => ['name' => 'brand_filter', 'type' => 'termFilter'],
                ],
                'aggregations' => [
                    'color_bucket' => ['name' => 'color_bucket'],
                    'brand_bucket' => ['name' => 'brand_bucket', 'type' => 'termBucket'],
                ],
            ],
            $result[ 'catalog_view_container' ]
        );
        $this->assertSame(['filters' => []], $result[ 'quick_search_container' ]);
    }

    /**
     * @return void
     */
    public function testKeepsAttributesThatMagentoAdded(): void
    {
        $request = [
            'catalog_view_container' => [
                'filters' => ['color_filter' => ['name' => 'color_filter']],
            ],
        ];

        $this->assertSame($request, $this->generate(['color', 'price', 'category_ids'], $request));
    }
}
