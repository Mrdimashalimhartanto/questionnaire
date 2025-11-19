<?php

namespace App\Filament\Resources;

use App\Filament\Resources\QuestionnaireAnswerResource\Pages;
use App\Filament\Resources\QuestionnaireAnswerResource\RelationManagers;
use App\Models\QuestionnaireAnswer;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class QuestionnaireAnswerResource extends Resource
{
    protected static ?string $model = QuestionnaireAnswer::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationGroup = 'Questionnaire';

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                //
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('qnr_id')->label('QNR ID'),
                TextColumn::make('questionnaire_id'),
                TextColumn::make('answers_json')->label('Answers Json')->sortable()->searchable(),
                // TextColumn::make('answers_json')
                //     ->label('Answers')
                //     ->html()
                //     ->formatStateUsing(fn($state) => "<pre class='whitespace-pre-wrap'>" . e(json_encode(json_decode($state, true), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) . "</pre>")
                //     ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListQuestionnaireAnswers::route('/'),
            'create' => Pages\CreateQuestionnaireAnswer::route('/create'),
            'edit' => Pages\EditQuestionnaireAnswer::route('/{record}/edit'),
        ];
    }
}
