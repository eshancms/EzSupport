<?php

namespace App\Filament\Support\Widgets;

use App\Models\Ticket;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class MyTicketsWidget extends BaseWidget
{
    protected function getStats(): array
    {
        $base = Ticket::where('customer_id', auth()->id());

        return [
            Stat::make('My Open Tickets', $base->clone()
                ->whereNotIn('status', ['resolved', 'closed'])
                ->count()),
            Stat::make('Resolved', $base->clone()
                ->where('status', 'resolved')
                ->count()),
            Stat::make('Total', $base->clone()->count()),
        ];
    }
}
