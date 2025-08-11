<?php

namespace App\Filament\Broker\Resources;

use App\Filament\Broker\Resources\QuestionnaireInstanceResource\Pages;
use App\Filament\Broker\Resources\QuestionnaireInstanceResource\RelationManagers;
use App\Models\Questionnaire;
use App\Models\QuestionnaireInstance;
use Filament\Forms;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Auth;

class QuestionnaireInstanceResource extends Resource
{
    protected static ?string $model = QuestionnaireInstance::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationGroup = 'Questionnaire';

    protected static ?int $navigationSort = 10;

    public static function getNavigationBadge(): ?string
    {
        // return static::getModel()::count();
        return (string) static::getEloquentQuery()->count();
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('external_id')
                    ->label('External ID')
                    ->required()
                    ->maxLength(100),
                // Gunakan template_id (bukan questionnaire_id)
                // dan kunci ke questionnaires.questionnaire_id sebagai value
                Select::make('template_id')
                    ->label('Template')
                    ->options(function () {
                        $q = Questionnaire::query();

                        if (Auth::user()?->hasRole('Broker')) {
                            $brokerId = Auth::user()->broker_id;
                            // hanya template yang di assign ke broker
                            $q->whereHas('brokers', fn($qq) => $qq->where('brokers.id', $brokerId));
                        }

                        // key = questionnaire_id (PK)
                        return $q->pluck('questionnaire_name', 'questionnaire_id');
                    })
                    ->searchable()
                    ->required(),
                TextInput::make('callback_url')
                    ->label('Callback URL')
                    ->default('https://questionnaire-v2.vercel.app/api/callback')
                    ->readOnly()
                    ->url()
                    ->required(),
                TextInput::make('redirect_url')
                    ->label('Redirect URL')
                    ->default('https://www.ciputralife.com/')
                    ->readOnly()
                    ->url()
                    ->required(),
                TextInput::make('phone_number')
                    ->label('Phone Number')
                    ->tel()
                    ->required(),

                // Helper field (bukan kolom DB): konversi ke expired_at saat create
                TextInput::make('expired_at')
                    ->label('Expired in (days)')
                    ->numeric()
                    ->minValue(1)->maxValue(30)
                    ->default(2)
                    ->required()
                    ->dehydrated(false),

                Select::make('type_send')
                    ->label('Send Via')
                    ->options([
                        'wa' => 'WhatsApp',
                        'sms' => 'SMS',
                        'email' => 'Email',
                    ])
                    ->default('wa')
                    ->required()
                    ->dehydrated(false), // bukan kolom DB
            ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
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
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make()
                    ->hidden(fn($record) => (bool) $record->is_answered),
                Tables\Actions\DeleteAction::make(),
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
        $user = Auth::user();

        if ($user?->hasRole('Broker') && $user->broker_id) {
            $query->where('broker_id', $user->broker_id);
        }

        return $query;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListQuestionnaireInstances::route('/'),
            'create' => Pages\CreateQuestionnaireInstance::route('/create'),
            'edit' => Pages\EditQuestionnaireInstance::route('/{record}/edit'),
        ];
    }
}
