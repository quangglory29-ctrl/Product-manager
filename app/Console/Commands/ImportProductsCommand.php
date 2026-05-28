<?php

namespace App\Console\Commands;

use App\Imports\ProductsImport;
use Illuminate\Console\Command;
use Maatwebsite\Excel\Facades\Excel;

class ImportProductsCommand extends Command
{
    protected $signature = 'products:import {file : Path to CSV/XLSX file}';

    protected $description = 'Import or update products from CSV/Excel file';

    public function handle(): int
    {
        $file = $this->argument('file');

        if (! file_exists($file)) {
            $this->error("File not found: {$file}");

            return self::FAILURE;
        }

        Excel::import(new ProductsImport(), $file);

        $this->info('Products imported successfully.');

        return self::SUCCESS;
    }
}