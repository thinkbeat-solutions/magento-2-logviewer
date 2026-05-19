# Thinkbeat Logviewer for Magento 2

Log Viewer extension for Magento 2. It allows administrators to easily view, tail, download, and delete system log files directly from the Magento 2 backend.

## Features

- View log files in the Magento 2 Admin interface.
- Follow ("tail") log files for real-time updates.
- Download log files locally.
- Safely delete log files from the server.
- Configuration options under **Store > Configuration > Thinkbeat > Log Viewer** to toggle viewing, downloading, deleting, and change sorting behavior.

## Installation

### Method 1: Manual Installation (app/code)
1. Extract the extension and place the contents in `app/code/Thinkbeat/Logviewer`.
2. Run the following Magento commands:
   ```bash
   php bin/magento module:enable Thinkbeat_Logviewer
   php bin/magento setup:upgrade
   php bin/magento setup:di:compile
   php bin/magento cache:clean
   ```

### Method 2: Composer Installation
If provided as a composer package:
```bash
composer require thinkbeat/module-logviewer
php bin/magento setup:upgrade
php bin/magento setup:di:compile
php bin/magento cache:clean
```

## Requirements

- Magento ~2.4
- PHP ~8.1, ~8.2, ~8.3, ~8.4

## License

Available under OSL-3.0 and AFL-3.0 licenses.
