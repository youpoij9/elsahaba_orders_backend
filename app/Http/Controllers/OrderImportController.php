<?php

namespace App\Http\Controllers;

use App\Http\Traits\ApiResponse;
use App\Models\Order;
use App\Models\Product;
use App\Models\Van;
use App\Services\HtmlOrderImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Exception;

class OrderImportController extends Controller
{
    use ApiResponse;

    protected $importService;

    public function __construct(HtmlOrderImportService $importService)
    {
        $this->importService = $importService;
    }

    /**
     * Preview the uploaded HTML file.
     */
    public function preview(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|file',
        ]);

        $file = $request->file('file');
        $rawHtml = file_get_contents($file->getRealPath());

        try {
            $parsedRows = $this->importService->parseHtmlReport($rawHtml);
        } catch (Exception $e) {
            if ($e->getMessage() === 'corrupted_encoding') {
                return response()->json([
                    'success' => false,
                    'error' => 'corrupted_encoding',
                    'message' => 'This file\'s Arabic text appears corrupted and cannot be read. Please re-export the report from the source system, making sure it saves with UTF-8 encoding.',
                ], 422);
            }

            return $this->error($e->getMessage(), 422);
        }

        // Aggregate duplicates (sum quantity) within the file
        // Key on external_id when available, otherwise clean name
        $aggregated = [];
        foreach ($parsedRows as $row) {
            $key = $row['external_id'] ?? $row['clean_name'];
            if (!isset($aggregated[$key])) {
                $aggregated[$key] = $row;
            } else {
                $aggregated[$key]['quantity'] += $row['quantity'];
            }
        }
        $parsedRows = array_values($aggregated);

        // Fetch all active products once (for name-based fallback)
        $activeProducts = Product::where('is_active', true)->get();
        $normalizedMap  = [];
        $externalIdMap  = [];
        foreach ($activeProducts as $p) {
            $norm = $this->importService->normalizeArabic($p->name);
            $normalizedMap[$norm] = $p;
            if ($p->external_id) {
                $externalIdMap[$p->external_id] = $p;
            }
        }

        $previewData = [];

        foreach ($parsedRows as $row) {
            $cleanName  = $row['clean_name'];
            $externalId = $row['external_id'] ?? null;

            $matchType        = 'none';
            $matchedProductId = null;
            $action           = 'create_new';
            $suggestedMatches = [];

            // ── Priority 1: match by external_id (كود الصنف) ──────────────
            if ($externalId && isset($externalIdMap[$externalId])) {
                $matchType        = 'exact';
                $matchedProductId = $externalIdMap[$externalId]->id;
                $action           = 'use_existing';
            }
            // ── Priority 2: name-based exact match ─────────────────────────
            elseif (isset($normalizedMap[$this->importService->normalizeArabic($cleanName)])) {
                $matchType        = 'exact';
                $matchedProductId = $normalizedMap[$this->importService->normalizeArabic($cleanName)]->id;
                $action           = 'use_existing';
            }
            // ── Priority 3: fuzzy name match via MySQL FULLTEXT search ────────────
            else {
                $candidates = DB::select(
                    "SELECT id, name,
                            MATCH(name) AGAINST (? IN BOOLEAN MODE) AS score
                     FROM products
                     WHERE is_active = 1
                       AND MATCH(name) AGAINST (? IN BOOLEAN MODE) > 0
                     ORDER BY score DESC LIMIT 5",
                    [$cleanName, $cleanName]
                );

                foreach ($candidates as $candidate) {
                    if ($candidate->score > 0) {
                        $suggestedMatches[] = [
                            'id'    => $candidate->id,
                            'name'  => $candidate->name,
                            'score' => round($candidate->score, 4)
                        ];
                    }
                }

                if (count($suggestedMatches) > 0) {
                    $matchType = 'fuzzy';
                }
            }

            $previewData[] = [
                'raw_name'           => $row['raw_name'],
                'clean_name'         => $cleanName,
                'external_id'        => $externalId,
                'quantity'           => $row['quantity'],
                'matched_product_id' => $matchedProductId,
                'match_type'         => $matchType,
                'action'             => $action,
                'suggested_matches'  => $suggestedMatches,
            ];
        }

        return $this->success($previewData);
    }

    /**
     * Confirm the preview and create Order, OrderItems, and new Products.
     */
    public function confirm(Request $request): JsonResponse
    {
        $request->validate([
            'van_id'               => 'required|exists:vans,id',
            'items'                => 'required|array',
            'items.*.action'       => 'required|in:use_existing,create_new,skip',
            'items.*.quantity'     => 'required_unless:items.*.action,skip|numeric|min:0.01',
            'items.*.product_id'   => 'required_if:items.*.action,use_existing|nullable|exists:products,id',
            'items.*.product_name' => 'required_if:items.*.action,create_new|nullable|string',
            'items.*.external_id'  => 'nullable|string|max:100',
        ]);

        $order = DB::transaction(function () use ($request) {
            $van = Van::findOrFail($request->van_id);

            $order = Order::create([
                'type'          => 'van_allocation',
                'status'        => 'pending_preparation',
                'van_id'        => $request->van_id,
                'customer_name' => $van->name,
                'created_by'    => auth()->id(),
            ]);

            $createdProductIds = [];

            foreach ($request->items as $item) {
                if ($item['action'] === 'skip') {
                    continue;
                }

                if ($item['action'] === 'create_new') {
                    // Check if a product with this exact name already exists
                    $product = Product::firstOrCreate(
                        ['name' => $item['product_name']],
                        [
                            'is_active'   => true,
                            'created_via' => 'import',
                            'external_id' => $item['external_id'] ?? null,
                        ]
                    );
                    
                    if ($product->wasRecentlyCreated) {
                        $createdProductIds[] = $product->id;
                    }
                    $productId = $product->id;
                } else {
                    $productId = $item['product_id'];
                }

                $order->items()->create([
                    'product_id' => $productId,
                    'ordered_qty' => $item['quantity'],
                    'status' => 'pending',
                ]);
            }

            $order->activityLogs()->create([
                'user_id' => auth()->id(),
                'action' => 'order_imported_from_report',
                'metadata' => [
                    'source' => 'html_shortage_report',
                    'created_product_ids' => $createdProductIds,
                ],
            ]);

            return $order;
        });

        return $this->success(['order_id' => $order->id]);
    }
}
