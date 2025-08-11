<?php

namespace App\Filament\Widgets;

use App\Models\Broker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class BrokerTableWidget extends BaseWidget
{
    protected int|string|array $columnSpan = 'full';
    protected static ?string $heading = 'Broker';
    protected static ?int $sort = 5;

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Broker::query()
            )
            ->columns([
                TextColumn::make('broker_id')->searchable(),
                TextColumn::make('broker_name')
                    ->badge()
                    ->colors([
                        'primary' => 'primary'
                    ])
                    ->searchable(),
                TextColumn::make('api_key')
                    ->badge()
                    ->colors([
                        'danger' => 'rejected'
                    ])
                    ->copyable(),
                TextColumn::make('secret_key')
                    ->badge()
                    ->colors([
                        'danger' => 'rejected'
                    ])
                    ->copyable(),
            ]);
    }
}
