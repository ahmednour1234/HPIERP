<?php
/**
 * Delete a zero-value sale (e.g. #1777, whose discount took the whole total) without
 * touching any account, custody or receipt. Refuses if anything with money hangs off it.
 *
 * Dry run: ORDER=1777 php artisan tinker --execute='require "scripts/delete_zero_order.php";'
 * Apply:   ORDER=1777 APPLY=1 php artisan tinker --execute='require "scripts/delete_zero_order.php";'
 * Add RESTORE_STOCK=1 to put the items back in the seller's stock.
 */

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

$id      = (int) getenv('ORDER');
$apply   = getenv('APPLY') === '1';
$restore = getenv('RESTORE_STOCK') === '1';

$order = DB::table('orders')->find($id);
if (!$order) { echo "Order $id not found\n"; return; }

$details  = DB::table('order_details')->where('order_id', $id)->get();
$trans    = DB::table('transections')->where('order_id', $id)->get();
$current  = DB::table('current_orders')->where('id', $id)->count();
$inst     = DB::table('history_installments')->where('order_id', $id)->count()
          + DB::table('installments')->where('order_id', $id)->count();
$children = Schema::hasColumn('orders', 'parent_order_id')
          ? DB::table('orders')->where('parent_order_id', $id)->count() : 0;

printf("order %d seller=%d customer=%d type=%s amount=%s discount=%s paid=%s cash=%s at %s\n",
    $order->id, $order->owner_id, $order->user_id, $order->type, $order->order_amount,
    $order->extra_discount, $order->transaction_reference, $order->cash, $order->created_at);
foreach ($details as $d) echo "  item product={$d->product_id} qty={$d->quantity} price={$d->price}\n";
foreach ($trans as $t) echo "  tran {$t->id} type={$t->tran_type} amount={$t->amount} debit={$t->debit} credit={$t->credit}\n";
echo "  current_orders=$current installments=$inst returns=$children\n";

$problems = [];
if ((float) $order->order_amount != 0)          $problems[] = 'order_amount is not 0';
if ((float) $order->transaction_reference != 0) $problems[] = 'something was paid at sale';
if ((float) $order->collected_cash != 0)        $problems[] = 'collected_cash is not 0';
foreach ($trans as $t) if ((float) $t->amount != 0) $problems[] = "tran {$t->id} carries money";
if ($inst)     $problems[] = 'it has collections';
if ($children) $problems[] = 'it has returns';
if ($problems) { echo "REFUSED: " . implode('; ', $problems) . "\n"; return; }

echo $restore ? "Stock will be restored.\n" : "Stock stays as is.\n";
if (!$apply) { echo "Dry run. Re-run with APPLY=1 to delete.\n"; return; }

$tag = date('Ymd_His');
DB::statement("CREATE TABLE orders_del{$id}_$tag AS SELECT * FROM orders WHERE id = $id");
DB::statement("CREATE TABLE order_details_del{$id}_$tag AS SELECT * FROM order_details WHERE order_id = $id");
DB::statement("CREATE TABLE transections_del{$id}_$tag AS SELECT * FROM transections WHERE order_id = $id");
DB::statement("CREATE TABLE current_orders_del{$id}_$tag AS SELECT * FROM current_orders WHERE id = $id");

DB::transaction(function () use ($id, $order, $details, $restore) {
    if ($restore) {
        foreach ($details as $d) {
            $n = DB::table('stocks')->where('seller_id', $order->owner_id)
                ->where('product_id', $d->product_id)->increment('stock', (float) $d->quantity);
            echo "  stock product={$d->product_id} +{$d->quantity} (" . ($n ? 'ok' : 'no stock row') . ")\n";
        }
    }
    DB::table('transections')->where('order_id', $id)->delete();
    DB::table('order_details')->where('order_id', $id)->delete();
    DB::table('current_orders')->where('id', $id)->delete();
    DB::table('orders')->where('id', $id)->delete();
});
echo "Deleted order $id. Backups: *_del{$id}_$tag\n";
