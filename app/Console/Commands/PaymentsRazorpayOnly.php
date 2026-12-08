<?php

namespace App\Console\Commands;

use App\Models\PaymentSetting;
use Illuminate\Console\Command;

/** Route every currency (INR and all others) to Razorpay. Stripe can be switched back on later under Settings, Payment gateways. */
class PaymentsRazorpayOnly extends Command
{
    protected $signature = 'payments:razorpay-only';

    protected $description = 'Send every currency to Razorpay (international cards need "International payments" switched on in the Razorpay dashboard).';

    public function handle(): int
    {
        PaymentSetting::put('route.inr', 'razorpay');
        PaymentSetting::put('route.other', 'razorpay');

        $this->info('All currencies now go to Razorpay.');
        $this->line('Next: save the Razorpay keys under Settings > Payment gateways and switch Razorpay on.');
        $this->line('For non-INR cards, request "International payments" in the Razorpay dashboard (Account & Settings).');

        return self::SUCCESS;
    }
}
