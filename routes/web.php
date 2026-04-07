<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});


Route::get('/generate-csv/{count}', function ($count) {

    $filePath = storage_path("app/products_{$count}.csv");

    $file = fopen($filePath, 'w');

    fputcsv($file, [
        'name', 'sku', 'price', 'stock_quantity', 'description', 'status'
    ]);

    for ($i = 1; $i <= $count; $i++) {

        fputcsv($file, [
            "Product $i",
            "SKU" . str_pad($i, 6, '0', STR_PAD_LEFT),
            rand(100, 10000) / 10,
            rand(0, 500),
            "Description for product $i",
            ($i % 2 === 0) ? 'active' : 'inactive'
        ]);

        if ($i % 1000 === 0) {
            fflush($file);
        }
    }

    fclose($file);

    return response()->download($filePath);
});