pdb
===

PHP Database Abstraction

A simple, unified interface for working with multiple data sources including MySQL, SQLite, and Google Sheets.

## Supported Data Sources

- **MySQL** - Full relational database support via PDO
- **SQLite** - Lightweight file-based database via PDO
- **Google Sheets** - Cloud spreadsheets via Google Sheets API

## Google Sheets Support

PDB now supports Google Sheets as a data source! See [GOOGLESHEETS.md](GOOGLESHEETS.md) for detailed documentation.

Quick example:
```php
$config = array(
    'pdo' => 'googlesheets',
    'spreadsheet_id' => 'YOUR_SPREADSHEET_ID',
    'auth_json' => 'credentials.json'
);
$pdb = pdb::connect($config);
```

### Import Tool

Import data from Google Sheets to SQLite:
```bash
php import.php <spreadsheet_id> <auth_json> <sqlite_file> [sheet_name]
```
