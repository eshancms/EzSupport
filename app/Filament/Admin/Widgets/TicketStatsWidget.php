<?php

namespace App\Filament\Admin\Widgets;

use App\Models\Ticket;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TicketStatsWidget extends BaseWidget
{
    protected int|string|array $columnSpan = 'full';

    protected function getColumns(): int|array|null
    {
        return ['@xl' => 6, '!@lg' => 6];
    }

    protected function getStats(): array
    {
        $query = Ticket::visibleTo(auth()->user());

        $unassigned = Ticket::whereNull('department_id')->count();
        $overdue = Ticket::whereNotIn('status', ['resolved', 'closed'])
            ->whereNotNull('due_date')
            ->where('due_date', '<', now())
            ->count();
        $dueSoon = $query->clone()
            ->whereNotIn('status', ['resolved', 'closed'])
            ->whereNotNull('due_date')
            ->where('due_date', '<=', now()->addHours(12))
            ->where('due_date', '>', now())
            ->count();

        return [
            Stat::make('Open', $query->clone()
                ->whereNotIn('status', ['resolved', 'closed'])
                ->count())
                ->extraAttributes(['wire:click' => '$dispatch(\'ticket-filter\', {filter: \'open\'})', 'style' => 'cursor:pointer']),

            Stat::make('Unassigned', $unassigned)
                ->description('Needs triage')
                ->color('gray')
                ->extraAttributes(['wire:click' => '$dispatch(\'ticket-filter\', {filter: \'unassigned\'})', 'style' => 'cursor:pointer']),

            Stat::make('Resolved Today', $query->clone()
                ->where('status', 'resolved')
                ->whereDate('updated_at', today())
                ->count())
                ->extraAttributes(['wire:click' => '$dispatch(\'ticket-filter\', {filter: \'resolved_today\'})', 'style' => 'cursor:pointer']),

            Stat::make('Urgent', $query->clone()
                ->where('priority', 'urgent')
                ->whereNotIn('status', ['resolved', 'closed'])
                ->count())
                ->color('warning')
                ->extraAttributes(['wire:click' => '$dispatch(\'ticket-filter\', {filter: \'urgent\'})', 'style' => 'cursor:pointer']),

            Stat::make('Overdue', $overdue)
                ->description('Past due date')
                ->color('danger')
                ->extraAttributes(['wire:click' => '$dispatch(\'ticket-filter\', {filter: \'overdue\'})', 'style' => 'cursor:pointer']),

            Stat::make('Due Soon', $dueSoon)
                ->extraAttributes(['wire:click' => '$dispatch(\'ticket-filter\', {filter: \'due_soon\'})', 'style' => 'cursor:pointer']),
        ];
    }
}
