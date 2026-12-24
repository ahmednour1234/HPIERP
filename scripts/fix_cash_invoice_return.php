<?php
/**
 * A cash invoice that was then returned (before the fix to OrderService::returnAgainstInvoice)
 * left the cash in the seller's custody and put the whole refund on the customer's
 * balance instead. This moves the cash part back: seller custody down, customer balance down.
 *
 * Dry run: ORDER=<original invoice id> php artisan tinker --execute='require "scripts/fix_cash_invoice_return.php";'
 * Apply:   add APPLY=1
 */

use Illuminate\Support\Facades\DB;

$id    = (int) getenv('ORDER');
$apply = getenv('APPLY') === '1';

$o = DB::table('orders')->find($id);
if (!$o) { echo "Order $id not found\n"; return; }
$returns = DB::table('orders')->where('parent_id', $id)->where('type', 7)->orderBy('id')->get();

printf("invoice %d seller=%d customer=%d cash=%s amount=%s paid=%s\n",
    $o->id, $o->owner_id, $o->user_id, $o->cash, $o->order_amount, $o->transaction_reference);
foreach ($returns as $r) printf("  return %d amount=%s cash_back=%s at %s\n", $r->id, $r->order_amount, $r->transaction_reference, $r->created_at);

$paid = (float) $o->transaction_reference;
$left = getenv('FORCE') === '1' ? $paid : $paid - (float) $returns->sum('transaction_reference');
$plan = [];
foreach ($returns as $r) {
    // Returns made by v1 or the web store collected_cash here too, so it is not proof
    // the cash was taken back. FORCE=1 ignores it.
    if (getenv('FORCE') !== '1' && (float) $r->transaction_reference > 0) continue;
    $back = round(min((float) $r->order_amount, max(0, $left)), 2);
    if ($back <= 0) break;
    $plan[] = [$r, $back];
    $left -= $back;
}
$total = array_sum(array_column($plan, 1));
$seller   = DB::table('admins')->find($o->owner_id);
$customer = DB::table('customers')->find($o->user_id);
echo "cash to take out of seller custody: $total\n";
echo "seller credit {$seller->credit} -> " . ((float) $seller->credit - $total) . "\n";
echo "customer balance {$customer->balance} -> " . ((float) $customer->balance - $total) . "\n";
if (!$plan) { echo "Nothing to fix.\n"; return; }
if (!$apply) { echo "Dry run. Re-run with APPLY=1.\n"; return; }

$tag = date('Ymd_His');
DB::statement("CREATE TABLE cashret_fix{$id}_$tag AS SELECT 'admin' k, id, credit v FROM admins WHERE id = {$o->owner_id}
               UNION ALL SELECT 'customer', id, balance FROM customers WHERE id = {$o->user_id}");
DB::transaction(function () use ($plan, $o, $total) {
    foreach ($plan as [$r, $back]) {
        DB::table('orders')->where('id', $r->id)->update(['transaction_reference' => $back]);
        // CustomerDebt reads this description as "given back in cash".
        if ($back >= (float) $r->order_amount) {
            DB::table('transections')->where('order_id', $r->id)->where('tran_type', '7')
                ->update(['description' => 'مرتجع نقدي للفاتورة ' . $o->id]);
        }
    }
    DB::table('admins')->where('id', $o->owner_id)
        ->update(['credit' => DB::raw('CAST(COALESCE(credit,0) AS DECIMAL(15,2)) - ' . $total)]);
    DB::table('customers')->where('id', $o->user_id)
        ->update(['balance' => DB::raw('COALESCE(balance,0) - ' . $total)]);
});
echo "Done. Backup: cashret_fix{$id}_$tag\n";
