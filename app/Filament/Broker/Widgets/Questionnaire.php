<?php

namespace App\Filament\Broker\Widgets;

use App\Models\QuestionnaireInstance;
use Filament\Tables;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class Questionnaire extends BaseWidget
{
    protected int|string|array $columnSpan = 'full';
    protected static ?int $sort = 3;

    public function table(Table $table): Table
    {
        return $table
            ->query(
                QuestionnaireInstance::query()
            )
            ->columns([
                TextColumn::make('qnr_id')->label('QNR ID')->searchable()->copyable(),
                TextColumn::make('template_id')->label('Template ID')->badge()->sortable(),
                TextColumn::make('external_id')->searchable(),
                TextColumn::make('questionnaire_name')->limit(40)->toggleable(),
                IconColumn::make('is_answered')->boolean()->label('Answered'),
                TextColumn::make('status')->badge()->sortable(),
                TextColumn::make('expired_at')->dateTime('Y-m-d H:i')->sortable(),
                TextColumn::make('created_at')->since(),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'pending' => 'Pending',
                    'active' => 'Active',
                    'cancel' => 'Cancel',
                    'lapse' => 'Lapse',
                    'maturity' => 'Maturity',
                    'reinstate' => 'Reinstate',
                    'surrender' => 'Surrender',
                    'death' => 'Death'
                ]),
                TernaryFilter::make('is_answered')->label('Answered')
            ]);
    }
}
