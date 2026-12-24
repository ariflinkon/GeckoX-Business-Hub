<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The demo centre of Diagnostic & Clinic is an installation of its own beside the tool, with its own database and keys, so nobody walks
 * from it into the work of a customer. Only the address this website wrote itself is changed. The last band of the page kept its button
 * under names that band does not read, so it showed none; it gets the right ones.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->swap('/demo', '-demo/demo');
    }

    public function down(): void
    {
        $this->swap('-demo/demo', '/demo');
    }

    private function swap(string $old, string $new): void
    {
        $tool = rtrim((string) config('tools.geckox-diag.url'), '/');
        $product = DB::table('products')->where('license_product_code', 'geckox-diag')->first();
        $blocks = json_decode((string) $product?->landing, true) ?: [];
        foreach ($blocks as &$block) {
            if (($block['type'] ?? null) === 'cta' && isset($block['data']['button_url']) && blank($block['data']['primary_url'] ?? null)) {
                $block['data']['primary_label'] = $block['data']['button_label'] ?? null;
                $block['data']['primary_url'] = $block['data']['button_url'];
                unset($block['data']['button_label'], $block['data']['button_url']);
            }
            foreach (['button_url', 'primary_url'] as $key) {
                if (($block['data'][$key] ?? null) === $tool.$old) {
                    $block['data'][$key] = $tool.$new;
                }
            }
        }
        unset($block);
        if ($blocks !== []) {
            DB::table('products')->where('id', $product->id)->update(['landing' => json_encode($blocks, JSON_UNESCAPED_UNICODE)]);
        }
    }
};
