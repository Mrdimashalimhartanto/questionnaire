<?php

namespace App\Filament\Widgets;

use App\Models\Questionnaire;
use Filament\Tables;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class QuestionnaireWidget extends BaseWidget
{
    protected int|string|array $columnSpan = 'full';
    protected static ?int $sort = 5;
    public function table(Table $table): Table
    {
        return $table
            ->query(
                Questionnaire::query()
            )
            ->columns([
                TextColumn::make('questionnaire_id')
                    ->searchable()
                    ->label('Quest Template Code'),
                TextColumn::make('questionnaire_name'),
                // TextColumn::make('author'),
                // TextColumn::make('questionnaire_description'),
                IconColumn::make('is_created')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('danger')
                    ->label('Terverifikasi'),
            ]);
    }
}
