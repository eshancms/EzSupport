<?php

namespace App\Filament\Admin\Resources\TicketResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class TicketRepliesRelationManager extends RelationManager
{
    protected static string $relationship = 'replies';

    protected static ?string $title = 'Conversation (Replies)';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Author'),
                Tables\Columns\TextColumn::make('content')
                    ->limit(150)
                    ->wrap(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Sent')
                    ->dateTime(),
            ])
            ->defaultSort('created_at', 'asc');
    }
}
