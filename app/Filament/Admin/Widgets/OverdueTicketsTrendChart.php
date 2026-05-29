<?php

namespace App\Filament\Admin\Widgets;

use App\Models\Ticket;
use Filament\Widgets\ChartWidget;

class OverdueTicketsTrendChart extends ChartWidget
{
    protected ?string $heading = 'Overdue & Due Soon Tickets';

    protected static ?int $sort = 6;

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

        $overdue = $query->clone()
            ->whereNotIn('status', ['resolved', 'closed'])
            ->whereNotNull('due_date')
            ->where('due_date', '<', now())
            ->count();

        $dueSoon = $query->clone()
            ->whereNotIn('status', ['resolved', 'closed'])
            ->whereNotNull('due_date')
            ->whereBetween('due_date', [now(), now()->addHours(12)])
            ->count();

        return [
            'labels' => ['Overdue', 'Due Soon (12h)'],
            'datasets' => [
                [
                    'label' => 'Tickets',
                    'data' => [$overdue, $dueSoon],
                    'backgroundColor' => ['#ef4444', '#f59e0b'],
                ],
            ],
        ];
    }
}
