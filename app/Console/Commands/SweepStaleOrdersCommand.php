<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Orders\ExpireOrder;
use App\Enums\OrderStatus;
use App\Enums\PaymentDriver;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Payments\PaymentManager;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

class SweepStaleOrdersCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'orders:sweep-stale 
                            {--minutes=60 : Minutes after which pending Stripe orders expire}
                            {--bank-days=7 : Days after which pending bank transfer orders expire}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Cancel stale unpaid orders and release reserved inventory back to stock';

    public function handle(ExpireOrder $expireOrder, PaymentManager $paymentManager): int
    {
        $minutes = max(15, (int) $this->option('minutes'));
        $stripeCutoff = now()->subMinutes($minutes);

        $staleStripeOrders = Order::query()
            ->where('status', OrderStatus::PendingPayment)
            ->whereIn('payment_status', [PaymentStatus::Unpaid, PaymentStatus::Failed])
            ->where('placed_at', '<', $stripeCutoff)
            ->where(function (Builder $query) {
                $query->whereHas('paymentOption', fn (Builder $q) => $q->where('driver', PaymentDriver::Stripe))
                    ->orWhereNull('payment_option_id');
            })
            ->with(['items', 'paymentOption'])
            ->get();

        $bankDays = max(1, (int) $this->option('bank-days'));
        $bankCutoff = now()->subDays($bankDays);

        $staleBankOrders = Order::query()
            ->where('status', OrderStatus::PendingPayment)
            ->whereIn('payment_status', [PaymentStatus::Unpaid, PaymentStatus::Failed])
            ->where('placed_at', '<', $bankCutoff)
            ->whereHas('paymentOption', fn (Builder $q) => $q->where('driver', PaymentDriver::BankTransfer))
            ->with(['items', 'paymentOption'])
            ->get();

        $staleOrders = $staleStripeOrders->merge($staleBankOrders)->unique('id');

        if ($staleOrders->isEmpty()) {
            $this->info('No stale unpaid orders found older than the configured thresholds.');

            return self::SUCCESS;
        }

        $count = 0;

        foreach ($staleOrders as $order) {
            // Close the Stripe session first, so the shopper cannot pay for stock that is about
            // to be released. A session that completed meanwhile is left for its webhook.
            if (! $paymentManager->gatewayFor($order)->expireCheckout($order)) {
                $this->warn("Skipped order {$order->number}: its checkout completed and is awaiting confirmation.");

                continue;
            }

            if ($expireOrder->execute($order, 'Not paid in time; cancelled by the stale-order sweep.')) {
                $count++;
            }
        }

        $this->info("Successfully swept {$count} stale order(s) and released inventory.");

        return self::SUCCESS;
    }
}
