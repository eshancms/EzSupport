<?php

namespace App\Filament\Admin\Resources\TicketResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class TransferHistoryRelationManager extends RelationManager
{
    protected static string $relationship = 'transfers';

    protected static ?string $title = 'Department Transfer History';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('fromDepartment.name')
                    ->label('From')
                    ->placeholder('None (Initial Assignment)'),
                Tables\Columns\TextColumn::make('toDepartment.name')
                    ->label('To'),
                Tables\Columns\TextColumn::make('transferredBy.name')
                    ->label('Transferred By'),
                Tables\Columns\TextColumn::make('reason')
                    ->limit(80),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Date')
                    ->dateTime(),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
