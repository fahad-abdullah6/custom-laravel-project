<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductTransferController extends Controller
{
    private const FIELDS = ['sku', 'name', 'category', 'brand', 'description', 'price_paisa', 'sale_price_paisa', 'stock', 'publication', 'image_url', 'seo_title', 'seo_description'];

    public function export()
    {
        return response()->streamDownload(function () {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF");
            fputcsv($file, self::FIELDS, ',', '"', '');
            foreach (DB::table('products')->orderBy('id')->cursor() as $product) {
                $row = [];
                foreach (self::FIELDS as $field) {
                    $value = (string) ($product->$field ?? '');
                    if (preg_match('/^[=+@\-\t\r]/', $value)) {
                        $value = "'".$value;
                    }
                    $row[] = $value;
                }
                fputcsv($file, $row, ',', '"', '');
            }
            fclose($file);
        }, 'nibas-products.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function import(Request $request)
    {
        $request->validate(['file' => 'required|file|max:5120']);
        $file = fopen($request->file('file')->getRealPath(), 'r');
        try {
            $columns = fgetcsv($file, 0, ',', '"', '');
            if ($columns) {
                $columns[0] = ltrim($columns[0], "\xEF\xBB\xBF");
            }
            if ($columns !== self::FIELDS) {
                throw ValidationException::withMessages(['file' => 'Use the columns from Export CSV in the same order.']);
            }
            $rows = [];
            while (($values = fgetcsv($file, 0, ',', '"', '')) !== false) {
                if ($values === [null]) {
                    continue;
                }
                if (count($rows) >= 1000 || count($values) !== count($columns)) {
                    throw ValidationException::withMessages(['file' => 'Import up to 1,000 rows with every column present.']);
                }
                $row = array_combine($columns, $values);
                foreach ($row as &$value) {
                    $value = preg_replace("/^'(?=[=+@\\-\\t\\r])/", '', $value);
                    $value = $value === '' ? null : $value;
                }
                unset($value);
                if (!$row['sku']) {
                    throw ValidationException::withMessages(['file' => 'Each imported product needs a unique SKU.']);
                }
                $rows[] = $row;
            }
        } finally {
            fclose($file);
        }
        $skus = array_column($rows, 'sku');
        if (count(array_unique($skus)) !== count($skus)) {
            throw ValidationException::withMessages(['file' => 'The file contains duplicate SKUs.']);
        }
        DB::transaction(function () use ($rows) {
            foreach ($rows as $index => $row) {
                try {
                    $product = DB::table('products')->where('sku', $row['sku'])->lockForUpdate()->first();
                    $input = Request::create('/', 'POST', $row);
                    if ($product) {
                        app(AdminCommerceController::class)->updateProduct($input, $product->id);
                    } else {
                        app(ShopController::class)->createProduct($input);
                    }
                } catch (ValidationException $error) {
                    throw ValidationException::withMessages(['file' => 'Row '.($index + 2).': '.implode(' ', $error->validator->errors()->all())]);
                }
            }
        });
        return response()->json(['message' => count($rows).' products imported. Existing SKUs were updated.']);
    }
}
