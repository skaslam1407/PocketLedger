# PocketLedger (Khatabook-like) – Core PHP + MySQL

Minimal expense & credit manager with analytics, import/export, and PDF/Excel support.

## Features
- Register/login with email or mobile.
- Add credit/debit transactions with categories, counterparties, payment mode, notes.
- Daily/weekly/monthly/yearly charts (Chart.js) and totals.
- Filters + search, CSV/Excel import, PDF/Excel export.
- Auto savings = credit - debit.

## Stack
- PHP (core), MySQL (PDO), jQuery, Bootstrap 5, Chart.js
- Exports: phpoffice/phpspreadsheet (Excel) and tecnickcom/tcpdf (PDF)

## Setup (Local)
1) Copy config: `cp config.example.php config.php` and edit DB creds.  
2) Create DB schema: `mysql -u root -p < migrate.sql`  
3) Install libraries (needs Composer + internet):  
   ```bash
   composer install
   ```  
4) Serve:  
   ```bash
   php -S localhost:8000
   ```  
   Visit http://localhost:8000/login.php

## Import format
CSV/Excel header row expected:  
`tx_date,type,amount,category,note,payment_mode,counterparty`

Sample CSV: `assets/import-sample.csv` (downloadable from the UI import card).

## Export
- Excel: uses PhpSpreadsheet when installed, falls back to CSV.  
- PDF: requires TCPDF; otherwise API returns message to install.

## Directories
- `api/` endpoints (auth, transactions, import, export)  
- `assets/` static JS/CSS  
- `src/` shared PHP (db, auth, helpers, transactions)  
- `storage/imports|exports/` uploaded/imported files  

## Quick testing
1) Register a user at `/login.php`.  
2) Add a few transactions on `/index.php`.  
3) Try filters, chart period switcher, import a small CSV, export to Excel/PDF.
