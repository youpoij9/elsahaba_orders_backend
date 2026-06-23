<?php

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$service = new \App\Services\HtmlOrderImportService();
$file = '/Users/yousefwalid/Downloads/نواقص_سليمان_بالعربية.html';
if (!file_exists($file)) {
    echo "File not found: $file\n";
    exit(1);
}
$html = file_get_contents($file);

try {
    $rows = $service->parseHtmlReport($html);
    echo "Parsed " . count($rows) . " rows.\n";
} catch (\Exception $e) {
    echo "Exception: " . $e->getMessage() . "\n";
}
