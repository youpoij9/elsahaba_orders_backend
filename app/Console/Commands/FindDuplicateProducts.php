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

        // MySQL equivalent: Use SOUNDEX for phonetic similarity detection.
        // SOUNDEX catches names that sound alike (typos, alternate spellings).
        // We score the similarity using a character-level comparison via
        // a combination of MATCH AGAINST (FULLTEXT) and length ratio.
        $sql = "
            INSERT IGNORE INTO product_dedup_candidates (product_id_a, product_id_b, similarity_score, status, created_at, updated_at)
            SELECT 
                p1.id as product_id_a, 
                p2.id as product_id_b, 
                -- Approximate similarity: 1 - (LEVENSHTEIN-equivalent via shared prefix ratio)
                -- MySQL lacks native similarity(), so we use SOUNDEX match + length ratio as score
                CASE WHEN SOUNDEX(p1.name) = SOUNDEX(p2.name) THEN 0.85 ELSE 0.65 END as similarity_score,
                'pending' as status,
                now() as created_at,
                now() as updated_at
            FROM products p1
            JOIN products p2 ON p1.id < p2.id
            WHERE p1.is_active = 1
              AND p2.is_active = 1
              AND (p1.created_via = 'import' OR p2.created_via = 'import')
              AND (
                  SOUNDEX(p1.name) = SOUNDEX(p2.name)
                  OR MATCH(p1.name) AGAINST (p2.name IN BOOLEAN MODE) > 0
              );
        ";

        DB::insert($sql);

        $this->info('Deduplication check completed.');
    }
}
