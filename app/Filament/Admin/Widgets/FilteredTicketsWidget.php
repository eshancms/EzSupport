<?php

namespace App\Filament\Admin\Widgets;

use App\Models\Ticket;
use Filament\Actions\Action;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;

class FilteredTicketsWidget extends TableWidget
{
    protected static ?int $sort = 8;

    protected int|string|array $columnSpan = 'full';

    public string $ticketFilter = 'unassigned';

    #[On('ticket-filter')]
    public function applyFilter(string $filter): void
    {
        $this->ticketFilter = $filter;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query($this->getFilteredQuery())
            ->heading($this->getTableHeading())
            ->columns([
                Tables\Columns\TextColumn::make('id')->sortable(),
                Tables\Columns\TextColumn::make('title')->limit(60)->searchable(),
                Tables\Columns\TextColumn::make('customer.name'),
                Tables\Columns\TextColumn::make('department.name')->placeholder('—'),
                Tables\Columns\TextColumn::make('priority')->badge(),
                Tables\Columns\TextColumn::make('status')->badge(),
                Tables\Columns\TextColumn::make('due_date')->dateTime()->label('Due'),
                Tables\Columns\TextColumn::make('created_at')->dateTime()->label('Submitted'),
            ])
            ->actions([
                Action::make('view')
                    ->url(fn (Ticket $record) => \App\Filament\Admin\Resources\TicketResource::getUrl('edit', ['record' => $record]))
                    ->icon('heroicon-o-eye'),
            ])
            ->defaultSort('created_at', 'desc');
    }

    private function getFilteredQuery(): Builder
    {
        return match ($this->ticketFilter) {
            'open' => Ticket::visibleTo(auth()->user())
                ->whereNotIn('status', ['resolved', 'closed'])
                ->latest(),
            'resolved_today' => Ticket::visibleTo(auth()->user())
                ->where('status', 'resolved')
                ->whereDate('updated_at', today())
                ->latest('updated_at'),
            'urgent' => Ticket::visibleTo(auth()->user())
                ->where('priority', 'urgent')
                ->whereNotIn('status', ['resolved', 'closed'])
                ->latest(),
            'overdue' => Ticket::visibleTo(auth()->user())
                ->whereNotIn('status', ['resolved', 'closed'])
                ->whereNotNull('due_date')
                ->where('due_date', '<', now())
                ->latest(),
            'due_soon' => Ticket::visibleTo(auth()->user())
                ->whereNotIn('status', ['resolved', 'closed'])
                ->whereNotNull('due_date')
                ->whereBetween('due_date', [now(), now()->addHours(12)])
                ->latest(),
            default => Ticket::whereNull('department_id')->latest(),
        };
    }

    protected function getTableHeading(): string
    {
        return match ($this->ticketFilter) {
            'open' => 'Open Tickets',
            'resolved_today' => 'Resolved Today',
            'urgent' => 'Urgent Tickets',
            'overdue' => 'Overdue Tickets',
            'due_soon' => 'Tickets Due Soon',
            default => 'Unassigned Tickets',
        };
    }
}
