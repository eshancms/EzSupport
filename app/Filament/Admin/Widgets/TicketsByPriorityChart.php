<?php

namespace App\Filament\Admin\Widgets;

use App\Models\Ticket;
use Filament\Widgets\ChartWidget;

class TicketsByPriorityChart extends ChartWidget
{
    protected ?string $heading = 'Tickets by Priority';

    protected static ?int $sort = 3;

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
        $query = Ticket::visibleTo(auth()->user());

        return [
            'labels' => ['Low', 'Medium', 'High', 'Urgent'],
            'datasets' => [
                [
                    'label' => 'Tickets',
                    'data' => [
                        $query->clone()->where('priority', 'low')->count(),
                        $query->clone()->where('priority', 'medium')->count(),
                        $query->clone()->where('priority', 'high')->count(),
                        $query->clone()->where('priority', 'urgent')->count(),
                    ],
                    'backgroundColor' => ['#9ca3af', '#3b82f6', '#f59e0b', '#ef4444'],
                ],
            ],
        ];
    }
}
