<?php

namespace App\Filament\Admin\Widgets;

use App\Models\Ticket;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Collection;

class TicketsByStatusChart extends ChartWidget
{
    protected ?string $heading = 'Tickets by Status';

    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 4;

    protected function getType(): string
    {
        return 'doughnut';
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
        $statuses = ['submitted', 'open', 'in_progress', 'resolved', 'closed'];

        $data = [];
        foreach ($statuses as $status) {
            $data[] = $query->clone()->where('status', $status)->count();
        }

        return [
            'labels' => ['Submitted', 'Open', 'In Progress', 'Resolved', 'Closed'],
            'datasets' => [
                [
                    'label' => 'Tickets',
                    'data' => $data,
                    'backgroundColor' => ['#9ca3af', '#f59e0b', '#3b82f6', '#10b981', '#ef4444'],
                ],
            ],
        ];
    }
}
