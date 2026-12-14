<?php

namespace Database\Seeders;

use App\Support\ProductSpecs;
use Database\Seeders\Support\Fixture;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Fills every catalogue product with a SAP-style characteristic sheet. Idempotent: products that already have specs are left untouched. */
class ProductSpecSeeder extends Seeder
{
    public function run(): void
    {
        $made = self::generate();
        Fixture::note('Catalog specs', "{$made} products given a specification sheet.");
    }

    /** Generate characteristics for products that have none. Returns how many products were filled. */
    public static function generate(bool $fresh = false): int
    {
        if ($fresh) {
            DB::table('product_attributes')->delete();
        }

        $withSpecs = DB::table('product_attributes')->distinct()->pluck('product_id')->all();
        $withSpecs = array_flip($withSpecs);

        $rows = DB::table('products')
            ->leftJoin('categories as sub', 'products.category_id', '=', 'sub.id')
            ->leftJoin('categories as grp', 'sub.parent_id', '=', 'grp.id')
            ->get(['products.id', 'products.sku', 'products.name', 'products.unit', 'sub.name as sub', 'grp.name as grp']);

        $made = 0;
        foreach ($rows as $p) {
            if (isset($withSpecs[$p->id])) {
                continue;
            }
            $group = $p->grp ?: ($p->sub ?: 'General');
            $sub = $p->sub ?: 'General';
            $specs = ProductSpecs::build($p->sku, $p->name, $p->unit ?: 'pcs', $group, $sub);
            $batch = [];
            foreach ($specs as $s) {
                $batch[] = Fixture::stamped([
                    'product_id' => $p->id, 'group' => $s['group'], 'label' => $s['label'],
                    'value' => $s['value'], 'uom' => $s['uom'], 'sort' => $s['sort'],
                ]);
            }
            if ($batch) {
                foreach (array_chunk($batch, 200) as $chunk) {
                    DB::table('product_attributes')->insert($chunk);
                }
                $made++;
            }
        }

        return $made;
    }
}
