<?php

namespace App\Filament\Broker\Widgets;

use App\Models\Broker as ModelsBroker;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Support\Facades\Auth;

class Broker extends BaseWidget
{
    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 2;

    public function table(Table $table): Table
    {
        return $table
            ->query(
                ModelsBroker::query()
                    ->where('id', Auth::guard('broker')->id()) // Filter by the authenticated broker user
            )
            ->columns([
                TextColumn::make('broker_id')->searchable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('broker_name')
                    ->badge()
                    ->colors([
                        'primary' => 'primary'
                    ])
                    ->searchable(),
            ]);
    }
}
