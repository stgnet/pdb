# Google Sheets Integration for PDB

This document describes how to use Google Sheets as a data source with the PDB abstraction library.

## Overview

PDB now supports Google Sheets API as a third data source (in addition to MySQL and SQLite). This allows you to:

- Read data from Google Sheets
- Write data to Google Sheets
- Use the same CRUD interface as MySQL/SQLite
- Import/export data between Google Sheets and databases

## Requirements

- PHP >= 5.3.0
- Google API Client Library (installed via Composer)
- Google Cloud Project with Sheets API enabled
- Service Account credentials JSON file

## Setup

### 1. Install Dependencies

```bash
composer install
```

This will install the Google API Client library and all dependencies.

### 2. Create Google Cloud Credentials

1. Go to [Google Cloud Console](https://console.cloud.google.com/)
2. Create a new project or select an existing one
3. Enable the Google Sheets API:
   - Go to "APIs & Services" > "Library"
   - Search for "Google Sheets API"
   - Click "Enable"
4. Create Service Account credentials:
   - Go to "APIs & Services" > "Credentials"
   - Click "Create Credentials" > "Service Account"
   - Fill in the service account details
   - Click "Create and Continue"
   - Skip granting roles (optional)
   - Click "Done"
5. Create and download the JSON key:
   - Click on the service account you just created
   - Go to "Keys" tab
   - Click "Add Key" > "Create new key"
   - Select "JSON" format
   - Click "Create"
   - Save the downloaded file (e.g., `credentials.json`)

### 3. Share Your Google Sheet

Share your Google Sheet with the service account email address (found in the credentials JSON file under `client_email`). Grant "Editor" permissions if you need write access, or "Viewer" for read-only.

## Usage

### Connecting to Google Sheets

```php
require_once('vendor/autoload.php');
use stgnet\pdb;

$sheets_config = array(
    'pdo' => 'googlesheets',
    'spreadsheet_id' => 'YOUR_SPREADSHEET_ID',  // From the Google Sheets URL
    'auth_json' => 'path/to/credentials.json',   // Path to your credentials file
    'sheet_range' => 'Sheet1'                    // Optional: sheet/tab name (default: Sheet1)
);

$pdb = pdb::connect($sheets_config);
```

### Finding Your Spreadsheet ID

The spreadsheet ID is in the Google Sheets URL:
```
https://docs.google.com/spreadsheets/d/1BxiMVs0XRA5nFMdKvBdBZjgmUUqptlbs74OgvE2upms/edit
                                       ^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^^
                                       This is your spreadsheet ID
```

### Creating a Table Instance

```php
// Define schema
$schema = array(
    pdb::Field_String('name', 128)->NotNull(),
    pdb::Field_String('email', 128),
    pdb::Field_String('phone', 32)
);

// Connect to a specific sheet/table
$users = pdb::connect($pdb, 'Users', $schema);
```

### CRUD Operations

#### Insert Records

```php
$users->insert(array(
    'name' => 'John Doe',
    'email' => 'john@example.com',
    'phone' => '555-1234'
));
```

#### Query Records

```php
// Get all records
$all_users = $users->records();

// Get records with WHERE clause
$johns = $users->records(array('name' => 'John Doe'));

// Get single record
$user = $users->record(array('email' => 'john@example.com'));
```

#### Update Records

```php
$users->update(
    array('email' => 'john@example.com'),  // WHERE clause
    array('phone' => '555-9999')            // New values
);
```

#### Delete Records

```php
$users->delete(array('email' => 'john@example.com'));
```

## Import Tool

The `import.php` script allows you to import data from Google Sheets into a SQLite database.

### Usage

```bash
php import.php <spreadsheet_id> <auth_json_file> <sqlite_file> [sheet_name]
```

### Example

```bash
php import.php 1BxiMVs0XRA5nFMdKvBdBZjgmUUqptlbs74OgvE2upms credentials.json output.sqlite MyData
```

This will:
1. Connect to the Google Sheet with the specified ID
2. Read all data from the "MyData" sheet
3. Create a SQLite database file `output.sqlite`
4. Import all records into a table named "MyData"

## Complete Example

```php
<?php
require_once('vendor/autoload.php');
use stgnet\pdb;

// Connect to Google Sheets
$sheets_config = array(
    'pdo' => 'googlesheets',
    'spreadsheet_id' => '1BxiMVs0XRA5nFMdKvBdBZjgmUUqptlbs74OgvE2upms',
    'auth_json' => 'credentials.json',
    'sheet_range' => 'Customers'
);

$sheets_pdb = pdb::connect($sheets_config);

// Define schema
$customers_schema = array(
    pdb::Field_String('customer_id', 32)->PrimaryKey(),
    pdb::Field_String('name', 128)->NotNull(),
    pdb::Field_String('email', 128),
    pdb::Field_String('city', 64)
);

// Connect to table
$customers = pdb::connect($sheets_pdb, 'Customers', $customers_schema);

// Insert a new customer
$customers->insert(array(
    'customer_id' => 'C001',
    'name' => 'Acme Corp',
    'email' => 'contact@acme.com',
    'city' => 'New York'
));

// Query customers
$all_customers = $customers->records();
foreach ($all_customers as $customer) {
    echo $customer['name'] . ' - ' . $customer['email'] . "\n";
}

// Update a customer
$customers->update(
    array('customer_id' => 'C001'),
    array('city' => 'San Francisco')
);

// Delete a customer
$customers->delete(array('customer_id' => 'C001'));
?>
```

## Differences from MySQL/SQLite

### Schema

- Google Sheets doesn't have strict data types - all data is stored as text
- Schema is inferred from the first row (headers) of the sheet
- Field types in the schema are used for validation but not enforced by Google Sheets

### Performance

- Google Sheets API has rate limits and quotas
- Operations are slower than local databases
- Best suited for small to medium datasets (< 10,000 rows)

### Transactions

- Google Sheets doesn't support transactions
- Each operation is immediately committed

### Indexes

- Google Sheets doesn't support indexes
- Queries scan all rows (slower for large datasets)

## Limitations

- **No JOIN support**: Google Sheets is a single-table data source
- **No complex queries**: Only simple WHERE clauses are supported
- **Rate limits**: Google Sheets API has quota limits (see Google's documentation)
- **Performance**: Slower than traditional databases for large datasets
- **Data types**: All data is stored as text strings

## Error Handling

```php
try {
    $sheets_pdb = pdb::connect($sheets_config);
    $customers = pdb::connect($sheets_pdb, 'Customers', $schema);
    $customers->insert($record);
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
```

## Troubleshooting

### Authentication Errors

- Ensure your credentials JSON file is valid
- Verify the service account email has access to the spreadsheet
- Check that the Google Sheets API is enabled in your Google Cloud project

### Permission Errors

- Make sure the spreadsheet is shared with the service account email
- Grant appropriate permissions (Editor for write access, Viewer for read-only)

### Rate Limit Errors

- Google Sheets API has quotas (100 requests per 100 seconds per user)
- Implement retry logic or batch operations for large datasets
- Consider caching data locally if you need frequent access

## Best Practices

1. **Use for appropriate data sizes**: Google Sheets works best for small to medium datasets
2. **Batch operations**: When possible, batch multiple operations together
3. **Cache credentials**: Reuse the same pdb connection instance
4. **Handle errors**: Always wrap API calls in try-catch blocks
5. **Monitor quotas**: Be aware of Google API quota limits

## Support

For issues or questions:
- Check the Google Sheets API documentation: https://developers.google.com/sheets/api
- Review Google Cloud quotas: https://console.cloud.google.com/iam-admin/quotas
