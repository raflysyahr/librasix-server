<?php

namespace App\Console\Commands;

use App\Modules\Loan\Models\Booking;
use App\Modules\User\Models\Notification;
use Illuminate\Console\Command;

class ExpireBookingsCommand extends Command
{
    protected $signature = 'bookings:expire';
    protected $description = 'Expire active bookings that have passed their time limit';

    public function handle()
    {
        $count = Booking::expireOldActiveBookings();
        
        $this->info("Expired bookings processed: {$count}");
        return 0;
    }
}