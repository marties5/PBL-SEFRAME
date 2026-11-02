<?php

namespace App\Jobs;

use App\Models\PaymentNotification;
use App\Services\Payment\TopupCreditService;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ProcessPaymentNotification
{
    use Dispatchable, SerializesModels;

    public function __construct(public int $notificationId) {}

    public function handle(TopupCreditService $crediting): void
    {
        $notification = PaymentNotification::find($this->notificationId);

        if (! $notification || $notification->processed_at !== null) {
            return;
        }

        $crediting->processNotification($notification);
    }
}
