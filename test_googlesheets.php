<?php
/**
 * Google Sheets Example for PDB
 *
 * This example demonstrates basic CRUD operations with Google Sheets.
 *
 * Before running:
 * 1. Create a Google Cloud project and enable Sheets API
 * 2. Create service account credentials and download JSON key
 * 3. Save the JSON key as 'credentials.json' in this directory
 * 4. Create a Google Sheet and share it with the service account email
 * 5. Update the $spreadsheet_id below with your sheet's ID
 */

require_once('vendor/autoload.php');

use stgnet\pdb;

// Configuration - UPDATE THESE VALUES
$spreadsheet_id = 'YOUR_SPREADSHEET_ID_HERE';  // Get this from your Google Sheets URL
$auth_json = 'credentials.json';                 // Path to your credentials file

// Check if configuration is set
if ($spreadsheet_id === 'YOUR_SPREADSHEET_ID_HERE') {
	echo "Please update the configuration in this file:\n";
	echo "1. Set \$spreadsheet_id to your Google Sheets spreadsheet ID\n";
	echo "2. Ensure credentials.json exists with your service account key\n";
	echo "\nSee GOOGLESHEETS.md for detailed setup instructions.\n";
	exit(1);
}

if (!file_exists($auth_json)) {
	echo "Error: Credentials file '$auth_json' not found.\n";
	echo "Please create a service account and download the JSON key.\n";
	echo "See GOOGLESHEETS.md for instructions.\n";
	exit(1);
}

echo "=== PDB Google Sheets Example ===\n\n";

// Connect to Google Sheets
echo "1. Connecting to Google Sheets...\n";
$sheets_config = array(
	'pdo' => 'googlesheets',
	'spreadsheet_id' => $spreadsheet_id,
	'auth_json' => $auth_json,
	'sheet_range' => 'TestData'  // Name of the sheet/tab
);

try {
	$pdb = pdb::connect($sheets_config);
	echo "   ✓ Connected successfully\n\n";
} catch (Exception $e) {
	echo "   ✗ Connection failed: " . $e->getMessage() . "\n";
	exit(1);
}

// Define schema
echo "2. Defining schema...\n";
$users_schema = array(
	pdb::Field_String('id', 32)->NotNull(),
	pdb::Field_String('name', 128)->NotNull(),
	pdb::Field_String('email', 128),
	pdb::Field_String('city', 64)
);
echo "   ✓ Schema defined\n\n";

// Create/connect to table
echo "3. Creating table 'TestData'...\n";
try {
	$users = pdb::connect($pdb, 'TestData', $users_schema);
	echo "   ✓ Table created/connected\n\n";
} catch (Exception $e) {
	echo "   ✗ Table creation failed: " . $e->getMessage() . "\n";
	exit(1);
}

// Insert some test records
echo "4. Inserting test records...\n";
$test_users = array(
	array('id' => '1', 'name' => 'Alice Smith', 'email' => 'alice@example.com', 'city' => 'New York'),
	array('id' => '2', 'name' => 'Bob Johnson', 'email' => 'bob@example.com', 'city' => 'Los Angeles'),
	array('id' => '3', 'name' => 'Carol White', 'email' => 'carol@example.com', 'city' => 'Chicago')
);

foreach ($test_users as $user) {
	try {
		$users->insert($user);
		echo "   ✓ Inserted: {$user['name']}\n";
	} catch (Exception $e) {
		echo "   ✗ Insert failed: " . $e->getMessage() . "\n";
	}
}
echo "\n";

// Query all records
echo "5. Querying all records...\n";
try {
	$all_users = $users->records();
	echo "   ✓ Found " . count($all_users) . " records:\n";
	foreach ($all_users as $user) {
		echo "     - {$user['name']} ({$user['email']}) - {$user['city']}\n";
	}
} catch (Exception $e) {
	echo "   ✗ Query failed: " . $e->getMessage() . "\n";
}
echo "\n";

// Query with WHERE clause
echo "6. Querying specific record (name = 'Bob Johnson')...\n";
try {
	$bob = $users->record(array('name' => 'Bob Johnson'));
	if ($bob) {
		echo "   ✓ Found: {$bob['name']} - {$bob['email']}\n";
	} else {
		echo "   ℹ No record found\n";
	}
} catch (Exception $e) {
	echo "   ✗ Query failed: " . $e->getMessage() . "\n";
}
echo "\n";

// Update a record
echo "7. Updating record (Bob's city to San Francisco)...\n";
try {
	$users->update(
		array('name' => 'Bob Johnson'),
		array('city' => 'San Francisco')
	);
	echo "   ✓ Updated successfully\n";

	// Verify update
	$bob = $users->record(array('name' => 'Bob Johnson'));
	echo "   ✓ Verified: Bob's city is now {$bob['city']}\n";
} catch (Exception $e) {
	echo "   ✗ Update failed: " . $e->getMessage() . "\n";
}
echo "\n";

// Delete a record
echo "8. Deleting record (Carol White)...\n";
try {
	$users->delete(array('name' => 'Carol White'));
	echo "   ✓ Deleted successfully\n";

	// Verify deletion
	$all_users = $users->records();
	echo "   ✓ Verified: " . count($all_users) . " records remaining\n";
} catch (Exception $e) {
	echo "   ✗ Delete failed: " . $e->getMessage() . "\n";
}
echo "\n";

echo "=== Example completed successfully! ===\n";
echo "\nCheck your Google Sheet to see the changes.\n";
echo "Spreadsheet URL: https://docs.google.com/spreadsheets/d/{$spreadsheet_id}/edit\n";
