<?php

namespace App\Filament\Admin\Widgets;

use App\Models\Ticket;
use Filament\Widgets\ChartWidget;

class TicketsByDepartmentChart extends ChartWidget
{
    protected ?string $heading = 'Open Tickets by Department';

    protected static ?int $sort = 2;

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
        $depts = \App\Models\Department::withCount(['tickets as open_count' => function ($q) {
            $q->whereNotIn('status', ['resolved', 'closed']);
        }])->get();

        return [
            'labels' => $depts->pluck('name')->toArray(),
            'datasets' => [
                [
                    'label' => 'Open Tickets',
                    'data' => $depts->pluck('open_count')->toArray(),
                    'backgroundColor' => '#3b82f6',
                ],
            ],
        ];
    }
}
