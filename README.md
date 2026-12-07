# Magento Developer Assessment

This README is organized around the three required assessment parts. It records completed work, time spent, problems encountered, investigation, root causes, fixes, and test results.

## Part 1 – Project Setup

**Status:** Magento and Hyvä setup completed; final verification and company module activation should be confirmed.  
**Time spent:** 5 hours

### Environment and work completed

- Windows 11 with WSL2 and Ubuntu
- Docker Desktop with WSL integration
- Mark Shust Docker Magento
- Magento Open Source 2.4.8-p5
- Composer, MariaDB, and OpenSearch
- Configured the local domain `magento.test` and Magento administrator Two-Factor Authentication
- Installed Magento sample data and the Hyvä theme
- Created the `basem Custom` child theme based on Hyvä, with `registration.php` and `theme.xml`, and prepared its Tailwind CSS configuration
- Company modules: `Mindzer_GiftMessagePlus` and `Mindzer_EcoRating` — confirm both are installed and enabled
- Created a GitHub repository for the project

Docker was used to manage the services required by Magento without installing and configuring each service manually.

### Setup problems, causes, and fixes

#### Ubuntu was not installed

- **Symptom:** `wsl -l -v` reported that no Linux distributions were installed.
- **Root cause:** Ubuntu had not been installed in WSL.
- **Fix:** Ran `wsl --install -d Ubuntu` and verified it was running with WSL2.

#### Source directory was missing

- **Symptom:** The local `src` directory was not present after downloading Magento.
- **Root cause:** The application files were initially managed inside the Docker container rather than in the local source directory.
- **Fix:** Continued with `bin/setup magento.test` to configure the environment and synchronize the files.

#### Sudo authentication timed out

- **Symptom:** Setup stopped while requesting permission to modify `/etc/hosts`.
- **Root cause:** The sudo authentication request expired before the password was entered.
- **Fix:** Retried setup and provided the required system password in time.

#### Magento reported a missing database table

- **Symptom:** Setup reported that `cataloginventory_stock_cl` did not exist.
- **Unsuccessful attempt and why:** Re-running setup after an interrupted installation did not immediately resolve the error.
- **Possible root cause:** The interrupted setup may have left stale schema cache or an inconsistent database state. The exact cause was not confirmed.
- **Fix/result:** Investigated the missing table and continued troubleshooting; Magento installation was later completed successfully.

#### Local domain was misconfigured

- **Symptom:** `magento.test` did not resolve correctly in Windows.
- **Root cause:** The hosts-file entry began with `#`, so Windows treated it as a comment.
- **Fix:** Changed the entry to `127.0.0.1 magento.test` in `C:\Windows\System32\drivers\etc\hosts`.

#### SSL certificate warning

- **Symptom:** Chrome displayed “Your connection is not private.”
- **Possible root cause:** The local development certificate was not trusted by Windows.
- **Resolution:**  temporarily bypassed the warning.

#### Docker could not connect

- **Symptom:** `bin/start` returned a Docker API connection error.
- **Possible root cause:** Docker Desktop or its Linux engine was not running.
- **Fix:** Start Docker Desktop before running the Magento startup command.

#### Git author identity was missing

- **Symptom:** Git refused to create a commit.
- **Root cause:** A Git username and email had not been configured in Ubuntu.
- **Fix:** Configured them with `git config --global`.

## Part 2 – Fix the Gift Message Plus Module

**Status:** Completed – All identified issues were resolved in the tested scenarios.

**Time spent:** 3 hours

For each reported issue, the following sections describe the symptom, investigation, root cause, unsuccessful attempts where applicable, fix, and testing result.

### Client report 1 – Some pages show an error

#### ReflectionException on the shopping cart page

- **Symptom:** Magento reported that `Mindzer\GiftMessagePlus\Model\GiftConfig` did not exist when opening the shopping cart page.
- **Investigation:** Reviewed the stack trace, `etc/di.xml`, and the `CartGiftSummary` ViewModel constructor.
- **Root cause:** Dependency injection referenced `GiftConfig`, but the actual class was `Mindzer\GiftMessagePlus\Model\Config`.
- **Fix:** Corrected the class reference in `etc/di.xml` and cleared the Magento cache.
- **Testing result:** The shopping cart page loaded successfully without the ReflectionException, and the gift summary functionality became accessible.
- **Status:** Resolved.

### Client report 2 – Gift message form does not appear on the product page

#### Missing gift message and wrapping form

- **Symptom:** The gift message and wrapping form was not visible on the product page.
- **Investigation and evidence:** Reviewed `view/frontend/layout/catalog_product_view.xml` and the gift form template. Found that the layout referenced `product.info.gift.options`, which was not available in the active Hyvä product page layout.
- **Root cause:** The gift form block was assigned to a non-existent layout element, preventing Magento from rendering the form.
- **Fix:** Changed the layout reference from `product.info.gift.options` to `product.info.main` and cleared the Magento cache.
- **Testing result:** The gift message form and gift wrapping option appeared successfully on the Hyvä product page. Customers could enter a gift message and select gift wrapping.
- **Status:** Resolved.

### Additional GiftMessagePlus problems found

#### Gift message and wrapping fee not applied to the cart

- **Symptom:** After entering a gift message and selecting wrapping on a product page, the cart did not show the message or include the fee in the grand total.
- **Investigation:** Reviewed the gift form, `ItemProcessorPlugin.php`, `GiftWrapFee.php`, and Magento's Quote Item Processor.
- **Root cause:** The plugin method was named `afterPrepareItem()`, while the Magento method was `prepare()`. Magento therefore did not execute the plugin that saved the gift data to the quote item.
- **Fix:** Renamed the plugin method to `afterPrepare()` and cleared the cache.
- **Testing result:** Gift messages and wrapping selections were successfully transferred to the cart. With a subtotal of $198.00 and a wrapping fee of $10.00 per unit, the grand total increased to $208.00 for one wrapped unit and $218.00 for two wrapped units.
- **Status:** Resolved.

#### Wrapping fee missing as a separate cart-summary line

- **Symptom:** The fee was included in the grand total but was not displayed separately. The example cart showed a subtotal of $198.00 and a grand total of $218.00, without displaying the $20.00 wrapping fee.
- **Investigation:** Reviewed `GiftWrapFee.php`, the Hyvä cart totals template, and `window.checkoutConfig.totalsData.total_segments`. The `mindzer_giftwrap` segment was missing.
- **Unsuccessful attempts and why:** A custom PHTML template and layout XML change did not initially solve the issue because the backend response lacked the required total segment.
- **Root cause:** The `fetch()` method returned an empty array when the wrapping amount was unavailable in the total data.
- **Fix:** Updated `fetch()` to calculate the wrapping amount from existing quote item data and the configured fee. Added a custom PHTML template and Hyvä layout configuration to display the total segment. No database schema changes were required.
- **Testing result:** The fee appeared as a separate cart-summary line, and the grand total remained accurate.
- **Status:** Resolved.

#### Store-specific configuration not applied

- **Symptom:** Store-specific configuration settings were not handled correctly.
- **Investigation:** Reviewed `Config.php` and found that `isEnabled()` and `getWrapFee()` accepted the `$storeId` parameter but did not use it.
- **Root cause:** Both methods read configuration values without specifying the store scope.
- **Fix:** Used `ScopeInterface::SCOPE_STORE` and passed `$storeId` to both configuration lookups.
- **Testing result:** Store-specific configuration settings were successfully applied during testing.
- **Status:** Resolved.

#### Gift messages not saved in the order

- **Symptom:** The Gift Messages section did not display the expected gift information in Admin order details after placing an order.
- **Investigation:** Reviewed `events.xml`, `CopyGiftDataToOrder.php`, and Magento's `QuoteManagement` class.
- **Root cause:** The observer was registered for the incorrect event, `sales_quote_submit_before`. As a result, gift data was not transferred from quote items to order items.
- **Fix:** Changed the event name to `sales_model_service_quote_submit_before` and cleared the cache.
- **Testing result:** After placing a new order, the Gift Messages section successfully displayed the product name, gift message, and wrapping selection in Admin order details.
- **Status:** Resolved.

#### Wrapping fee missing from checkout, order, and invoice totals

- **Symptom:** The wrapping fee was included in the order grand total but was missing as a separate line in the Checkout Order Summary and Admin Order Totals. It was also missing from the invoice grand total.
- **Investigation:** Reviewed `sales.xml`, `CopyGiftDataToOrder.php`, invoice total collectors, total-display layouts, and the `sales_order_item` database table. Found that the wrapping selection was saved, but the original wrapping fee was not preserved.
- **Root causes:**
  - The module registered a quote total collector but did not register an invoice total collector.
  - The original wrapping fee was not preserved during quote-to-order conversion.
  - The Checkout, Admin Order, and Invoice pages lacked components for displaying the wrapping fee.
- **Fix:**
  - Updated `CopyGiftDataToOrder.php` to preserve the original wrapping fee in the order item's `product_options`.
  - Created an invoice total collector and registered it in `etc/sales.xml`.
  - Created custom Admin Blocks and layout XML files for displaying the fee in Order Totals and Invoice Totals.
  - Created a Knockout.js component, HTML template, and checkout layout XML to display the fee in the Luma Fallback Checkout Order Summary.
  - Implemented all changes without modifying the database schema.
- **Unsuccessful attempts and problems encountered:**
  - The initial invoice collector configuration caused an XML parsing error because an XML declaration appeared after a commented section. Corrected the XML structure.
  - Magento initially failed to create invoices because it could not locate the registered `Invoice\GiftWrapFee` class. Corrected the class-loading issue.
  - Testing an existing order did not include the wrapping fee in the invoice because the original fee was not stored in that order's `product_options`. Updated the observer and tested with a newly created order.
- **Testing result:**
  - The wrapping fee was successfully displayed as a separate line in the Checkout Order Summary, Admin Order Totals, and Admin Invoice Totals.
  - The invoice correctly calculated a subtotal of $45.00, shipping of $5.00, and a wrapping fee of $20.00, resulting in a grand total of $70.00.
  - The fee was not charged twice in the tested scenarios.
- **Status:** Resolved for the tested scenarios.

#### Checkout module was not installed

- **Symptom:** Clicking the checkout button displayed the message “No Checkout module installed.”
- **Investigation:** Reviewed the error message and Hyvä documentation.
- **Root cause:** The Hyvä theme did not include a checkout implementation by default, and no compatible checkout module was installed.
- **Fix:** Installed Luma Fallback Checkout using Composer, then ran `bin/magento setup:upgrade` and `bin/magento cache:flush`.
- **Testing result:** The checkout page loaded successfully. Orders could be placed, gift information was transferred to the order, and the wrapping fee was correctly included and displayed in the Checkout Order Summary.
- **Status:** Resolved.


## Part 3 – Fix the Slow Category Pages

**Status:** Performance optimization completed.  
**Time spent:**  7 hours

### Initial Performance Investigation

- **Symptom:** Category pages took several seconds to load.
- **Investigation:** Used Chrome Developer Tools (Network and Timing tabs) on the Men → Tops category page: `https://magento.test/men/tops-men.html`.

| Metric | Initial result |
|---|---:|
| Time to First Byte (TTFB) | 15.27 s |
| Content Download | 4.00 s |
| Document Request Time | 19.28 s |
| DOMContentLoaded | 19.31 s |
| Network Finish | 19.39 s |

Most of the delay occurred while waiting for the server response, indicating a backend performance issue rather than slow frontend asset loading.

- **Cache check:** Ran `bin/magento cache:status`. All cache types, including Full Page Cache, were enabled.

### Module Isolation Testing

To test whether `Mindzer_EcoRating` contributed to the delay, I temporarily disabled it and flushed the cache:

```bash
bin/magento module:disable Mindzer_EcoRating
bin/magento cache:flush
```

| Metric | Module enabled | Module disabled |
|---|---:|---:|
| TTFB | 15.27 s | 428.56 ms |
| Content Download | 4.00 s | 3.98 s |
| Document Request Time | 19.28 s | 4.41 s |

Disabling the module reduced document request time by approximately 77.1%, identifying EcoRating as a major contributor. Disabling it was not acceptable as a permanent fix because its functionality was required, so I re-enabled it and investigated its implementation.

### Problem 1 – Full Page Cache Disabled by the EcoRating Block

- **Symptom:** Category pages were slow even though Full Page Cache was enabled.
- **Investigation:** Reviewed the category page layout XML and found `cacheable="false"` on the EcoRating block.
- **Root cause:** The non-cacheable block prevented Magento from caching the entire category page, forcing Magento to regenerate the page and repeat EcoRating calculations.
- **Fix:** Removed `cacheable="false"` from `view/frontend/layout/catalog_category_view.xml`.
- **Testing result:** A cached request took 4.12 seconds. Verified Full Page Cache using the `X-Magento-Cache-Debug` response header: `MISS` means Magento generated the page, and `HIT` means Magento returned the cached page. The uncached page still required backend optimization.
- **Status:** Resolved for page cacheability.

### Problem 2 – Inefficient Product Loading

- **Symptom:** Category pages remained slow when the page was not available in Full Page Cache.
- **Investigation:** Reviewed `CategoryEcoPanel.php` and found that it retrieved all product IDs, then loaded each product individually using `ProductRepository::getById()`. The `true` `forceReload` argument forced Magento to reload each product rather than reuse an already loaded instance.

```php
foreach ($collection->getAllIds() as $productId) {
    $product = $this->productRepository->getById(
        (int) $productId,
        false,
        $storeId,
        true
    );
}
```

- **Root cause:** The module used an inefficient product-loading pattern, causing repeated database operations and loading more product attributes than necessary.
- **Fix:** Updated `Block/CategoryEcoPanel.php` to remove individual product repository calls, load products directly from the product collection, select only attributes required for eco-rating calculations, and preserve store scope, category and visibility filters, and product ordering.
- **Testing result:** The document request time was 19.99 seconds on a Full Page Cache MISS. This change removed unnecessary individual product loads but did not show a measurable improvement by itself, indicating other expensive operations remained.
- **Status:** Optimization implemented; no measurable improvement demonstrated by this change alone.

### Problem 3 – Expensive and Repeated Emission Calculations

- **Symptom:** Category pages continued to take several seconds to load when Full Page Cache was unavailable.
- **Investigation:** Reviewed `Model/EmissionCalculator.php` and found that each calculation performed 250,000 simulation iterations and sorted the generated results.

```php
const ITERATIONS = 250000;
```

Temporary profiling with `microtime(true)` recorded:

| Metric | Result |
|---|---:|
| Simulation executions | 48 |
| Iterations per simulation | 250,000 |
| Total iterations | 12,000,000 |
| Total simulation time | 8.44977 s |
| Average time per simulation | 176 ms |

Recorded terminal output:

```text
Calls: 48
Total time: 8.44977 seconds
```

- **Root cause:** The module repeatedly performed expensive deterministic calculations even when the calculation inputs had not changed.
- **Fix:** Updated `Model/EmissionCalculator.php` to cache calculation results using Magento `CacheInterface`. The cache key includes the product seed, CO2 value, simulation constants, and cache version identifier. The cache lifetime is 24 hours. This avoids repeating calculations for cached inputs without reducing iterations or affecting accuracy.
- **Testing result:** After populating the calculation cache and clearing only Full Page Cache, the profiling log recorded no additional simulation executions during the tested reload.

| Metric | Before | After |
|---|---:|---:|
| Simulation executions | 48 | 0 |
| Simulation iterations | 12,000,000 | 0 |
| Recorded simulation time | 8.44977 s | 0 s |

Recorded terminal output:

```text
Calls: 0
Total time: 0 seconds
```

Document request time decreased from 19.99 seconds to 10.00 seconds. The first calculation is still required when no cached result is available.

![Timing after emission result caching](docs/evidence/part3/06-emission-cache-timing.webp)

*Figure 6 – Document request time of 10.00 s and TTFB of 6.00 s after introducing emission result caching.*

- **Status:** Resolved for repeated calculations.

### Problem 4 – Repeated Loading of Configurable Product Variants

- **Symptom:** Although caching emission calculations improved performance, the page still took approximately 10 seconds to load.
- **Investigation:** Reviewed `Model/EcoRatingCalculator.php` and found that the module retrieved configurable product variants using `getUsedProducts()` and then reloaded each variant individually using the product repository. It also repeatedly retrieved parent product materials when variant materials were unavailable.
- **Root cause:** The module performed unnecessary individual product loads and repeated data retrieval during eco-rating calculations.
- **Fix:** Updated `Model/EcoRatingCalculator.php` to load configurable variants using a product collection; select only `material` and `weight`; remove forced product reloading; reuse an already loaded simple product when applicable; retrieve parent product materials once per calculation; and retain the product repository as a fallback when a variant is unavailable in the collection. Existing rating thresholds and emission calculation logic were retained.
- **Testing result:** An initial test showed a document request time of approximately 4.61 seconds. Final Full Page Cache MISS and HIT tests confirmed the performance improvement.

![Network results after configurable variant optimization](docs/evidence/part3/07-variant-loading.webp)

*Figure 7 – Initial document request measurement of 4.61 s after variant-loading optimization.*

- **Status:** Optimization completed.

### Final Performance Results

The same category page was tested after applying the optimizations. Full Page Cache was cleared to measure page generation performance, while previously calculated emission results were retained. The page was then reloaded to measure Full Page Cache HIT performance.

| Metric | Before optimization | After – MISS | After – HIT |
|---|---:|---:|---:|
| TTFB | 15.27 s | 591.77 ms | 93.11 ms |
| Content Download | 4.00 s | 3.98 s | 3.97 s |
| Document Request Time | 19.28 s | 4.58 s | 4.07 s |

**Evidence – Full Page Cache MISS**

![Final timing for Full Page Cache MISS](docs/evidence/part3/08-final-miss-timing.webp)

*Figure 8 – Final MISS measurement: document request time of 4.58 s and TTFB of 591.77 ms.*

**Evidence – Full Page Cache HIT**

![Final timing for Full Page Cache HIT](docs/evidence/part3/09-final-hit-timing.webp)

*Figure 9 – Final HIT measurement: document request time of 4.07 s and TTFB of 93.11 ms.*

#### Performance Improvement

| Metric | Cache MISS | Cache HIT |
|---|---:|---:|
| TTFB reduction | 96.1% | 99.4% |
| Document Request Time reduction | 76.2% | 78.9% |

Server response time decreased from 15.27 seconds to approximately 592 milliseconds when Full Page Cache was unavailable and approximately 93 milliseconds when the page was cached. These results show improvements in both cached delivery and backend page generation when cached emission results were available.

