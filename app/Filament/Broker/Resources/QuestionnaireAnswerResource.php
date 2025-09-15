<?php

namespace App\Filament\Broker\Resources;

use App\Filament\Broker\Resources\QuestionnaireAnswerResource\Pages;
use App\Filament\Broker\Resources\QuestionnaireAnswerResource\RelationManagers;
use App\Models\Broker;
use App\Models\QuestionnaireAnswer;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Auth;

class QuestionnaireAnswerResource extends Resource
{
    protected static ?string $model = QuestionnaireAnswer::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getEloquentQuery()->count();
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
                TextColumn::make('id')->label('ID')->sortable()->searchable(),
                TextColumn::make('qnr_id')->label('QNR ID')->sortable()->searchable(),
                TextColumn::make('answers_json')->label('Answers Json')->sortable()->searchable(),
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

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        $user = Filament::auth()->user();
        if ($user instanceof Broker) {
            $query->whereHas('instance', fn(Builder $q) => $q->where('broker_id', $user->id));
        }

        return $query;
    }

    public static function shouldRegisterNavigation(): bool
    {
        return true;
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
