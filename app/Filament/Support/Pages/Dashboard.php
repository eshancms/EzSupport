<?php

namespace App\Filament\Support\Pages;

use App\Filament\Support\Widgets\MyTicketsWidget;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'My Support';

    public function getWidgets(): array
    {
        return [
            MyTicketsWidget::class,
        ];
    }
}
