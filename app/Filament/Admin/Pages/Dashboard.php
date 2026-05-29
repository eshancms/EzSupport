<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Admin\Widgets\TicketStatsWidget;
use App\Filament\Admin\Widgets\FilteredTicketsWidget;
use App\Filament\Admin\Widgets\TicketsByStatusChart;
use App\Filament\Admin\Widgets\TicketsByPriorityChart;
use App\Filament\Admin\Widgets\TicketsByDepartmentChart;
use App\Filament\Admin\Widgets\TicketsResolvedTrendChart;
use App\Filament\Admin\Widgets\AgentPerformanceChart;
use App\Filament\Admin\Widgets\OverdueTicketsTrendChart;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Support Dashboard';

    public function getWidgets(): array
    {
        return [
            TicketStatsWidget::class,
            FilteredTicketsWidget::class,
            TicketsByStatusChart::class,
            TicketsByPriorityChart::class,
            TicketsByDepartmentChart::class,
            TicketsResolvedTrendChart::class,
            AgentPerformanceChart::class,
            OverdueTicketsTrendChart::class,
        ];
    }

    public function getColumns(): int|array
    {
        return 12;
    }
}
