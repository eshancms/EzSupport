<?php

namespace App\Filament\Support\Resources;

use App\Enums\TicketStatus;
use App\Enums\Priority;
use App\Filament\Support\Resources\TicketResource\Pages;
use App\Models\Ticket;
use Filament\Forms\Components;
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

    protected static ?string $navigationLabel = 'My Tickets';

    protected static ?string $label = 'Ticket';

    protected static ?string $pluralLabel = 'Tickets';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('customer_id', auth()->id());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Components\TextInput::make('title')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
                Components\RichEditor::make('description')
                    ->columnSpanFull(),
                Components\Select::make('status')
                    ->options(TicketStatus::class)
                    ->disabled()
                    ->visible(fn ($record) => $record !== null),
                Components\Select::make('priority')
                    ->options(Priority::class)
                    ->default('medium')
                    ->disabled()
                    ->visible(fn ($record) => $record !== null),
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
                    ->limit(60),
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
                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Last Updated')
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
            ])
            ->actions([
                EditAction::make(),
            ])
            ->defaultSort('updated_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [];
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
