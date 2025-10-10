<?php

namespace App\Filament\Broker\Resources;

use App\Filament\Broker\Resources\QuestionnaireInstanceResource\Pages;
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
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Throwable;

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

            Section::make('Create Questionnaire Broker')->schema([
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
                        ->options(
                            fn() => Questionnaire::query()
                                ->orderBy('questionnaire_id')
                                ->pluck('questionnaire_name', 'questionnaire_id')
                                ->toArray()
                        )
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
                        })
                        ->columnSpanFull(),

                    // Callback URL (validated)
                    TextInput::make('callback_url')
                        ->label('Callback URL')
                        ->default('https://backend-facinsurance.ciputralife.com/api/v1/callback/receive')
                        ->placeholder('https://backend-facinsurance.ciputralife.com/api/v1/callback/receive')
                        ->helperText('Endpoint yang akan menerima callback event (harus HTTPS).')
                        ->rules(['required', 'url'])
                        ->afterStateUpdated(function ($state) {
                            if (blank($state)) {
                                return;
                            }
                            $host = parse_url($state, PHP_URL_HOST);
                            $allowedHosts = [
                                'backend-facinsurance.ciputralife.com',
                                // tambahkan host lain jika memang perlu
                            ];
                            if (!$host || !in_array($host, $allowedHosts, true)) {
                                throw ValidationException::withMessages([
                                    'callback_url' => 'Domain callback tidak diizinkan. Gunakan backend-facinsurance.ciputralife.com',
                                ]);
                            }
                        })
                        ->dehydrateStateUsing(fn($state) => filled($state) ? trim($state) : null)
                        ->columnSpanFull(),

                    // Redirect URL
                    TextInput::make('redirect_url')
                        ->label('Redirect URL')
                        ->default('https://www.ciputralife.com/')
                        ->placeholder('https://www.ciputralife.com/')
                        ->rules(['required', 'url'])
                        ->dehydrateStateUsing(fn($state) => filled($state) ? trim($state) : null)
                        ->columnSpanFull(),

                    // Expired in days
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
                        ->rules([
                            'required',
                            'integer',
                            'min:1',
                            'max:' . self::MAX_DAYS,
                        ])
                        ->columnSpanFull(),

                    // Delivery options: pilih email atau whatsapp
                    Select::make('delivery_method')
                        ->label('Kirim via')
                        ->options([
                            'email' => 'Email',
                            'whatsapp' => 'WhatsApp',
                        ])
                        ->default('email')
                        ->required()
                        ->reactive()
                        ->afterStateUpdated(function ($state, Set $set) {
                            if ($state === 'email') {
                                // Reset WA-related fields
                                $set('contact_number', null);
                                $set('recipient_name', null);
                            } elseif ($state === 'whatsapp') {
                                // Reset email field
                                $set('email_to', null);
                            }
                        })
                        ->columnSpanFull(),

                    TextInput::make('email_to')
                        ->label('Email penerima')
                        ->email()
                        ->placeholder('nama@domain.com')
                        ->default(fn() => config('mail.to.address') ?: env('COMO_DEFAULT_TO', 'dimas.hartanto@ciputralife.com'))
                        ->required(fn($get) => $get('delivery_method') === 'email')
                        ->hidden(fn($get) => $get('delivery_method') !== 'email')
                        ->dehydrated(fn($get) => $get('delivery_method') === 'email')
                        ->columnSpanFull(),

                    TextInput::make('contact_number')
                        ->label('Nomor WhatsApp (format internasional, ex: 628123456789)')
                        ->placeholder('628123456789')
                        ->required(fn($get) => $get('delivery_method') === 'whatsapp')
                        ->hidden(fn($get) => $get('delivery_method') !== 'whatsapp')
                        ->reactive()
                        ->dehydrateStateUsing(function ($state) {
                            if (blank($state)) {
                                return null;
                            }
                            // Hanya ambil angka
                            $s = preg_replace('/[^0-9]/', '', (string) $state);
                            // Jika mulai dengan 0, ubah ke 62
                            if (str_starts_with($s, '0')) {
                                $s = '62' . substr($s, 1);
                            }
                            // Jika tidak diawali 62, tambahkan 62
                            if (!str_starts_with($s, '62')) {
                                $s = '62' . $s;
                            }
                            return $s;
                        })
                        ->dehydrated(fn($get) => $get('delivery_method') === 'whatsapp')
                        ->columnSpanFull(),

                    TextInput::make('recipient_name')
                        ->label('Nama penerima (opsional)')
                        ->nullable()
                        ->hidden(fn($get) => $get('delivery_method') !== 'whatsapp')
                        ->dehydrated(fn($get) => $get('delivery_method') === 'whatsapp')
                        ->columnSpanFull(),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            // set default sort supaya UI menampilkan data terbaru dulu
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(function (Builder $query) {
                $brokerId = Auth::guard('broker')->id();
                $query->where('broker_id', $brokerId)
                    ->with([
                        'brokerQuestionnaire' => fn($q) => $q->where('broker_id', $brokerId),
                    ])
                    // pastikan ordering: newest first
                    ->orderBy('created_at', 'desc');
            })
            ->columns([
                TextColumn::make('id')->label('No')->sortable(),
                TextColumn::make('qnr_id')->label('QNR ID')
                    ->badge()
                    ->colors(['primary' => 'primary'])
                    ->searchable(),
                TextColumn::make('brokerQuestionnaire.questionnaire_url')
                    ->label('URL')
                    ->url(fn($record) => $record->brokerQuestionnaire?->questionnaire_url, true)
                    ->copyable()
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('status')
                    ->label('Status')
                    ->getStateUsing(fn(QuestionnaireInstance $record) => $record->status)
                    ->badge()
                    ->colors([
                        'success' => 'answered',
                        'warning' => 'pending',
                        'danger' => 'expired',
                    ])
                    ->sortable()
                    ->searchable(),
                TextColumn::make('created_at')->label('Created At')->dateTime('d M Y H:i:s', 'Asia/Jakarta'),
                TextColumn::make('expired_at')->label('Expired At')->dateTime('d M Y H:i:s', 'Asia/Jakarta'),
                TextColumn::make('template_id')->label('Template id'),
                TextColumn::make('external_id')->label('External id'),
                TextColumn::make('questionnaire_name')->label('Questionnaire name'),
                TextColumn::make('is_answered')->label('Is answered'),
            ])
            ->filters([
                SelectFilter::make('status')->options([
                    'pending' => 'Pending',
                    'answered' => 'Answered',
                    'expired' => 'Expired',
                ]),
                TernaryFilter::make('is_answered')->label('Answered'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),

                // Reissue action
                Tables\Actions\Action::make('reissue')
                    ->label('Reissue')
                    ->icon('heroicon-o-arrow-path') // atau heroicon-o-refresh
                    ->color('secondary')
                    ->modalHeading('Reissue Questionnaire')
                    ->form([
                        TextInput::make('days_valid')
                            ->label('Masa berlaku (hari)')
                            ->numeric()
                            ->min(1)
                            ->max(self::MAX_DAYS)
                            ->default(7)
                            ->required(),
                        Toggle::make('copy_answers')
                            ->label('Copy answers (salin jawaban sebelumnya)')
                            ->default(false),
                        Hidden::make('qnr_id')
                            ->default(fn($record) => $record->qnr_id),
                    ])
                    ->action(function (QuestionnaireInstance $record, array $data) {
                        $days = (int) ($data['days_valid'] ?? 7);
                        $copy = !empty($data['copy_answers']);

                        /** @var BrokerQuestionnaireApiCaller $caller */
                        $caller = app(BrokerQuestionnaireApiCaller::class);

                        try {
                            // Asumsi: method reissue($qnrId, $days, $copyAnswers) ada.
                            // Jika berbeda, ganti sesuai signature service kamu.
                            $response = $caller->reissue($record->qnr_id, $days, $copy);

                            // Jika response berisi data instance baru, kamu bisa menyimpan ke DB.
                            // Contoh asumsi: $response['qnr_id'], $response['expired_at'], dsb.
                            // Jika service tidak mengembalikan data, hanya tampilkan notifikasi.
                            Notification::make()
                                ->success()
                                ->title('Reissue dikirim')
                                ->body('Permintaan reissue berhasil dikirim ke backend.')
                                ->send();

                            // Refresh halaman / table (Filament biasanya otomatis refresh,
                            // tapi kita pastikan record terbarui)
                            return redirect(request()->header('Referer') ?? url()->current());
                        } catch (Throwable $e) {
                            Notification::make()
                                ->danger()
                                ->title('Reissue gagal')
                                ->body('Error: ' . $e->getMessage())
                                ->send();

                            // Lempar exception supaya filament menampilkan error jika perlu
                            throw $e;
                        }
                    })
                    ->visible(fn(QuestionnaireInstance $record) => $record->status === 'expired'),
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
            // add relation managers here if needed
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
