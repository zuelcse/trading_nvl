<?php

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
        // 1. Add status (Active/Inactive) to stock_items (Basic Information)
        if (Schema::hasTable('stock_items') && !Schema::hasColumn('stock_items', 'status')) {
            Schema::table('stock_items', function (Blueprint $table) {
                $table->tinyInteger('status')->default(1)->after('unit')->index();
            });
        }

        // 2. Extend item_sub_categories to support multi-level nodes (Layers 2..5 under Category Layer 1)
        if (Schema::hasTable('item_sub_categories')) {
            Schema::table('item_sub_categories', function (Blueprint $table) {
                if (!Schema::hasColumn('item_sub_categories', 'parent_id')) {
                    $table->unsignedBigInteger('parent_id')->nullable()->after('category_id')->index();
                }
                if (!Schema::hasColumn('item_sub_categories', 'level')) {
                    $table->tinyInteger('level')->default(2)->after('parent_id')->index();
                }
            });

            // Drop old unique index (category_id, name) if present so same child names can exist under different branches
            $existingIndexes = collect(DB::select('SHOW INDEX FROM item_sub_categories'))->pluck('Key_name')->unique()->all();
            if (in_array('item_sub_categories_category_name_unique', $existingIndexes, true)) {
                Schema::table('item_sub_categories', function (Blueprint $table) {
                    $table->dropUnique('item_sub_categories_category_name_unique');
                });
            }

            if (!in_array('item_sub_categories_cat_parent_idx', $existingIndexes, true)) {
                Schema::table('item_sub_categories', function (Blueprint $table) {
                    $table->index(['category_id', 'parent_id'], 'item_sub_categories_cat_parent_idx');
                });
            }

            DB::table('item_sub_categories')->whereNull('parent_id')->update(['level' => 2]);
        }

        // 3. Create stock_item_variants table (Rate, Stock Quantity/Position, and 2-5 Category Layers)
        if (!Schema::hasTable('stock_item_variants')) {
            Schema::create('stock_item_variants', function (Blueprint $table) {
                $table->id();
                $table->integer('item_id')->index();
                $table->integer('category_id')->nullable()->index();
                $table->unsignedBigInteger('layer_2_id')->nullable()->index();
                $table->unsignedBigInteger('layer_3_id')->nullable()->index();
                $table->unsignedBigInteger('layer_4_id')->nullable()->index();
                $table->unsignedBigInteger('layer_5_id')->nullable()->index();
                $table->unsignedBigInteger('category_node_id')->nullable()->index();
                $table->tinyInteger('layer_depth')->default(2);
                $table->string('variant_name', 255)->nullable();
                $table->integer('manufacturer_id')->nullable()->index();
                $table->string('barcode', 255)->nullable()->unique();
                $table->string('part_no', 255)->nullable();
                $table->decimal('purchase_rate', 12, 2)->default(0.00);
                $table->decimal('sales_rate', 12, 2)->default(0.00);
                $table->decimal('opening_stock', 12, 2)->default(0.00);
                $table->decimal('stock_quantity', 12, 2)->default(0.00);
                $table->tinyInteger('status')->default(1)->index();
                $table->timestamps();
            });
        }

        // 4. Add variant_id to master_items
        if (Schema::hasTable('master_items') && !Schema::hasColumn('master_items', 'variant_id')) {
            Schema::table('master_items', function (Blueprint $table) {
                $table->unsignedBigInteger('variant_id')->nullable()->after('item_id')->index();
            });
        }

        // 5. Add variant_id and variant_name to challan_items
        if (Schema::hasTable('challan_items')) {
            Schema::table('challan_items', function (Blueprint $table) {
                if (!Schema::hasColumn('challan_items', 'variant_id')) {
                    $table->unsignedBigInteger('variant_id')->nullable()->after('item_id')->index();
                }
                if (!Schema::hasColumn('challan_items', 'variant_name')) {
                    $table->string('variant_name', 255)->nullable()->after('item_name');
                }
            });
        }

        // 6. Backfill initial variants from existing stock_items and link historical master_items & challan_items
        if (Schema::hasTable('stock_items') && Schema::hasTable('stock_item_variants')) {
            $categories = DB::table('category')->pluck('name', 'id')->all();
            $subCategories = DB::table('item_sub_categories')->pluck('name', 'id')->all();

            $items = DB::table('stock_items')->get();
            foreach ($items as $item) {
                $alreadyHasVariant = DB::table('stock_item_variants')->where('item_id', $item->id)->exists();
                if ($alreadyHasVariant) {
                    continue;
                }

                $categoryId = is_numeric($item->category) ? (int) $item->category : null;
                $subCatId = is_numeric($item->sub_category) ? (int) $item->sub_category : null;
                $manufacturerId = is_numeric($item->manufacturer) ? (int) $item->manufacturer : null;
                $depth = $subCatId ? 2 : ($categoryId ? 1 : 1);

                $pathParts = [];
                if ($categoryId && isset($categories[$categoryId])) {
                    $pathParts[] = $categories[$categoryId];
                }
                if ($subCatId && isset($subCategories[$subCatId])) {
                    $pathParts[] = $subCategories[$subCatId];
                }
                $defaultVariantName = !empty($pathParts) ? implode(' > ', $pathParts) : 'Default';

                $barcode = !empty($item->barcode) ? trim((string) $item->barcode) : null;
                if ($barcode !== null && DB::table('stock_item_variants')->where('barcode', $barcode)->exists()) {
                    $barcode = null;
                }

                $qty = (float) ($item->quantity ?? 0);

                $variantId = DB::table('stock_item_variants')->insertGetId([
                    'item_id' => $item->id,
                    'category_id' => $categoryId,
                    'layer_2_id' => $subCatId,
                    'layer_3_id' => null,
                    'layer_4_id' => null,
                    'layer_5_id' => null,
                    'category_node_id' => $subCatId,
                    'layer_depth' => $depth,
                    'variant_name' => $defaultVariantName,
                    'manufacturer_id' => $manufacturerId,
                    'barcode' => $barcode,
                    'part_no' => $item->part_no ?: null,
                    'purchase_rate' => (float) ($item->purchaseRate ?? 0),
                    'sales_rate' => (float) ($item->salesRate ?? 0),
                    'opening_stock' => $qty,
                    'stock_quantity' => $qty,
                    'status' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                if (Schema::hasColumn('master_items', 'variant_id')) {
                    DB::table('master_items')
                        ->where('item_id', $item->id)
                        ->whereNull('variant_id')
                        ->update(['variant_id' => $variantId]);
                }

                if (Schema::hasColumn('challan_items', 'variant_id')) {
                    DB::table('challan_items')
                        ->where('item_id', $item->id)
                        ->whereNull('variant_id')
                        ->update([
                            'variant_id' => $variantId,
                            'variant_name' => $defaultVariantName,
                        ]);
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('challan_items')) {
            Schema::table('challan_items', function (Blueprint $table) {
                if (Schema::hasColumn('challan_items', 'variant_name')) {
                    $table->dropColumn('variant_name');
                }
                if (Schema::hasColumn('challan_items', 'variant_id')) {
                    $table->dropIndex(['variant_id']);
                    $table->dropColumn('variant_id');
                }
            });
        }

        if (Schema::hasTable('master_items') && Schema::hasColumn('master_items', 'variant_id')) {
            Schema::table('master_items', function (Blueprint $table) {
                $table->dropIndex(['variant_id']);
                $table->dropColumn('variant_id');
            });
        }

        Schema::dropIfExists('stock_item_variants');

        if (Schema::hasTable('item_sub_categories')) {
            $existingIndexes = collect(DB::select('SHOW INDEX FROM item_sub_categories'))->pluck('Key_name')->unique()->all();
            if (in_array('item_sub_categories_cat_parent_idx', $existingIndexes, true)) {
                Schema::table('item_sub_categories', function (Blueprint $table) {
                    $table->dropIndex('item_sub_categories_cat_parent_idx');
                });
            }
            Schema::table('item_sub_categories', function (Blueprint $table) {
                if (Schema::hasColumn('item_sub_categories', 'level')) {
                    $table->dropIndex(['level']);
                    $table->dropColumn('level');
                }
                if (Schema::hasColumn('item_sub_categories', 'parent_id')) {
                    $table->dropIndex(['parent_id']);
                    $table->dropColumn('parent_id');
                }
            });
        }

        if (Schema::hasTable('stock_items') && Schema::hasColumn('stock_items', 'status')) {
            Schema::table('stock_items', function (Blueprint $table) {
                $table->dropIndex(['status']);
                $table->dropColumn('status');
            });
        }
    }
};
