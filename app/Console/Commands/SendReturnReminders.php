<?php

namespace App\Console\Commands;

use App\Models\OrderItem;
use App\Notifications\ReturnReminderNotification;
use Illuminate\Console\Command;

class SendReturnReminders extends Command
{
    protected $signature = 'reminders:send-returns';

    protected $description = 'Send return reminders 3 days, 1 day and 0 days before the return date';

    public function handle(): int
    {
        $sent = 0;

        foreach ([3, 1, 0] as $daysLeft) {
            $items = OrderItem::with('order.user')
                ->whereNull('returned_at')
                ->whereDate('return_date', now()->addDays($daysLeft)->toDateString())
                ->whereHas('order', fn($query) => $query->where('status', 'received'))
                ->get();

            foreach ($items as $item) {
                $item->order->user->notify(new ReturnReminderNotification($item, $daysLeft));
                $sent++;
            }
        }

        $this->info("Sent {$sent} reminder(s).");

        return self::SUCCESS;
    }
}
