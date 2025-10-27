<?php

namespace App\Filament\Broker\Resources;

use App\Filament\Broker\Resources\QuestionnaireResource\Pages;
use App\Filament\Broker\Resources\QuestionnaireResource\RelationManagers;
use App\Models\Questionnaire;
use Filament\Tables\Actions\Action;
use Filament\Forms;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Wizard;
use Filament\Forms\Components\Wizard\Step;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Illuminate\Support\Str;

class QuestionnaireResource extends Resource
{
    protected static ?string $model = Questionnaire::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function getNavigationBadge(): ?string
    {
        if (auth('broker')->check()) {
            return static::getModel()::where('broker_id', auth('broker')->id())->count();
        }

        return static::getModel()::count();
    }


    public static function form(Form $form): Form
    {
        return $form->schema([
            Wizard::make([
                Step::make('Questionnaire Details')
                    ->icon('heroicon-s-book-open')
                    ->description('Fill in the details below')
                    ->schema([
                        TextInput::make('questionnaire_name')
                            ->label('Questionnaire Name')
                            ->required()
                            ->placeholder('Enter questionnaire name')
                            ->maxLength(1000),

                        TextInput::make('questionnaire_description')
                            ->label('Questionnaire Description')
                            ->required()
                            ->placeholder('Enter questionnaire description')
                            ->maxLength(1000),
                    ]),

                Step::make('Add Data Questions')
                    ->icon('heroicon-s-book-open')
                    ->description('Fill in the details below')
                    ->schema([
                        Section::make('Add Data Questions')
                            ->description('Please fill in the data below')
                            ->schema([
                                Repeater::make('questionnaire_json')
                                    ->label('Question List')
                                    ->schema([
                                        TextInput::make('question_desc')
                                            ->label('Question')
                                            ->required()
                                            ->placeholder('Enter question text')
                                            ->maxLength(1000),

                                        Select::make('question_type')
                                            ->label('Question Type')
                                            ->options([
                                                1 => 'Simple Text',
                                                2 => 'Format Date',
                                                3 => 'Single Choice',
                                                4 => 'Multiple Choice',
                                                5 => 'Yes or No with other question',
                                                6 => 'Question type with child question',
                                                7 => 'Yes or No question with nested questionnaire',
                                                8 => 'Upload KTP',
                                            ])
                                            ->placeholder('Select an Option')
                                            ->preload()
                                            ->required()
                                            ->reactive()
                                            ->native(false)
                                            ->dehydrated(),

                                        // ---- Type 1: Simple Text (preview only)
                                        TextInput::make('simple_text')
                                            ->label('Answer')
                                            ->placeholder('Simple text answer')
                                            ->visible(fn($get) => (int) $get('question_type') === 1)
                                            ->disabled()
                                            ->rules(['nullable'])
                                            ->dehydrated(fn(Get $get) => (int) $get('question_type') === 1),

                                        // ---- Type 2: Format Date (preview only)
                                        DatePicker::make('format_date')
                                            ->label('Select Date')
                                            ->placeholder('yyyy-MM-dd')
                                            ->visible(fn($get) => (int) $get('question_type') === 2)
                                            ->disabled()
                                            ->rules(['nullable'])
                                            ->dehydrated(fn(Get $get) => (int) $get('question_type') === 2),

                                        // ---- Type 3: Single Choice
                                        Repeater::make('single_choice_options')
                                            ->label('Single Choice Options')
                                            ->schema([
                                                TextInput::make('option_text')
                                                    ->label('Option')
                                                    ->required()
                                                    ->maxLength(1000),
                                            ])
                                            ->visible(fn($get) => (int) $get('question_type') === 3)
                                            ->minItems(2)
                                            ->rules(fn($get) => (int) $get('question_type') === 3 ? ['array', 'min:2'] : ['nullable'])
                                            ->dehydrated(fn(Get $get) => (int) $get('question_type') === 3),


                                        // ---- Type 4: Multiple Choice
                                        Repeater::make('multiple_choice_options')
                                            ->label('Multiple Choice Options')
                                            ->schema([
                                                TextInput::make('option_text')
                                                    ->label('Option')
                                                    ->required()
                                                    ->maxLength(1000),
                                            ])
                                            ->visible(fn($get) => (int) $get('question_type') === 4)
                                            ->minItems(2)
                                            ->rules(fn($get) => (int) $get('question_type') === 4 ? ['array', 'min:2'] : ['nullable'])
                                            ->dehydrated(fn(Get $get) => (int) $get('question_type') === 4),

                                        // ---- Type 5: Yes/No with other question
                                        Select::make('yes_or_no_with_other_question')
                                            ->label('For Answer')
                                            ->options(['yes' => 'Yes', 'no' => 'No'])
                                            ->reactive()
                                            ->visible(fn($get) => (int) $get('question_type') === 5)
                                            ->required(fn($get) => (int) $get('question_type') === 5)
                                            ->native(false)
                                            ->dehydrated(fn(Get $get) => (int) $get('question_type') === 5),

                                        // If YES
                                        TextInput::make('question_additional')
                                            ->placeholder('Add question additional')
                                            ->maxLength(1000)
                                            ->visible(fn($get) => (int) $get('question_type') === 5 && $get('yes_or_no_with_other_question') === 'yes')
                                            ->rules(['nullable'])
                                            ->dehydrated(fn(Get $get) => (int) $get('question_type') === 5 && $get('yes_or_no_with_other_question') === 'yes'),

                                        Select::make('question_additional_type')
                                            ->label('Question Additional Type')
                                            ->options([
                                                'simple_text' => 'Simple Text',
                                                'format_date' => 'Format Date',
                                                'yes_or_no' => 'Yes Or No',
                                            ])
                                            ->visible(fn($get) => (int) $get('question_type') === 5 && $get('yes_or_no_with_other_question') === 'yes')
                                            ->rules(['nullable'])
                                            ->native(false)
                                            ->dehydrated(fn(Get $get) => (int) $get('question_type') === 5 && $get('yes_or_no_with_other_question') === 'yes'),

                                        // If NO
                                        TextInput::make('question_additional_no')
                                            ->placeholder('Add question additional (No)')
                                            ->maxLength(1000)
                                            ->visible(fn($get) => (int) $get('question_type') === 5 && $get('yes_or_no_with_other_question') === 'no')
                                            ->rules(['nullable'])
                                            ->dehydrated(fn(Get $get) => (int) $get('question_type') === 5 && $get('yes_or_no_with_other_question') === 'no'),


                                        Select::make('question_additional_type_no')
                                            ->label('Question Additional Type (No)')
                                            ->options([
                                                'simple_text' => 'Simple Text',
                                                'format_date' => 'Format Date',
                                                'yes_or_no' => 'Yes Or No',
                                            ])
                                            ->visible(fn($get) => (int) $get('question_type') === 5 && $get('yes_or_no_with_other_question') === 'no')
                                            ->rules(['nullable'])
                                            ->native(false)
                                            ->dehydrated(fn(Get $get) => (int) $get('question_type') === 5 && $get('yes_or_no_with_other_question') === 'no'),


                                        // ---- Type 6: Question with child question
                                        TextInput::make('question_additional_type_with_child_question')
                                            ->label('Additional Question')
                                            ->placeholder('Add additional question')
                                            ->maxLength(1000)
                                            ->visible(fn($get) => (int) $get('question_type') === 6)
                                            ->required(fn($get) => (int) $get('question_type') === 6)
                                            ->dehydrated(fn(Get $get) => (int) $get('question_type') === 6),

                                        Select::make('question_additional_type_with_child_question_options')
                                            ->label('Question Additional Type')
                                            ->options([
                                                'simple_text' => 'Simple Text',
                                                'format_date' => 'Format Date',
                                                'yes_or_no' => 'Yes Or No',
                                            ])
                                            ->visible(fn($get) => (int) $get('question_type') === 6)
                                            ->required(fn($get) => (int) $get('question_type') === 6)
                                            ->native(false)
                                            ->dehydrated(fn(Get $get) => (int) $get('question_type') === 6),

                                        // ---- Type 7: Yes/No with nested questionnaire
                                        Select::make('for_answer_with_nested_questionnaire')
                                            ->label('For Answer')
                                            ->options(['yes' => 'Yes', 'no' => 'No'])
                                            ->required(fn($get) => (int) $get('question_type') === 7)
                                            ->visible(fn($get) => (int) $get('question_type') === 7)
                                            ->reactive()
                                            ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                                if ($get('questionnaire_id')) {
                                                    $set('questionnaire_id', null);
                                                }
                                            })
                                            ->native(false)
                                            ->dehydrated(fn(Get $get) => (int) $get('question_type') === 7),

                                        Select::make('questionnaire_id')
                                            ->label('Questionnaire')
                                            ->options(function (Get $get) {
                                                // pakai code sebagai key
                                                $options = Questionnaire::query()
                                                    ->orderBy('questionnaire_name')
                                                    ->pluck('questionnaire_name', 'questionnaire_id');

                                                $selected = $get('questionnaire_id');
                                                if ($selected && !$options->has($selected)) {
                                                    $row = Questionnaire::where('questionnaire_id', $selected)->first();
                                                    if ($row) {
                                                        $options->put($row->questionnaire_id, $row->questionnaire_name);
                                                    }
                                                }
                                                return $options;
                                            })
                                            ->searchable()
                                            ->required(fn($get) => (int) $get('question_type') === 7)
                                            ->reactive()
                                            ->visible(
                                                fn(Get $get) =>
                                                (int) $get('question_type') === 7 &&
                                                in_array(strtolower((string) $get('for_answer_with_nested_questionnaire')), ['yes', 'no'], true)
                                            )
                                            ->helperText('Template questionnaire tambahan akan ditampilkan jika jawaban Yes atau No dipilih.')
                                            ->native(false)
                                            ->dehydrated(fn(Get $get) => (int) $get('question_type') === 7),

                                        // ---- Type 8: Upload KTP (preview only in builder)
                                        FileUpload::make('upload_ktp')
                                            ->label('Upload KTP')
                                            ->image()
                                            ->imageEditor() // opsional, aktifkan editor bawaan
                                            ->disk('public') // sesuaikan dengan config filesystems.php
                                            ->visibility('public')
                                            ->directory('ktp_uploads/' . now()->format('Y/m'))
                                            ->preserveFilenames()
                                            ->maxSize(4096) // KB = 4MB
                                            ->acceptedFileTypes(['image/jpeg', 'image/png'])
                                            ->helperText('Upload foto KTP (JPEG/PNG, max 4MB). Pastikan teks KTP terbaca.')
                                            ->visible(fn(Get $get) => (int) $get('question_type') === 8)
                                            ->required(fn(Get $get) => (int) $get('question_type') === 8)
                                            // Nama file yang disimpan (opsional, biar rapi)
                                            ->getUploadedFileNameForStorageUsing(function (TemporaryUploadedFile $file): string {
                                                $name = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
                                                $safe = Str::slug($name);
                                                return $safe . '-' . Str::ulid() . '.' . $file->getClientOriginalExtension();
                                            })
                                            // Pastikan hanya didehydrate saat type=8 (biar field lain nggak ikut)
                                            ->dehydrated(fn(Get $get) => (int) $get('question_type') === 8)
                                            // Validasi tambahan dimensi (opsional tapi bagus untuk OCR)
                                            ->rules([
                                                'image',
                                                'mimes:jpeg,jpg,png',
                                                'dimensions:min_width=600,min_height=400',
                                            ])

                                            // ========= Tambahan pengunci (tidak mengubah baris di atas) =========
                                            // kunci interaksi (tidak bisa klik "Browse" / drag-drop di builder)
                                            ->disabled()
                                            // pastikan TIDAK tersimpan dari builder
                                            ->dehydrated(false)
                                            // matikan requirement di builder (override yang di atas)
                                            ->required(false)
                                            // hindari validasi di builder
                                            ->rules(['nullable'])
                                            // lapis ekstra supaya benar-benar non-clickable di UI
                                            ->extraAttributes(['class' => 'pointer-events-none select-none']),
                                    ])
                                    ->itemLabel(fn(array $state) => $state['question_desc'] ?? 'Question')
                                    ->columns(1),
                            ]),
                    ])
                    ->columns(2),
            ])
                ->columnSpan('full')
                ->columns(1)
                ->skippable(),
        ]);
    }


    public static function table(Table $table): Table
    {
        return $table
            ->emptyStateIcon('heroicon-o-bookmark')
            ->emptyStateDescription('Once you write your first post, it will appear here.')
            ->columns([
                TextColumn::make('id')->label('No')->sortable(),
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

            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                //
            ])
            ->actions([
                EditAction::make(),
                // Tables\Actions\ViewAction::make(),

                Action::make('Preview')
                    ->label('Preview')
                    ->icon('heroicon-o-eye')
                    ->modalHeading('Preview Questionnaire')
                    ->modalWidth('4xl')
                    ->modalContent(fn($record) => view('filament.pages.actions.questionnaire', [
                        'record' => $record->load('instance'),
                    ]))
                    // ->modalContent(fn($record) => view('filament.pages.actions.questionnaire', [
                    //     'record' => $record,
                    // ]))
                    ->button()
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

    // protected function mutateFormDataBeforeCreate(array $data): array
    // {
    //     if (isset($data['questionnaire_json'])) {
    //         $data['questionnaire_json'] = Questionnaire::sanitizeQuestionnaireJson($data['questionnaire_json']);
    //     }
    //     return $data;
    // }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        if (isset($data['questionnaire_json'])) {
            $data['questionnaire_json'] = Questionnaire::sanitizeQuestionnaireJson($data['questionnaire_json']);
        }

        if (auth('broker')->check()) {
            $data['broker_id'] = auth('broker')->id();
        }

        return $data;
    }


    // EditQuestionnaire.php (mutateFormDataBeforeSave)
    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (isset($data['questionnaire_json'])) {
            $data['questionnaire_json'] = Questionnaire::sanitizeQuestionnaireJson($data['questionnaire_json']);
        }
        return $data;
    }


    // public static function getEloquentQuery(): Builder
    // {
    //     $query = parent::getEloquentQuery()
    //         ->withoutGlobalScopes([SoftDeletingScope::class]);

    //     if (auth('broker')->check()) {
    //         $brokerId = auth('broker')->id();
    //         $query->where('broker_id', $brokerId);
    //     }

    //     return $query;
    // }




    public static function getPages(): array
    {
        return [
            'index' => Pages\ListQuestionnaires::route('/'),
            'create' => Pages\CreateQuestionnaire::route('/create'),
            'edit' => Pages\EditQuestionnaire::route('/{record}/edit'),
        ];
    }
}
