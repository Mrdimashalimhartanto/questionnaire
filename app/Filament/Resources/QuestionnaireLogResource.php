<?php

namespace App\Filament\Resources;

use App\Filament\Clusters\Questionnaire;
use App\Filament\Resources\QuestionnaireLogResource\Pages;
use App\Filament\Resources\QuestionnaireLogResource\RelationManagers;
use App\Models\QuestionnaireLog;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class QuestionnaireLogResource extends Resource
{
    protected static ?string $model = QuestionnaireLog::class;

    protected static ?string $navigationIcon = 'heroicon-m-cog';

    protected static ?string $cluster = Questionnaire::class;

    // protected static ?string $navigationGroup = 'Questionnaire';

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
                TextColumn::make('questionnaire_id')->label('Template Code'),
                TextColumn::make('action'),
                TextColumn::make('new_data'),
                TextColumn::make('user_id'),
                TextColumn::make('created_at')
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
            'index' => Pages\ListQuestionnaireLogs::route('/'),
            'create' => Pages\CreateQuestionnaireLog::route('/create'),
            'edit' => Pages\EditQuestionnaireLog::route('/{record}/edit'),
        ];
    }
}
