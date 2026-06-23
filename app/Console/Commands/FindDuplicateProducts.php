<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class FindDuplicateProducts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'products:find-duplicates';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Find potential duplicate products using trigram similarity and store them for review.';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting deduplication check...');

        // We compare active products created via import against all other active products
        // similarity > 0.6 is a good threshold for catching minor typos.
        
        $sql = "
            INSERT INTO product_dedup_candidates (product_id_a, product_id_b, similarity_score, status, created_at, updated_at)
            SELECT 
                p1.id as product_id_a, 
                p2.id as product_id_b, 
                similarity(p1.name, p2.name) as similarity_score,
                'pending' as status,
                now() as created_at,
                now() as updated_at
            FROM products p1
            JOIN products p2 ON p1.id < p2.id
            WHERE p1.is_active = true 
              AND p2.is_active = true
              AND (p1.created_via = 'import' OR p2.created_via = 'import')
              AND similarity(p1.name, p2.name) > 0.6
            ON CONFLICT (product_id_a, product_id_b) DO NOTHING;
        ";

        $affected = DB::insert($sql);

        $this->info("Deduplication check completed.");
    }
}
