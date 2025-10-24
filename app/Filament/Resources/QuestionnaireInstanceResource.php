<?php

namespace App\Filament\Resources;

use App\Filament\Resources\QuestionnaireInstanceResource\Pages;
use App\Filament\Resources\QuestionnaireInstanceResource\RelationManagers;
use App\Models\QuestionnaireInstance;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class QuestionnaireInstanceResource extends Resource
{
    protected static ?string $model = QuestionnaireInstance::class;
    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';
    protected static ?string $navigationGroup = 'Questionnaire';
    protected static ?int $navigationSort = 10;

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
                TextColumn::make('qnr_id')->searchable()->label('QNR ID'),
                TextColumn::make('template_id'),
                TextColumn::make('external_id'),
                TextColumn::make('broker_id'),
                TextColumn::make('questionnaire_name'),
                TextColumn::make('questionnaire_description'),
                TextColumn::make('is_answered'),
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
            'index' => Pages\ListQuestionnaireInstances::route('/'),
            'create' => Pages\CreateQuestionnaireInstance::route('/create'),
            'edit' => Pages\EditQuestionnaireInstance::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        $user = auth()->user();

        // Broker hanya bisa melihat questionnaire miliknya sendiri
        if ($user && $user->hasRole('broker')) {
            $query->where('broker_id', $user->id);
        }

        return $query;
    }
}
/* The line `// return static::getModel()::count();` is a commented-out line of code in the
`getNavigationBadge` method of the `QuestionnaireInstanceResource` class. */
