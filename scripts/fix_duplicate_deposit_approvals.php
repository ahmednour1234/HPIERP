<?php
/**
 * Undo deposit approvals that were recorded twice (old TransactionSellerController::status
 * had no "already approved" check). Fixed in code by 3cc8e8b.
 *
 * Dry run:  php artisan tinker --execute='require "scripts/fix_duplicate_deposit_approvals.php";'
 * Apply:    APPLY=1 php artisan tinker --execute='require "scripts/fix_duplicate_deposit_approvals.php";'
 *
 * A pair is undone only when the transections hold more approvals than transaction_sellers
 * has approved deposits with the same seller, amount and note. The later row of the pair
 * is removed, the account gets back its balance/total_in, the running balance of later
 * rows on that account is corrected, and the seller's custody (admins.credit) gets back
 * what was deducted twice. Everything touched is backed up first.
 */

use Illuminate\Support\Facades\DB;

$apply = getenv('APPLY') === '1';
$pairs = [[1848, 1849], [1852, 1853], [1855, 1856], [1869, 1870],
          [2119, 2120], [2472, 2473], [2903, 2904], [6165, 6166]];

$todo = [];
foreach ($pairs as [$keepId, $dupId]) {
    $a = DB::table('transections')->find($keepId);
    $b = DB::table('transections')->find($dupId);
    if (!$a || !$b) { echo "SKIP $keepId/$dupId: row missing (already fixed?)\n"; continue; }

    $same = $a->tran_type == '26' && $b->tran_type == '26'
        && $a->seller_id == $b->seller_id && $a->account_id == $b->account_id
        && (float) $a->amount == (float) $b->amount && $a->description === $b->description
        && abs(strtotime($b->created_at) - strtotime($a->created_at)) <= 5;
    if (!$same) { echo "SKIP $keepId/$dupId: rows differ\n"; continue; }

    // How many approvals does this seller/amount/note really have?
    $deposits = DB::table('transaction_sellers')
        ->where('seller_id', $a->seller_id)->where('active', 1)
        ->whereRaw('CAST(amount AS DECIMAL(15,2)) = ?', [(float) $a->amount])
        ->where(function ($q) use ($a) {
            $a->description === null ? $q->whereNull('note') : $q->where('note', $a->description);
        })->count();
    $trans = DB::table('transections')->where('tran_type', '26')
        ->where('seller_id', $a->seller_id)->whereNull('customer_id')
        ->whereRaw('CAST(amount AS DECIMAL(15,2)) = ?', [(float) $a->amount])
        ->where(function ($q) use ($a) {
            $a->description === null ? $q->whereNull('description') : $q->where('description', $a->description);
        })->count();

    $ok = $trans > $deposits;
    printf("%s %d/%d seller=%d account=%d amount=%s  approved deposits=%d, tran rows=%d\n",
        $ok ? 'FIX ' : 'SKIP', $keepId, $dupId, $a->seller_id, $a->account_id, $a->amount, $deposits, $trans);
    if ($ok) $todo[] = $b;
}

$total = array_sum(array_map(fn ($r) => (float) $r->amount, $todo));
echo count($todo) . " duplicates, total " . number_format($total, 2) . "\n";
if (!$apply) { echo "Dry run. Re-run with APPLY=1 to fix.\n"; return; }
if (!$todo) return;

$tag = date('Ymd_His');
DB::statement("CREATE TABLE transections_dupfix_$tag AS SELECT * FROM transections WHERE id IN (" .
    implode(',', array_map(fn ($r) => (int) $r->id, $todo)) . ")");
DB::statement("CREATE TABLE accounts_dupfix_$tag AS SELECT * FROM accounts WHERE id IN (" .
    implode(',', array_unique(array_map(fn ($r) => (int) $r->account_id, $todo))) . ")");
DB::statement("CREATE TABLE admins_dupfix_$tag AS SELECT id, credit FROM admins WHERE id IN (" .
    implode(',', array_unique(array_map(fn ($r) => (int) $r->seller_id, $todo))) . ")");

DB::transaction(function () use ($todo) {
    foreach ($todo as $r) {
        $amt = (float) $r->amount;
        DB::table('transections')->where('account_id', $r->account_id)->where('id', '>', $r->id)
            ->update(['balance' => DB::raw('balance - ' . $amt)]);
        DB::table('accounts')->where('id', $r->account_id)->update([
            'balance'  => DB::raw('balance - ' . $amt),
            'total_in' => DB::raw('total_in - ' . $amt),
        ]);
        DB::table('admins')->where('id', $r->seller_id)
            ->update(['credit' => DB::raw('CAST(COALESCE(credit,0) AS DECIMAL(15,2)) + ' . $amt)]);
        DB::table('transections')->where('id', $r->id)->delete();
        echo "fixed tran {$r->id}: seller {$r->seller_id} +$amt, account {$r->account_id} -$amt\n";
    }
});
echo "Done. Backups: transections_dupfix_$tag, accounts_dupfix_$tag, admins_dupfix_$tag\n";
