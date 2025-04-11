<?php

namespace App\Filament\Resources;

use App\Filament\Resources\QuestionnaireResource\Pages;
use App\Filament\Resources\QuestionnaireResource\RelationManagers;
use App\Models\Questionnaire;
use Filament\Forms;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class QuestionnaireResource extends Resource
{
    protected static ?string $model = Questionnaire::class;

    protected static ?string $navigationIcon = 'heroicon-s-book-open';

    protected static ?string $navigationGroup = 'Questionnaire';

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                // Wizard
                Section::make('Questionnaire Details')
                    ->schema([
                        TextInput::make('questionnaire_name')
                            ->label('Questionnaire Name')
                            ->required()
                            ->placeholder('Enter questionnaire name')
                            ->maxLength(255),

                        TextInput::make('questionnaire_description')
                            ->label('Questionnaire Description')
                            ->required()
                            ->placeholder('Enter questionnaire description')
                            ->maxLength(500),
                    ])
                    ->columns(2), // Menjadikan layout lebih rapi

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
                                    ->maxLength(255),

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
                                    ])
                                    ->required()
                                    ->reactive(),

                                // **Simple Text**
                                TextInput::make('simple_text')
                                    ->label('Answer')
                                    ->placeholder('Simple text answer')
                                    ->visible(fn($get) => $get('question_type') == 1)
                                    ->rules(fn($get) => $get('question_type') == 1 ? ['string', 'max:255'] : ['nullable'])
                                    ->disabled()
                                ,

                                // **Format Date**
                                DatePicker::make('format_date')
                                    ->label('Select Date')
                                    ->placeholder('yyyy-MM-dd')
                                    ->visible(fn($get) => $get('question_type') == 2)
                                    ->rules(fn($get) => $get('question_type') == 2 ? ['date'] : ['nullable'])
                                    ->disabled()
                                ,

                                // **Single Choice**
                                Repeater::make('single_choice_options')
                                    ->label('Single Choice Options')
                                    ->schema([
                                        TextInput::make('option_text')
                                            ->label('Option')
                                            ->required()
                                            ->maxLength(255),
                                    ])
                                    ->visible(fn($get) => $get('question_type') == 3)
                                    ->minItems(2) // Minimal 2 pilihan untuk Single Choice
                                    ->rules(fn($get) => $get('question_type') == 3 ? ['array', 'min:2'] : ['nullable']),

                                // **Multiple Choice**
                                Repeater::make('multiple_choice_options')
                                    ->label('Multiple Choice Options')
                                    ->schema([
                                        TextInput::make('option_text')
                                            ->label('Option')
                                            ->required()
                                            ->maxLength(255),
                                    ])
                                    ->visible(fn($get) => $get('question_type') == 4)
                                    ->minItems(2) // Minimal 2 pilihan untuk Multiple Choice
                                    ->rules(fn($get) => $get('question_type') == 4 ? ['array', 'min:2'] : ['nullable']),



                                // TODO: yes or no with other question perbarui logic buat logic untuk bagian ini, ketika milih yes atau no
                                Select::make('yes_or_no_with_other_question')
                                    ->label('For Answer')
                                    ->options([
                                        'yes' => 'Yes',
                                        'no' => 'No'
                                    ])
                                    ->reactive()
                                    ->visible(fn($get) => $get('question_type') == 5)
                                    ->required(fn($get) => $get('question_type') == 5),

                                // Jika memilih "Yes"
                                TextInput::make('question_additional')
                                    ->placeholder('Add question additional')
                                    ->required(fn($get) => $get('yes_or_no_with_other_question') === 'yes')
                                    ->maxLength(255)
                                    ->visible(fn($get) => $get('yes_or_no_with_other_question') === 'yes'),

                                Select::make('question_additional_type')
                                    ->label('Question Additional Type')
                                    ->placeholder('Question Additional Type')
                                    ->options([
                                        'simple_text' => 'Simple Text',
                                        'format_date' => 'Format Date',
                                        'yes_or_no' => 'Yes Or No'
                                    ])
                                    ->visible(fn($get) => $get('yes_or_no_with_other_question') === 'yes'),

                                // Jika memilih "No"
                                TextInput::make('question_additional_no')
                                    ->placeholder('Add question additional (No)')
                                    ->required(fn($get) => $get('yes_or_no_with_other_question') === 'no')
                                    ->maxLength(255)
                                    ->visible(fn($get) => $get('yes_or_no_with_other_question') === 'no'),

                                Select::make('question_additional_type_no')
                                    ->label('Question Additional Type (No)')
                                    ->placeholder('Question Additional Type')
                                    ->options([
                                        'simple_text' => 'Simple Text',
                                        'format_date' => 'Format Date',
                                        'yes_or_no' => 'Yes Or No'
                                    ])
                                    ->visible(fn($get) => $get('yes_or_no_with_other_question') === 'no'),
                                // yes or no with other question perbarui logic

                                // TODO: pertanyaan no 6. Question type with child question JADI PR LANJUTKAN**
                                // Pertanyaan Tambahan (muncul jika question_type = 6)
                                TextInput::make('question_additional_type_with_child_question')
                                    ->label('Additional Question')
                                    ->placeholder('Add additional question')
                                    ->maxLength(255)
                                    ->required()
                                    ->visible(fn($get) => $get('question_type') == 6),

                                // Tipe Pertanyaan Tambahan (muncul jika question_type = 6)
                                Select::make('question_additional_type_with_child_question_options')
                                    ->label('Question Additional Type')
                                    ->placeholder('Select additional question type')
                                    ->options([
                                        'simple_text' => 'Simple Text',
                                        'format_date' => 'Format Date',
                                        'yes_or_no' => 'Yes Or No',
                                    ])
                                    ->required()
                                    ->visible(fn($get) => $get('question_type') == 6),

                                /** TODO: pertanyaan no 7. Yes or no with nested Questionnaire 
                                 * PILIH JAWABAN YES / OR BESERTA QUESTIONNAIRE YANG SUDAH ADA
                                 */
                                Select::make('for_answer_with_nested_questionnaire')
                                    ->label('For Answer')
                                    ->options([
                                        'yes' => 'Yes',
                                        'no' => 'No',
                                    ])
                                    ->required(fn($get) => $get('question_type') == 7)
                                    ->visible(fn($get) => $get('question_type') == 7)
                                    ->reactive()
                                    ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                        // Reset hanya kalau sebelumnya ada isi dan state berubah
                                        if ($get('questionnaire_id')) {
                                            $set('questionnaire_id', null);
                                        }
                                    }),

                                Select::make('questionnaire_id')
                                    ->label('Questionnaire')
                                    ->options(function (Get $get) {
                                        $options = Questionnaire::all()->pluck('questionnaire_name', 'questionnaire_id');

                                        // Tambahkan value yang sedang aktif kalau belum masuk opsi
                                        $selectedId = $get('questionnaire_id');
                                        if ($selectedId && !$options->has($selectedId)) {
                                            $selected = Questionnaire::find($selectedId);
                                            if ($selected) {
                                                $options->put($selected->id, $selected->questionnaire_name);
                                            }
                                        }

                                        return $options;
                                    })
                                    ->searchable()
                                    ->required()
                                    ->reactive()
                                    ->visible(fn(Get $get) => $get('question_type') == 7 &&
                                        (
                                            in_array(strtolower($get('for_answer_with_nested_questionnaire')), ['yes', 'no']) ||
                                            $get('questionnaire_id') !== null
                                        ))
                                    ->helperText('Template questionnaire tambahan akan ditampilkan jika jawaban Yes atau No dipilih.')
                            ])
                        // 🎯 Di sinilah filtering data sebelum disimpan dilakukan
                        // ->mutateDehydratedStateUsing(fn(array $state) => collect($state)->map(function ($item) {
                        //     $type = $item['question_type'] ?? null;

                        //     return match ((int) $type) {
                        //         1 => [ // Simple Text
                        //             'question_desc' => $item['question_desc'] ?? null,
                        //             'question_type' => $type,
                        //         ],
                        //         2 => [ // Format Date
                        //             'question_desc' => $item['question_desc'] ?? null,
                        //             'question_type' => $type,
                        //             'format_date' => $item['format_date'] ?? null,
                        //         ],
                        //         3 => [ // Single Choice
                        //             'question_desc' => $item['question_desc'] ?? null,
                        //             'question_type' => $type,
                        //             'single_choice_options' => $item['single_choice_options'] ?? [],
                        //         ],
                        //         4 => [ // Multiple Choice
                        //             'question_desc' => $item['question_desc'] ?? null,
                        //             'question_type' => $type,
                        //             'multiple_choice_options' => $item['multiple_choice_options'] ?? [],
                        //         ],
                        //         5 => [ // Yes or No with other question
                        //             'question_desc' => $item['question_desc'] ?? null,
                        //             'question_type' => $type,
                        //             'yes_or_no_with_other_question' => $item['yes_or_no_with_other_question'] ?? null,
                        //         ],
                        //         6 => [ // Question type with child question
                        //             'question_desc' => $item['question_desc'] ?? null,
                        //             'question_type' => $type,
                        //             'question_additional_type_with_child_question' => $item['question_additional_type_with_child_question'] ?? null,
                        //             'question_additional_type_with_child_question_options' => $item['question_additional_type_with_child_question_options'] ?? null,
                        //         ],
                        //         7 => [ // Yes or No with nested questionnaire
                        //             'question_desc' => $item['question_desc'] ?? null,
                        //             'question_type' => $type,
                        //             'for_answer_with_nested_questionnaire' => $item['for_answer_with_nested_questionnaire'] ?? null,
                        //         ],
                        //         default => $item,
                        //     };
                        // })->toArray())

                    ])
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                // TextColumn::make('id')->label('No'),
                TextColumn::make('questionnaire_id')->searchable(),
                TextColumn::make('questionnaire_name'),
                TextColumn::make('questionnaire_description')
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\ViewAction::make(),

                // Action::make('detail')
                //     ->modalWidth('6xl') // Ukuran modal diperbesar
                //     ->modalContent(fn($record) => view('filament.pages.actions.questionnaire', ['record' => $record]))
                //     ->button()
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
            'index' => Pages\ListQuestionnaires::route('/'),
            'create' => Pages\CreateQuestionnaire::route('/create'),
            'edit' => Pages\EditQuestionnaire::route('/{record}/edit'),
        ];
    }
}
