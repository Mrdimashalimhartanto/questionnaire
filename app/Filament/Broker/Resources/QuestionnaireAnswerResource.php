<?php

namespace App\Filament\Broker\Resources;

use App\Filament\Broker\Resources\QuestionnaireAnswerResource\Pages;
use App\Filament\Broker\Resources\QuestionnaireAnswerResource\RelationManagers;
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

    protected static ?string $navigationIcon = 'heroicon-c-document-check';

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
                TextColumn::make('qnr_id'),
                TextColumn::make('questionnaire_id'),
                TextColumn::make('answers_json'),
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
