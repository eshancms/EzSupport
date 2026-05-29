<?php

namespace App\Filament\Admin\Resources;

use App\Enums\TicketStatus;
use App\Enums\Priority;
use App\Filament\Admin\Resources\TicketResource\Pages;
use App\Filament\Admin\Resources\TicketResource\RelationManagers;
use App\Models\Ticket;
use App\Models\User;
use Filament\Forms\Components;
use Filament\Schemas\Components\Section;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use BackedEnum;
use Filament\Actions\EditAction;

class TicketResource extends Resource
{
    protected static ?string $model = Ticket::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-lifebuoy';

    protected static ?string $navigationLabel = 'Tickets';

    protected static ?string $modelLabel = 'Ticket';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->visibleTo(auth()->user());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Ticket Details')
                    ->schema([
                        Components\TextInput::make('title')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Components\RichEditor::make('description')
                            ->columnSpanFull(),
                        Components\Select::make('customer_id')
                            ->relationship('customer', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->label('Customer'),
                        Components\Select::make('status')
                            ->options(TicketStatus::class)
                            ->required(),
                        Components\Select::make('priority')
                            ->options(Priority::class)
                            ->required(),
                        Components\Select::make('department_id')
                            ->relationship('department', 'name')
                            ->options(fn () => \App\Models\Department::active()->pluck('name', 'id'))
                            ->nullable()
                            ->label('Department'),
                        Components\Select::make('assigned_to')
                            ->label('Assigned Agent')
                            ->options(function (?Ticket $record) {
                                if (!$record || !$record->department_id) {
                                    return [];
                                }
                                return User::where('department_id', $record->department_id)
                                    ->role(['agent', 'manager'])
                                    ->pluck('name', 'id');
                            })
                            ->searchable()
                            ->nullable(),
                        Components\Select::make('category_id')
                            ->relationship('category', 'name')
                            ->nullable()
                            ->label('Category'),
                        Components\Select::make('subcategory_id')
                            ->relationship('subcategory', 'name')
                            ->nullable()
                            ->label('Subcategory'),
                        Components\DateTimePicker::make('due_date')
                            ->nullable(),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->sortable(),
                Tables\Columns\TextColumn::make('title')
                    ->searchable()
                    ->limit(50),
                Tables\Columns\TextColumn::make('customer.name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (TicketStatus $state) => match ($state) {
                        TicketStatus::Submitted => 'gray',
                        TicketStatus::Open => 'warning',
                        TicketStatus::InProgress => 'info',
                        TicketStatus::Resolved => 'success',
                        TicketStatus::Closed => 'danger',
                    }),
                Tables\Columns\TextColumn::make('priority')
                    ->badge()
                    ->color(fn (Priority $state) => match ($state) {
                        Priority::Low => 'gray',
                        Priority::Medium => 'info',
                        Priority::High => 'warning',
                        Priority::Urgent => 'danger',
                    }),
                Tables\Columns\TextColumn::make('department.name')
                    ->placeholder('Unassigned'),
                Tables\Columns\TextColumn::make('assignee.name')
                    ->label('Agent')
                    ->placeholder('Unassigned'),
                Tables\Columns\TextColumn::make('due_date')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options(TicketStatus::class),
                Tables\Filters\SelectFilter::make('priority')
                    ->options(Priority::class),
                Tables\Filters\SelectFilter::make('department_id')
                    ->label('Department')
                    ->relationship('department', 'name'),
                Tables\Filters\SelectFilter::make('assigned_to')
                    ->label('Agent')
                    ->relationship('assignee', 'name'),
            ])
            ->actions([
                EditAction::make(),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\TransferHistoryRelationManager::class,
            RelationManagers\TicketNotesRelationManager::class,
            RelationManagers\TicketRepliesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTickets::route('/'),
            'create' => Pages\CreateTicket::route('/create'),
            'edit' => Pages\EditTicket::route('/{record}/edit'),
        ];
    }
}
