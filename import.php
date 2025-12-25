<?php
/**
 * Import Google Sheets data into SQLite database
 *
 * This example script demonstrates how to:
 * 1. Connect to a Google Sheet as a data source
 * 2. Connect to a SQLite database as a destination
 * 3. Import all data from Google Sheet to SQLite using two pdb instances
 *
 * Usage:
 *   php import.php <spreadsheet_id> <auth_json_file> <sqlite_file> [sheet_name]
 *
 * Example:
 *   php import.php 1BxiMVs0XRA5nFMdKvBdBZjgmUUqptlbs74OgvE2upms credentials.json output.sqlite Sheet1
 */

require_once('vendor/autoload.php');

use stgnet\pdb;

// Parse command line arguments
if ($argc < 4) {
	echo "Usage: php import.php <spreadsheet_id> <auth_json_file> <sqlite_file> [sheet_name]\n";
	echo "\n";
	echo "Arguments:\n";
	echo "  spreadsheet_id  - Google Sheets spreadsheet ID (from URL)\n";
	echo "  auth_json_file  - Path to Google API credentials JSON file\n";
	echo "  sqlite_file     - Path to SQLite database file (will be created if doesn't exist)\n";
	echo "  sheet_name      - Optional: Name of sheet/tab to import (default: Sheet1)\n";
	echo "\n";
	echo "Example:\n";
	echo "  php import.php 1BxiMVs0XRA5nFMdKvBdBZjgmUUqptlbs74OgvE2upms credentials.json output.sqlite MyData\n";
	exit(1);
}

$spreadsheet_id = $argv[1];
$auth_json = $argv[2];
$sqlite_file = $argv[3];
$sheet_name = isset($argv[4]) ? $argv[4] : 'Sheet1';

// Validate auth file exists
if (!file_exists($auth_json)) {
	echo "Error: Authentication file '$auth_json' not found.\n";
	echo "\n";
	echo "To create a credentials file:\n";
	echo "1. Go to https://console.cloud.google.com/\n";
	echo "2. Create a new project or select an existing one\n";
	echo "3. Enable the Google Sheets API\n";
	echo "4. Create credentials (Service Account)\n";
	echo "5. Download the JSON key file\n";
	exit(1);
}

echo "Connecting to Google Sheets...\n";

// Connect to Google Sheets
$sheets_config = array(
	'pdo' => 'googlesheets',
	'spreadsheet_id' => $spreadsheet_id,
	'auth_json' => $auth_json,
	'sheet_range' => $sheet_name
);

try {
	$sheets_pdb = pdb::connect($sheets_config);
} catch (Exception $e) {
	echo "Error connecting to Google Sheets: " . $e->getMessage() . "\n";
	exit(1);
}

echo "Connected to Google Sheets successfully.\n";

// Get schema from Google Sheets (read headers)
$sheets_table = pdb::connect($sheets_pdb, $sheet_name);
echo "Reading schema from Google Sheet '$sheet_name'...\n";

// Read all records from Google Sheets
$records = $sheets_table->records();
$count = count($records);
echo "Found $count records in Google Sheet.\n";

if ($count == 0) {
	echo "No data to import. Exiting.\n";
	exit(0);
}

echo "\nConnecting to SQLite database...\n";

// Connect to SQLite
$sqlite_config = array(
	'pdo' => 'sqlite:' . $sqlite_file
);

$sqlite_pdb = pdb::connect($sqlite_config);
echo "Connected to SQLite database '$sqlite_file'.\n";

// Create table in SQLite with same schema as Google Sheets
// The schema will be automatically determined from the first record
$first_record = $records[0];
$schema = array();
foreach (array_keys($first_record) as $field_name) {
	// Create varchar fields for all columns (Google Sheets stores everything as text)
	$schema[] = pdb::Field_String($field_name, 256);
}

echo "Creating table '$sheet_name' in SQLite...\n";
$sqlite_table = pdb::connect($sqlite_pdb, $sheet_name, $schema);
echo "Table created successfully.\n";

echo "\nImporting $count records...\n";

// Import all records
$imported = 0;
$errors = 0;

foreach ($records as $record) {
	try {
		$sqlite_table->insert($record);
		$imported++;

		// Show progress every 100 records
		if ($imported % 100 == 0) {
			echo "  Imported $imported / $count records...\n";
		}
	} catch (Exception $e) {
		$errors++;
		echo "  Error importing record: " . $e->getMessage() . "\n";
	}
}

echo "\nImport complete!\n";
echo "  Successfully imported: $imported records\n";
if ($errors > 0) {
	echo "  Errors: $errors records\n";
}

echo "\nYou can now query the data using:\n";
echo "  sqlite3 $sqlite_file \"SELECT * FROM $sheet_name LIMIT 10;\"\n";
