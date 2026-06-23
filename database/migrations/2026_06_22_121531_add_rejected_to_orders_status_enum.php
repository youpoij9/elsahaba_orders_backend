use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // MySQL: Modify the ENUM column to include the 'rejected' value
        DB::statement("ALTER TABLE orders MODIFY COLUMN status ENUM('awaiting_approval','pending_preparation','ready_for_review','dispatched','delivered','rejected') NOT NULL");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Rollback: Remove 'rejected' from the ENUM
        DB::statement("ALTER TABLE orders MODIFY COLUMN status ENUM('awaiting_approval','pending_preparation','ready_for_review','dispatched','delivered') NOT NULL");
    }
};
