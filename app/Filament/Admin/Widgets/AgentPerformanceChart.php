<?php

namespace App\Filament\Admin\Widgets;

use App\Models\Ticket;
use Filament\Widgets\ChartWidget;

class AgentPerformanceChart extends ChartWidget
{
    protected ?string $heading = 'Agent Performance (Resolved This Month)';

    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 4;

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return [
            'scales' => [
                'y' => [
                    'ticks' => ['stepSize' => 1, 'precision' => 0],
                ],
            ],
        ];
    }

    protected function getData(): array
    {
        $agents = \App\Models\User::role(['agent', 'manager'])
            ->withCount(['assignedTickets as resolved_count' => function ($q) {
                $q->where('status', 'resolved')
                    ->whereMonth('updated_at', now()->month);
            }])
            ->get()
            ->filter(fn ($a) => $a->resolved_count > 0)
            ->sortByDesc('resolved_count')
            ->take(10);

        return [
            'labels' => $agents->pluck('name')->toArray(),
            'datasets' => [
                [
                    'label' => 'Resolved Tickets',
                    'data' => $agents->pluck('resolved_count')->toArray(),
                    'backgroundColor' => '#6366f1',
                ],
            ],
        ];
    }
}
