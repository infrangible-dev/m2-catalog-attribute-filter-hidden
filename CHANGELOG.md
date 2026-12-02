# Changelog

## 2.0.0

### Breaking changes

- Requires Magento 2.4.6 or newer and PHP 8.1 or newer. Older versions of Magento and PHP 7.1 to 8.0 are no longer
  supported; use version 1.x for these.
- Requires `infrangible/m2-foundation` 3.0, `magento/module-backend`, `magento/module-catalog`,
  `magento/module-catalog-search`, `magento/module-eav`, `magento/module-layered-navigation` and `fewedev/base`.
- The preference for Magento's search request generator (`Magento\CatalogSearch\Model\Search\RequestGenerator`) was
  replaced by a plugin, so it no longer conflicts with other modules that replace the class.
- The plugins of the attribute form and grid were renamed to
  `Infrangible\CatalogAttributeFilterHidden\Plugin\LayeredNavigation\Observer\AttributeForm` and `AttributeGrid`.

### Fixed

- Filters of price and decimal attributes were not hidden, only those of dropdown and multiple select attributes.
- PHP 8.4 reported the implicitly nullable parameter of the request generator as deprecated.

### Added

- The option "Filterable (hidden)" in the form "New Attribute" and the grid "Add Attribute" of the product edit page.
- The label of the option is translated into 24 locales.
- Unit tests.
- README with the behavior, the requirements and the installation.

### Changed

- The module is loaded after the modules it uses.
- Checks with PHPStan level 9, the Magento coding standard and unit tests on every push.
