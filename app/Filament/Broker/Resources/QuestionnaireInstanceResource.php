<?php

namespace App\Filament\Broker\Resources;

use App\Filament\Broker\Resources\QuestionnaireInstanceResource\Pages;
use App\Filament\Broker\Resources\QuestionnaireInstanceResource\RelationManagers;
use App\Models\Questionnaire;
use App\Models\QuestionnaireInstance;
use App\Services\BrokerQuestionnaireApiCaller;
use Filament\Forms;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Form;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class QuestionnaireInstanceResource extends Resource
{
    protected static ?string $model = QuestionnaireInstance::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected const MAX_DAYS = 365;

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getEloquentQuery()->count();
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Hidden::make('broker_id')
                ->default(fn() => Auth::guard('broker')->id())
                ->required(),

            Hidden::make('questionnaire_json')
                ->dehydrateStateUsing(fn($state) => $state)
                ->required(),

            Section::make('Create Questionnaire Broker')
                ->schema([
                    Grid::make(2)->schema([
                        TextInput::make('external_id')
                            ->label('External ID')
                            ->default(fn() => 'EXT-' . now()->format('YmdHis'))
                            ->required()
                            ->maxLength(100),

                        TextInput::make('questionnaire_name')
                            ->label('Questionnaire Name')
                            ->required()
                            ->maxLength(400),

                        Textarea::make('questionnaire_description')
                            ->label('Questionnaire Description')
                            ->required()
                            ->maxLength(400)
                            ->columnSpanFull(),

                        Select::make('template_id')
                            ->label('Template (template_id)')
                            ->options(fn() => Questionnaire::query()
                                ->orderBy('questionnaire_id')
                                ->pluck('questionnaire_name', 'questionnaire_id')
                                ->toArray())
                            ->searchable()
                            ->preload()
                            ->required()
                            ->live()
                            ->afterStateUpdated(function ($state, Set $set) {
                                $tpl = Questionnaire::where('questionnaire_id', $state)->first();
                                $set('questionnaire_name', $tpl?->questionnaire_name);
                                $set('questionnaire_description', $tpl?->questionnaire_description);
                                if ($tpl?->questionnaire_json) {
                                    $decoded = is_array($tpl->questionnaire_json)
                                        ? $tpl->questionnaire_json
                                        : json_decode((string) $tpl->questionnaire_json, true);
                                    $set('questionnaire_json', $decoded ?: null);
                                } else {
                                    $set('questionnaire_json', null);
                                }
                            }),

                        TextInput::make('callback_url')
                            ->label('Callback URL')
                            ->default('https://backend-facinsurance.test/api/v1/callbacks')
                            ->rules(['nullable', 'url'])
                            ->dehydrateStateUsing(fn($state) => filled($state) ? trim($state) : null)
                            ->required()
                            ->columnSpanFull(),

                        TextInput::make('redirect_url')
                            ->label('Redirect URL')
                            ->default('https://www.ciputralife.com/')
                            ->rule('url')
                            ->required()
                            ->columnSpanFull(),


                        TextInput::make('expired_in_days')
                            ->label('Masa berlaku (hari)')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(self::MAX_DAYS)
                            ->required()
                            ->helperText('Isi antara 1–' . self::MAX_DAYS . ' hari')
                            ->validationAttribute('Masa berlaku (hari)')
                            ->dehydrateStateUsing(fn($state) => $state === '' || $state === null ? null : (int) $state)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function ($state) {
                                if ($state === '' || $state === null) {
                                    return;
                                }

                                $value = (int) $state;

                                if ($value < 1) {
                                    throw ValidationException::withMessages([
                                        'expired_in_days' => 'Masa berlaku (hari) minimal 1.',
                                    ]);
                                }

                                if ($value > self::MAX_DAYS) {
                                    throw ValidationException::withMessages([
                                        'expired_in_days' => 'Masa berlaku (hari) maksimal ' . self::MAX_DAYS . ' hari.',
                                    ]);
                                }
                            })
                            // backup rules server-side
                            ->rules([
                                'required',
                                'integer',
                                'min:1',
                                'max:' . self::MAX_DAYS,
                            ]),

                        TextInput::make('email_to')
                            ->email()
                            ->required()
                            ->default(fn() => config('mail.to.address') ?: env('COMO_DEFAULT_TO', 'dimas.hartanto@ciputralife.com'))
                            ->placeholder('nama@domain.com')
                            ->columnSpanFull(),

                        Toggle::make('send_email')
                            ->label('Kirim email berisi link questionnaire')
                            ->default(true),
                    ]),

                    Grid::make(2)->schema([
                        TextInput::make('api_key')
                            ->label('API Key (aktif)')
                            ->default(fn() => Auth::guard('broker')->user()?->api_key)
                            ->disabled()
                            ->dehydrated(false),

                        TextInput::make('secret_key')
                            ->label('Secret Key (aktif)')
                            ->default(fn() => Auth::guard('broker')->user()?->secret_key)
                            ->disabled()
                            ->dehydrated(false),
                    ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query) {
                $brokerId = Auth::guard('broker')->id();

                $query->where('broker_id', $brokerId)
                    ->with([
                        'brokerQuestionnaire' => fn($q) => $q->where('broker_id', $brokerId),
                    ]);
            })
            ->columns([
                TextColumn::make('id')->label('No')->sortable(),
                TextColumn::make('broker_id')
                    ->badge()
                    ->colors([
                        'primary' => 'primary'
                    ])
                    ->label('Broker id'),
                TextColumn::make('qnr_id')->label('QNR ID')
                    ->badge()
                    ->colors([
                        'primary' => 'primary'
                    ])
                    ->searchable(),

                // ambil URL dari relasi broker_questionnaires
                TextColumn::make('brokerQuestionnaire.questionnaire_url')
                    ->label('URL')
                    // Teks yang ditampilkan dipendekkan
                    ->formatStateUsing(function (?string $state) {
                        if (blank($state)) {
                            return '-';
                        }

                        $host = parse_url($state, PHP_URL_HOST) ?? '';
                        $path = rtrim(parse_url($state, PHP_URL_PATH) ?? '', '/');
                        // Ambil segmen terakhir (kode unik di akhir URL)
                        $last = Str::afterLast($path, '/');

                        // Contoh tampilan: questionnaire-facinsurance.ciputralife.com/q/S99qCimvb9…
                        return sprintf('%s/q/%s', $host, Str::limit($last, 10, '…'));
                    })
                    // Tooltip tetap full URL saat hover
                    ->tooltip(fn(?string $state) => $state)
                    // Klik tetap buka full URL (tab baru)
                    ->url(fn($record) => $record->brokerQuestionnaire?->questionnaire_url, true)
                    // Tombol copy menyalin full URL (bukan yang sudah dipendekkan)
                    ->copyable()
                    ->copyableState(fn($record) => $record->brokerQuestionnaire?->questionnaire_url)
                    ->placeholder('-'),

                TextColumn::make('template_id')->label('Template id'),
                TextColumn::make('external_id')->label('External id'),
                TextColumn::make('questionnaire_name')->label('Questionnaire name'),
                TextColumn::make('is_answered')->label('Is answered'),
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

        $user = Auth::user();
        if ($user instanceof \App\Models\Broker) {
            // pastikan kolom foreign key di tabel benar
            $query->where('broker_id', $user->id);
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
