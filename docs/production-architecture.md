# Production architecture

The existing root-level storefront and owner portal are a browser-local prototype. Keep them available until the production application has been tested and deployed separately.

## Application

- Build a separate Laravel application using a supported Laravel release and the PHP version verified on the host. Use Composer with a committed lock file.
- Use Laravel's authentication facilities and a maintained admin panel package where compatible. Disable public owner registration. Do not carry demo credentials into production.
- Store published products, categories, product images and inventory variants in MySQL. Model each sellable colour/size combination with its own stock quantity; product totals are derived from variants where applicable.
- Serve customer-facing product pages from the same database, with stable URLs and server-rendered metadata. A product image has an explicit ordering and cover selection.
- Use Laravel's validated file uploads and filesystem abstraction. Store uploads separately from deployment artifacts, and back up both uploads and the database.
- Use environment-specific configuration outside version control. Expose only Laravel's `public` directory as the web root, and require HTTPS before owner sign-in.
- Develop and test in an isolated environment before production migration. Preserve existing hosted data and verify rollback and backups before changing the document root.

## Release gate

Verify authentication and authorization, image replacement and failed-upload recovery, inventory totals and simultaneous stock updates, storefront visibility across devices, accessible mobile layouts, backups, HTTPS, and a complete deployment/rollback rehearsal before directing the domain to the application. Demo stock and prices must not be presented as verified business inventory.

## Spreadsheet import and export

- Support CSV, XLSX and legacy XLS imports using a maintained parser verified compatible with the selected Laravel and PHP versions. Filament's built-in importer handles CSV; Excel support needs a compatible extension or separate parser.
- Provide a downloadable template with one row per product variant: product identifier, name, category path, description, price in MWK, SKU, colour, size, quantity and publication status. A simple product has one row without colour or size.
- Match existing records using an explicit stable product identifier and SKU, never the product name alone. Preview new and updated records and validation errors before applying changes. Require an explicit import mode for updates; do not delete products absent from a file.
- Validate duplicate variants, category paths, missing identifiers, prices and non-negative integer quantities. Preserve sizes such as 08 as text. Avoid evaluating spreadsheet formulas and neutralize formula injection in downloaded CSV reports.
- Import stock updates transactionally with clear row-level error reporting and an audit record. Large files should be processed in bounded batches with a properly configured worker. Images are managed through uploads or explicitly supported image URLs, not local computer paths in a spreadsheet.
- Export product summaries and variant-level stock to XLSX and CSV, and provide a printable PDF report. Apply the same permissions and publication rules as the owner portal.
