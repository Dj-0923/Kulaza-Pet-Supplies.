<?php
/** @var bool $ok */
/** @var bool $isStaff */
/** @var float $todaySale */
/** @var int $todayCount */
/** @var int $productCount */
/** @var float $totalSale */
/** @var \Illuminate\Database\Eloquent\Collection<int, \App\Models\Transaction> $todayTransactions */
$pageTitle = 'Dashboard';
include resource_path('views/layouts/header.php');
?>
<?php if (!$ok): ?>
<div class="card">You do not have access to this page.</div>
<?php else: ?><?php  $staff = $isStaff;  ?>
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
    <?php $metrics = [
        ["Today's Sale", '₱' . number_format($todaySale, 2)],
        [$staff ? 'Transaction Today' : 'Transactions Today', number_format($todayCount)],
        ['Products', number_format($productCount)],
        ['Total Sale', '₱' . number_format($totalSale, 2)],
    ]; ?>
    <?php foreach ($metrics as [$k, $v]): ?>
        <?php preg_match_all('/./us', $v, $numberCharacters); ?>
        <?php $fontScale = 190 / max(1, count($numberCharacters[0])); ?>
        <div class="card min-w-0" style="container-type:inline-size"><p class="text-xs text-gray-400"><?= e($k) ?></p><p class="text-2xl font-bold break-words" style="font-size:clamp(.875rem, <?= e(number_format($fontScale, 2, '.', '')) ?>cqw, 1.5rem);overflow-wrap:anywhere"><?= e($v) ?></p></div>
    <?php endforeach; ?>
</div>
<div class="grid md:grid-cols-3 gap-4">
    <div class="card md:col-span-2">
        <h2 class="font-semibold mb-2">Transactions Today</h2>
        <div class="overflow-x-auto">
        <table class="tbl min-w-[560px]"><tr><th>Transaction No.</th><th>Customer</th><th>Total</th><th>Date</th></tr>
            <?php if ($todayTransactions->isNotEmpty()): ?>
            <?php foreach ($todayTransactions as $transaction): ?>
            <?php $invoice = $transaction->invoice; $displayInvoice = substr($invoice, -12); ?>
            <tr><td class="font-semibold" title="<?= e($invoice) ?>"><?= e($displayInvoice) ?></td><td><?= e($transaction->customer_name) ?></td><td>₱<?= e(number_format($transaction->total, 2)) ?></td><td><?= e($transaction->sold_at) ?></td></tr>
            <?php endforeach; ?>
            <?php else: ?>
            <tr><td colspan="4" class="text-gray-400 text-center" style="padding:2rem 0">No transactions today.</td></tr>
            <?php endif; ?>
        </table>
        </div>
    </div>
    <div class="card space-y-2">
        <h2 class="font-semibold">Quick Actions</h2>
        <a href="<?= e(route('sales.create')) ?>" class="btn block">+ Record New Sale</a>
        <?php if($staff): ?>
            <a href="<?= e(route('catalog')) ?>" class="btn-ghost">Browse Products</a>
            <a href="<?= e(route('transactions')) ?>" class="btn-ghost">My Transaction History</a>
        <?php else: ?>
            <a href="<?= e(route('products')) ?>" class="btn-dark block">+ Add Product</a>
            <a href="<?= e(route('reports')) ?>" class="btn-dark block">View Sales Reports</a>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>
<?php include resource_path('views/layouts/footer.php'); ?>
