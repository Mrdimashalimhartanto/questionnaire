==================================================================================
saya memiliki project questionnaire, seperti gambar berikut.terdapat

- Questionnaire name
- Questionnaire Description 

- Add Question
- Question
- Question Type
  Question Type terdiri dari 
  1. Simple text
  2. Format Date
  3. Single choice
  4. Multiple Choice
  5. Yes or No with other question
  6. Question type with child question
  7. Yes or No question with nested questionnaire 

==================================================================================

  buatkan ketika memilih 
  - simple text, munculkan text area 
  - format date, munculkan date picker answer
  - single choice, munculkan radio button untuk pilih jawaban y/n 
  - multiple choice, munculkan banyak checkbox untuk pilihan
  - Yes or No question with nested questionnaire 
    munculkan dropdown yes / no 
    tambahkan text area untuk add question additional 
    question additional type dengan dropdown dan isi nya 
    simple text, format date, yes or no 
  - Question type with child question
  - Yes or No question with nested questionnaire


    buatkan di laravel filament ketika memilih question type 

  - jika memilih simple text, muncul kolom text area / input text
 
  - jika memilih format date, munculkan kolom date picker untuk memilih tanggal

  - jika memilih single choice, munculkan input text yang berisi add option answer & munculkan hasil radio button untuk pilih jawaban y/n di saat sudah melakukan add option answer tersebut

  - jika memilih multiple choice, munculkan input text add option answer , jika sudah selesai munculkan banyak checkbox sesuai dengan inputan dari hasil add option answer
  
  - jika memilih Yes or No with other question, munculkan kolom dropdown yang berisi value  yes/no dan munculkan input text add question additional dan juga munculkan drop down question additional type dengan simple text, format date, yes or no 

  - jika memilih Question type with child question, munculkan kolom input text dengan nama add question additional, ketika sudah mengisi add question additional, munculkan dropdown untuk question additional type yang berisi simple text, format date & yes or no 

  - jika memilih Yes or No question with nested questionnaire, munculkan drop down dengan pilihan yes/no jika sudah memilih, maka munculkan drop down questionnaire dengan mengambil template questionnaire yang sebelum nya sudah ada


  - BUAT TABLE UNTUK CATET HASIL PERTANYAAN MULAI DARI 
    1. Questionnaire ID
    2. Questionnaire Name
    3. Questionnaire Description
    4. Questionnaire Label
    5. Questionnaire Type

==================================================================================

   1. saya memiliki case untuk menampilkan hasil questionnaire dari contoh 
      filament. dengan data yang di tampilkan 
      contoh code : 

   2. benarkan pada halaman detail questionnaire, setiap membuka detail questionnaire
      tampilkan 
      - questionnaire name
      - questionnaire description
      - type 
       

   3. buatkan saya sebuah link untuk melihat detail questionnaire berdasarkan id
      tolong buatkan sebuah sebuah route untuk mengakses halaman tersebut dengan
      lengkap dan detail


   4. buatkan saya sebuah form dengan menampilkan jawaban questionnaire yang sudah di isi
      dari code yang sudah ada, buatkan dengan lengkap dan detail

   5. tolong benarkan, pada saat memilih multiple choice munculkan input text untuk add option
      answer, ketika sudah melakukan input maka hasil dari inputan tersebut bertipe checkbox
      tolong benarkan pada bagian laravel filament yang sudah berjalan

   6. saya memiliki case laravel filament, tolong munculkan hasil dari pengisian questionnaire
      yang sudah di buat di laravel filament dengan detail. berikut contoh code 

==================================================================================

   buatkan di laravel filament ketika memilih question type 

  - jika memilih simple text, maka inputan akan menjadi hide tidak bisa di isi, cukup munculkan input text saja tapi tidak bisa di isi
 
  - jika memilih format date, maka inputan akan menjadi hide tidak bisa di isi, cukup munculkan input text saja tapi tidak bisa di isi

  - jika memilih single choice, munculkan input text yang berisi add option answer 

  - jika memilih multiple choice, munculkan input text add option answer
  
  - jika memilih Yes or No with other question, munculkan kolom dropdown yang berisi value  yes/no dan munculkan input text add question additional dan juga munculkan drop down question additional type dengan simple text, format date, yes or no 

  - jika memilih Question type with child question, munculkan kolom input text dengan nama add question additional, ketika sudah mengisi add question additional, munculkan dropdown untuk question additional type yang berisi simple text, format date & yes or no 

  - jika memilih Yes or No question with nested questionnaire, munculkan drop down dengan pilihan yes/no jika sudah memilih, maka munculkan drop down questionnaire dengan mengambil template questionnaire yang sebelum nya sudah ada

==================================================================================
  - saya memiliki case questionnaire dengan beberapa detail dari gambar berikut :

  saya memiliki case untuk pembuatan table questionnaire untuk input data ke database 
  saya memiliki table berikut: 

  Pilihan Questionnaire 
  - simple text, munculkan input text untuk melakukan inputan 
  - format date, munculkan date format untuk melakukan pengisian tanggal 
  - single choice,  add option answer yang format nya input text dengan hasil input type radio button
  - multiple choice, add option answer yang format nya input text dengan hasil input type checkbox 
  - Yes or No question with nested questionnaire, munculkan drop down dengan pilihan yes/no jika sudah memilih, maka munculkan drop down questionnaire dengan mengambil template questionnaire yang sebelum nya sudah ada


  - Yes or No with other question, 
    jika memilih yes or no with other question munculkan kolom dropdown berisi value
    yes / no. buatkan text input untuk add question additional, jika sudah di isi. munculkan
    kolom dropdown question additional type yang berisi dropdown yang berisi 

    1. simple text - kolom input text
    2. Format date - kolom input tanggal 
    3. yes or no - kolom type radio

    jika seseorang mengklik pilihan ya maka munculkan value pada masing masing pilihan 1,2 atau 3 


  - Question type with child question
    jika memilih Question type with child question, munculkan add question additional dengan text input untuk mengisi jawaban
    jika sudah mengisi maka ada question additional type munculkan question additional type yang berisi 

    1. simple text - kolom input text
    2. Format date - kolom input tanggal 
    3. yes or no - kolom type radio

    jika seseorang mengklik pilihan ya maka munculkan value pada masing masing pilihan 1,2 atau 3 


    saya memiliki contoh create table dengan contoh berikut.tolong buatkan insert data pada setiap 
    pemilihan type questions nya.
    

    saya memiliki contoh create database berikut ini.
    pada setiap insert data 

   - buatkan logic database untuk case berikut ini.
     simple text, munculkan input text untuk melakukan inputan 
     format date, munculkan date format untuk melakukan pengisian tanggal 
     single choice,  add option answer yang format nya input text dengan hasil input type radio button
     multiple choice, add option answer yang format nya input text dengan hasil input type checkbox 
     Yes or No question with nested questionnaire, munculkan drop down dengan pilihan yes/no jika sudah memilih, maka munculkan drop down questionnaire dengan mengambil template questionnaire yang sebelum nya sudah ada

     'yes_no_with_other_question',
      Yes or No with other question, 
      jika memilih yes or no with other question munculkan kolom dropdown berisi value
      yes / no. buatkan text input untuk add question additional, jika sudah di isi. munculkan
      kolom dropdown question additional type yang berisi dropdown yang berisi.

     'question_type_with_child_question',
     - Question type with child question
       jika memilih Question type with child question, munculkan add question additional dengan text input untuk mengisi jawaban
       jika sudah mengisi maka ada question additional type munculkan question additional type yang berisi 

       1. simple text - kolom input text
       2. Format date - kolom input tanggal 
       3. yes or no - kolom type radio


     'yes_or_no_question_with_nested_questionnaire'
      - Yes or No question with nested questionnaire, munculkan drop down dengan pilihan yes/no jika sudah memilih, 
        maka munculkan drop down questionnaire dengan mengambil template questionnaire yang sebelum nya sudah ada
    

   - buatkan sebuah logic pada frontend di laravel berikut.
   simple text, munculkan input text untuk melakukan inputan 
   format date, munculkan date format untuk melakukan pengisian tanggal 
   single choice,  add option answer yang format nya input text dengan hasil input type radio button
   multiple choice, add option answer yang format nya input text dengan hasil input type checkbox 
   Yes or No question with nested questionnaire, munculkan drop down dengan pilihan yes/no jika sudah memilih, maka munculkan drop down questionnaire dengan mengambil template questionnaire yang sebelum nya sudah ada 
     ketika memilih sebuah type questions
     'yes_no_with_other_question',
      Yes or No with other question, 
      jika memilih yes or no with other question munculkan kolom dropdown berisi value
      yes / no. buatkan text input untuk add question additional, jika sudah di isi. munculkan
      kolom dropdown question additional type yang berisi dropdown yang berisi.

     'question_type_with_child_question',
     - Question type with child question
       jika memilih Question type with child question, munculkan add question additional dengan text input untuk mengisi jawaban
       jika sudah mengisi maka ada question additional type munculkan question additional type yang berisi 

       1. simple text - kolom input text
       2. Format date - kolom input tanggal 
       3. yes or no - kolom type radio


     'yes_or_no_question_with_nested_questionnaire'
      - Yes or No question with nested questionnaire, munculkan drop down dengan pilihan yes/no jika sudah memilih, 
        maka munculkan drop down questionnaire dengan mengambil template questionnaire yang sebelum nya sudah ada

==================================================================================

  - POST DATA DARI TEMPAT BUAT TEMPLATE QUESTIONNAIRE BERBENTUK JSON KE DATABASE

  - question_name:
  - question_desc:
  - question_json: type data long text

  - frontend yang melakukan setup template, nanti langusng di kirim ke database dalam bentuk json
  - bedain add question & survey answer
    
==================================================================================
  <mat-option value="1">Simple Text</mat-option>
  <mat-option value="2">Format Date</mat-option>
  <mat-option value="3">Single Choice</mat-option>
  <mat-option value="4">Multiple Choice</mat-option>
  <mat-option value="5">Yes or No with other question</mat-option>
  <mat-option value="6">Question type with child question</mat-option>
  <mat-option value="7">Yes or No question with nested questionnaire</mat-option>

  - saya memiliki case untuk pembuatan table didatabase dengan nama questions, dengan tipe yang berbeda beda seperti
  - type 1 - Simple Text 
  - type 2 - Format Date
  - type 3 - Single Choice
  - type 4 - Multiple Choice 
  - type 5 - yes or no with other question
  - type 6 - Question type with child question
  - type 7 - Yes or no question with nested questionnaire

  tolong buatkan saya sebuah create table question type yang menterjemahkan pertanyaan saya diatas dengan format berikut 

  type 	question 
  1	Simple Text 
  2	Format Date
  3	Single Choice
  4	Multiple Choice 
  5	yes or no with other question
  6	Question type with child question
  7	Yes or no question with nested questionnaire


  CREATE TABLE questions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    questionnaire_id BIGINT UNSIGNED NOT NULL,
    parent_question_id BIGINT UNSIGNED NULL, -- Untuk mendukung nested questions
    text TEXT NOT NULL,
    type ENUM(
        'simple_text',
        'multiple_choice',
        'format_date',
        'single_choice',
        'yes_no_with_other_question',
        'question_type_with_child_question',
        'yes_or_no_question_with_nested_questionnaire'
       
    ) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (questionnaire_id) REFERENCES questionnaire (id) ON DELETE CASCADE,
    FOREIGN KEY (parent_question_id) REFERENCES questions (id) ON DELETE SET NULL
);

==================================================================================
 - saya sedang memiliki sebuah project questionnaire dengan detail berikut.
   tolong buatkan sebuah migration, model, controller di laravel 11 dengan
   lengkap dan detail. 

   a. saya ingin memiliki table questionnaire yang di dalam nya berisi 
      - questionnaire name type data text
      - questionnaire description type data text
      - questionnaire json type data text

==================================================================================
   bagaimana cara nya merubah code filament berikut , menjadi format json & melakukan
   hit api ke database teruma terutama ke table questionnaires, hasil question,question_type masuk ke kolom questionnaire_json.

   tolong buatkan saya sebuah logic di frontend filament dengan detail berikut
   buatkan untuk setiap jenis jenis tipe dengan detail 
   1 Simple Text 
   2 Format Date 
   3 Single Choice 
   4 Multiple Choice 
   5 Yes or No with other question
   6 Question type with child question
   7 Yes or No question with nested questionnaire
 
   ketika memilih tipe 1 munculkan simple text dengan form input yang tidak bisa melakukan inputan
   ketika memilih tipe 2 munculkan format date dengan form input yang tidak bisa melakukan inputan
   ketika memilih tipe 3 munculkan Single Choice 
   ketika memilih tipe 4 munculkan Multiple Choice
   ketika memilih tipe 5 munculkan Yes or No with other question
   ketika memilih tipe 6 munculkan Question type with child question
   ketika memilih tipe 7 munculkan Yes or No question with nested questionnaire
==================================================================================

  saya memiliki sebuah table dengan contoh berikut. 
  buatkan lebih lengkap lagi untuk table table berikut. dan buatkan juga relasi 
  relasi antar table nya dengan lengkap dan detail.

==================================================================================
  TABLE LOGGING QUESTIONNAIRE
  tolong buatkan saya sebuah table logs questionnaire dari detail berikut 
  
  1. table questionnaires
  2. table type questions
  3. table question answer
==================================================================================
  
  code table 

   /*Select::make('type_question')
                                            ->label('Question Type')
                                            ->options(TypeQuestion::pluck('description', 'type_question')->toArray())
                                            ->required()
                                            ->reactive()
                                            ->afterStateUpdated(function ($set, $state) {
                                                switch ($state) {
                                                    case 1:
                                                        $set('type_question', 'simple_text');
                                                        break;
                                                    case 2:
                                                        $set('type_question', 'format_date');
                                                        break;
                                                    case 3:
                                                        $set('type_question', 'single_choice');
                                                        break;
                                                    case 4:
                                                        $set('type_question', 'multiple_choice');
                                                        break;
                                                    case 5:
                                                        $set('type_question', 'yes_or_no_with_other_question');
                                                        break;
                                                    case 6:
                                                        $set('type_question', 'question_type_with_child_question');
                                                        break;
                                                    case 7:
                                                        $set('type_question', 'yes_or_no_question_with_nested_questionnaire');
                                                        break;
                                                    default:
                                                        $set('type_question', 'unknown');
                                                        break;
                                                }
                                            }),
                                        */
==================================================================================
saya memiliki sebuah halaman filament berikut. ketika saya sudah mengisi 
semua questionnaire saya ingin preview hasil questionnaire di halaman ini, 
tanpa membuat sebuah data terlebih dahulu, tolong buatkan sebuah preview halaman untuk 
lihat questionnaire dari yang sudah dibuat.  saya sudah memiliki views/questionnaires
==================================================================================
NOTES : 
MASIH ADA KENDALA DI BAGIAN MULTIPLE DAN JUGA SINGLE CHOICE UNTUK TYPE QUESTION



{
    "question_name": "Pemain bola saat ini",
    "question_desc": "detail pemain bola saat ini",
    "question_json": "[{\"question_desc\":\"Question simple texts\",\"question_type\":\"2\",\"answer\":null,\"detail\":null,\"key\":\"41cde8bc-fda2-44fc-906e-66486a820822\"},{\"question_desc\":\"Question with date picker\",\"question_type\":\"2\",\"answer\":null,\"detail\":null,\"key\":\"f65fcf7a-3820-40e3-bf57-2de990b319a0\"}]"  
}
==================================================================================

buatkan sebuah logic di frontend, ketika memilih yes atau no. munculkan data sesuai
dari hasil questionnaire_json yang ada di database



<?php

namespace App\Filament\Resources;

use App\Filament\Resources\QuestionnaireResource\Pages;
use App\Filament\Resources\QuestionnaireResource\RelationManagers;
use App\Models\Questionnaire;
use Filament\Actions\ViewAction;
use Filament\Forms;
use Filament\Forms\Components\Card;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Wizard;
use Filament\Forms\Components\Wizard\Step;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Tables\Actions\Action;
use Livewire\Livewire;
use View;

class QuestionnaireResource extends Resource
{
    protected static ?string $model = Questionnaire::class;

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

                // Wizard
                Wizard::make([
                    Wizard\Step::make('Create Questionnaire')
                        ->icon('heroicon-m-document-text')
                        ->description('Please fill in the details of the questionnaire.')
                        ->schema([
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

                                                    // pr nya untuk bagian ini 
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



                                            // // TODO: yes or no with other question perbarui logic buat logic untuk bagian ini, ketika milih yes atau no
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
                                            // TODO: yes or no with other question perbarui logic




                                            // pertanyaan no 6. Child Questions**
                                            Repeater::make('child_questions')
                                                ->label('Child Questions')
                                                ->schema([
                                                    TextInput::make('question_desc')
                                                        ->label('Child Question')
                                                        ->required()
                                                        ->maxLength(255),
                                                ])
                                                ->visible(fn($get) => $get('question_type') == 6)
                                                ->minItems(1) // Minimal 1 pertanyaan anak
                                                ->rules(fn($get) => $get('question_type') == 6 ? ['array', 'min:1'] : ['nullable']),

                                            // **Nested Questionnaire**
                                            Repeater::make('nested_questions')
                                                ->label('Nested Questions')
                                                ->schema([
                                                    TextInput::make('nested_question')
                                                        ->label('Nested Question')
                                                        ->required()
                                                        ->maxLength(255),
                                                ])
                                                ->visible(fn($get) => $get('question_type') == 7)
                                                ->minItems(1) // Minimal 1 pertanyaan nested
                                                ->rules(fn($get) => $get('question_type') == 7 ? ['array', 'min:1'] : ['nullable']),
                                        ])
                                        ->default([]) // Agar tidak error saat kosong
                                        ->minItems(1) // Minimal 1 pertanyaan
                                        ->columns(1)
                                ])
                        ]),
                    Wizard\Step::make('Preview Questionnaire')
                        ->schema([
                            // ...
                        ]),
                ])
                    ->columnSpan('full')
                    ->columns(1)
                ,


            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('No'),
                TextColumn::make('questionnaire_id'),
                TextColumn::make('questionnaire_name'),
                TextColumn::make('questionnaire_description')
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Action::make('detail')
                    ->modalWidth('6xl') // Ukuran modal diperbesar
                    ->modalContent(fn($record) => view('filament.pages.actions.questionnaire', ['record' => $record]))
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

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListQuestionnaires::route('/'),
            'create' => Pages\CreateQuestionnaire::route('/create'),
            'edit' => Pages\EditQuestionnaire::route('/{record}/edit'),
        ];
    }
}

==================================================================================

DI FE PILIH MASING MASING TIPE PERTANYAAN NYA YANG BERASAL DARI QUESTIONNAIRE 
ORIGINAL sesuai question type nya

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('questionnaire_logs', function (Blueprint $table) {
            $table->id();
            $table->string('questionnaire_id');
            $table->string('action'); // create, update, delete
            $table->json('data_before')->nullable(); // Data sebelum diubah
            $table->json('data_after'); // Data setelah perubahan
            $table->unsignedBigInteger('user_id')->nullable(); // ID user yang melakukan perubahan
            $table->timestamps();
            $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('questionnaire_logs');
    }
};

==================================================================================
hallo chat gpt, saya memiliki case frontend untuk questionnaire ketika sudah memilih yes or no with nested questionniare
maka munculkan 
==================================================================================

hallo bro, gua punya case untuk questionnaire, dimana gua sudah memiliki 3 table utama yaitu 
1. table questionnaire 
2. table questionnaire anwers
3. table questionnaire logs

nah selanjutnya gua ada case dimana 
admin -> create template questioner sudah ada dan sudah terbentuk questionnaire template dengan format QTC_ID
client -> create questioner ( menggunakan ID template ) -> terbentuk QNR_ID ( client id, template id, jawaban dll) -> url questionare untuk nasabah akses (bisa kirim email, sms, wa dan redirect)
nasabah -> open url -> isi questioner -> submmit questioner -> done

tolong buatkan sebuah API untuk melakukan generate link url, dari Questionnaire template id
sehingga menjadi sebuah url http://backend-facinsurance/questionnaire/QNR_ID ( ini adalah hasil dari generate questionnaire template ). 

berikut untuk table table migration di laravel nya.

1.  public function up(): void
    {
        Schema::create('questionnaires', function (Blueprint $table) {
            $table->id();
            $table->string('questionnaire_template_id')->unique();
            $table->string('questionnaire_name');
            $table->text('questionnaire_description')->nullable();
            $table->longText('questionnaire_json')->nullable();
            $table->timestamps();
        });
    }

2. public function up(): void
    {
        Schema::create('questionnaire_answers', function (Blueprint $table) {
            $table->id();
            $table->string('questionnaire_template_id');
            $table->foreign('questionnaire_template_id')->references('questionnaire_template_id')->on('questionnaires')->onDelete('cascade');
            $table->longText('answers_json'); // Jawaban dalam bentuk JSON
            $table->timestamps();
        });
    }

3. public function up(): void
    {
        Schema::create('questionnaire_logs', function (Blueprint $table) {
            $table->id();
            $table->string('questionnaire_template_id');
            $table->string('action'); // create, update, delete
            $table->json('old_data')->nullable();
            $table->json('new_data')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamps();
        });
    }


berikut model questionnaire nya. 

1. class Questionnaire extends Model
{
    use HasFactory;

    protected $fillable = ['questionnaire_template_id', 'questionnaire_name', 'questionnaire_description', 'questionnaire_json'];


    protected $casts = [
        'questionnaire_json' => 'array',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($questionnaire) {
            $questionnaire->questionnaire_template_id = self::generateQuestionnaireId();
        });

        // Event: Ketika membuat data
        static::created(function ($questionnaire) {
            LogHelper::logQuestionnaireChange(
                $questionnaire->questionnaire_template_id,
                'create',
                null,
                $questionnaire->toArray()
            );
        });
    }

    private static function generateQuestionnaireId(): string
    {
        $lastId = self::orderBy('id', 'desc')->first();
        $number = $lastId ? intval(substr($lastId->questionnaire_template_id, 5)) + 1 : 1;
        return 'QTC-' . str_pad($number, 5, '0', STR_PAD_LEFT);
    }

    public static function storeJson($questionnaire): void
    {
        $data = [
            'questionnaire_template_id' => $questionnaire->questionnaire_template_id,
            'questionnaire_name' => $questionnaire->questionnaire_name,
            'questionnaire_description' => $questionnaire->questionnaire_description,
            'questions' => $questionnaire->questions->map(fn($q) => [
                'question_text' => $q->question_text,
                'question_type' => $q->question_type,
                'options' => $q->options->pluck('option_text')
            ]),
        ];
        $questionnaire->update(['questionnaire_json' => json_encode($data)]);
    }

    public function answers()
    {
        return $this->hasMany(QuestionnaireAnswer::class, 'questionnaire_template_id', 'questionnaire_template_id');
    }
}


2. class QuestionnaireAnswer extends Model
{
    use HasFactory;

    protected $table = 'questionnaire_answers';
    protected $fillable = [
        'questionnaire_template_id',
        'answers_json',
    ];

    public function questionnaire()
    {
        return $this->belongsTo(Questionnaire::class, 'questionnaire_template_id', 'questionnaire_template_id');
    }
}

3.class QuestionnaireLog extends Model
{
    use HasFactory;

    protected $table = 'questionnaire_logs';

    protected $fillable = [
        'questionnaire_template_id',
        'action',
        'old_data',
        'new_data',
        'user_id',
    ];

    protected $casts = [
        'old_data' => 'array',
        'new_data' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}

==================================================================================
<?php

namespace App\Http\Controllers\API;

use App\Helpers\LogHelper;
use App\Helpers\ResponseFormatter;
use App\Http\Controllers\Controller;
use App\Models\Questionnaire;
use App\Models\QuestionnaireAnswer;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class QuestionnaireApiController extends Controller
{
    public function generateLink(Request $request)
    {
        try {
            // Validasi request
            $validator = Validator::make($request->all(), [
                'questionnaire_template_id' => 'required|exists:questionnaires,questionnaire_template_id',
            ]);

            if ($validator->fails()) {
                LogHelper::logQuestionnaireChange(
                    $request->questionnaire_template_id ?? null,
                    'generate_link_validation_error',
                    null,
                    ['errors' => $validator->errors()]
                );

                return ResponseFormatter::error($validator->errors(), 'Validasi gagal', 422);
            }

            // Ambil data template untuk memastikan benar-benar ada
            $template = Questionnaire::where('questionnaire_template_id', $request->questionnaire_template_id)->first();

            if (!$template) {
                return ResponseFormatter::error(null, 'Template tidak ditemukan', 404);
            }

            // Simpan jawaban kosong (placeholder sebelum nasabah isi)
            $answer = QuestionnaireAnswer::create([
                'questionnaire_template_id' => $template->questionnaire_template_id,
                'answers_json' => null,
            ]);

            // Buat URL
            $url = url("/questionnaire/{$answer->id}");

            // Logging sukses
            LogHelper::logQuestionnaireChange(
                $template->questionnaire_template_id,
                'generate_link_success',
                null,
                ['answer_id' => $answer->id, 'url' => $url]
            );

            return ResponseFormatter::success([
                'link' => $url,
                'answer_id' => $answer->id,
                'template_id' => $template->questionnaire_template_id,
            ], 'Link survey berhasil dibuat');

        } catch (Exception $e) {
            // Logging error
            LogHelper::logQuestionnaireChange(
                $request->questionnaire_template_id ?? null,
                'generate_link_exception',
                null,
                ['error' => $e->getMessage()]
            );

            return ResponseFormatter::error(null, 'Gagal membuat link survey', 500);
        }
    }
}

==================================================================================
CONTOH EXTERNAL

{
    "eksternal_id": "testingdimas2",
    "question_code": "QC022023-04",
    "callback_url": "https://recehv2dev.ciputralife.com/api/v1/callback-questioner",
    "redirect_url": "https://www.indozone.id/"
}


==================================================================================
21 April 2025

- id sequencial security alert, buat id untuk di masking (DONE)
- buat untuk distribusi questionnaire untuk siapa.
- super admin untuk pembuatan questionnaire nya
- questionnaire tipe data apapun

- integrasi sistem questionnaire
* pengguna ebuy
- lengkapin data pake questionnaire 
 - ebuy bisa aja pake versi nya sendiri 
    
broker register ciputra life questionnaire dapet token (PROGRESS)
token di pake di ebuy, buat bikin questionnaire get questionnaire get result url pake token

- integrasi jadi hal utama, super admin nya itu jadi client nya siapa ?
  - 1 template bisa di pake berbagai services
  - client siapa ? 
  - QTC nya apa ? 
  - url untuk nasabah akses ?
  - pake flaging
- mending buat broker dummy 123 bisa merepresentasikan siapa aja yang buat questionnaire nya.


POINT PENTING 
- api untuk create broker & pembuatan api key & secret key ( DONE )
- tambahin header untuk akses header ( DONE )
- buat branch 1 lagi untuk backupan 


==================================================================================
22 April 2025 
 // List untuk ambil data dari API
    // Route::get('all-questionnaires', [QuestionnaireAPIController::class, 'index']);
    // Route::post('add-questionnaires', [QuestionnaireAPIController::class, 'store']);
    // Route::get('questionnaires/{questionnaire_id}', [QuestionnaireAPIController::class, 'showQuestionnaireID']);
    // Route::post('add-questionnaire', [QuestionnaireController::class, 'store']);

    // Ambil ID dari hasil generate template QTC
    // Route::post('questionnaire-instances', [QuestionnaireInstanceController::class, 'createFromTemplate']);
    // Route::post('create-answers', [QuestionnaireAnswerAPIController::class, 'submitQuestionnaire']);
    // Route::get('questionnaire-instances/{qnr_id}', [QuestionnaireInstanceController::class, 'show']);


    // TODO: middleware untuk penggunaan basic auth 
    // Route::middleware('auth.basic')->group(function () {
    //     Route::post('questionnaire-instances', [QuestionnaireInstanceController::class, 'createFromTemplate']);
    //     Route::post('create-answers', [QuestionnaireAnswerAPIController::class, 'submitQuestionnaire']);
    //     Route::get('questionnaire-instances/{qnr_id}', [QuestionnaireInstanceController::class, 'show']);
    // });

==================================================================================
22 April 2025 
- buatkan sebuah validasi ketika QNR id sudah pernah di isi / di jawab maka tidak bisa
  melakukan pengisian ulang questionnaire. munculkan alert error dan redirect ke halaman 
  awal ( DONE )

- bagaimana cara nya membuat flagin untuk template questionnaire, agar ketika broker lain membuat questionnaire
  bisa menggunakan template questionnaire yang sama. 

- buatkan sebuah validasi, ketika questionnaire belum di isi, maka munculkan wajib di isi, lalu selanjutnya, ketika
  dari semua jawaban di isi 1 per 1, maka error hilang.
==================================================================================
23 April 2025

- hallo bro gua punya case untuk bagian pembuatan broker, dimana broker memiliki sebuah api_key dan secret_key yang 
  tergenerate secara acak, tolong dong bro buatkan sebuah api key dan secret key untuk bagian broker, buatkan 
  dengan lengkap dan detail ( DONE )

- jika QNR id sudah pernah ada & menjawab sebuah questionnaire, maka langsung ke redirect karena sudah pernah menjawab
  questionnaire ( DONE )

- bagaimana cara nya ketika questionnarie yang sudah dibuat dan isi, dan datanya sudah masuk ke dalam database ketika
  ingin akses questionnaire tersebut menampilkan pertanyaan yang sudah di isi. ( PROGRESS )

- bagaimana cara nya membuat sebuah preview modal questionnaire yang sudah di buat, dengan detail seperti berikut ini
  

==================================================================================
KERJAAN HARI INI & UNTUK UPDATEAN HARI INI ( 24 April 2025 DONE )

1. buat table untuk broker beserta api key & secret key
2. buat sebuah validasi untuk questionnaire, dimana jika QNR id sudah pernah ada & menjawab sebuah questionnaire, maka 
   langsung ke redirect ke halaman landing, karena sudah pernah menjawab questionnaire 
3. buat masking id untuk QNR hasil generate dari template questionnaire yang di buat
4. buat sebuah validasi ketika QNR id sudah pernah di isi / di jawab maka tidak bisa melakukan pengisian ulang
5. buat sebuah validasi ketika questionnaire belum di isi, makan munculkan error wajib disi, ketika sudah di isi 
   maka error tersebut hilang
6. buat basic auth, untuk akses questionnaire & isi questionnaire. 

==================================================================================
24 April 2025 ( NEXT STEP )

1. Laravel unti testing ( PROGRESS )
2. Laravel performance ( PROGRESS )
3. apakah broker bisa custom template sesuai dengan dia yang mau ? dengan code template yang dia inginkan juga ? ( PROGRESS )
   - buat template untuk bagian NBUW
   - buat template untuk bagian CLAIM
   - buat template untuk bagian BD
    
   # PENTING 
   - di buatkan ENV berbeda 
   - tambah resource untuk sign up broker 

4. OCR Laravel & Next js upload image untuk kedepannya apakah di perlukan upload KTP dll ( PROGRESS )
5. buat ROLE untuk Super admin, broker ( PROGRESS )
6. apakah broker bisa custom template sesuai dengan dia yang mau ? dengan code template yang dia inginkan juga ? ( PROGRESS )
   gua sudah punya API Broker
   - broker name 
   - username 
   - password

CASE : 
1. hallo bro gua punya case, gua udah buat api untuk pembuatan broker dengan detail seperti berikut.
   bagaimana cara nya, api_key & secret_key nya itu bisa digunakan di api add question, dengan setup header memasukan 
   api_key & secret key. sehingga ketika berhasil. questionnaire akan berhasil terbuat beserta author nya. tolong buatkan dengan lengkap dan detail ( DONE )


2. hallo bro gua punya case, gua pengen pas ada pembuatan questionnaire itu terdapat sipembuat questionnaire dengan nama author
   baik itu si superadmin atau pun si broker. terus gua juga udah punya untuk API broker, dengan detail ( DONE )
   - broker id
   - broker name
   - username
   - password
   - api_key
   - secret_key

   kemudian, ketika broker ingin membuat questionnaire melalui api, di Add Question.cukup memasukan api_key & secret_key di header, ketika dia send
   data. maka data nya masuk ke dalam database beserta authornya ( DONE )


3. bagaimana cara nya, ketika super admin melakukan registrasi melalui API register data nya masuk ke dalam author sebagai admin. 
   tolong buatkan dengan lengkap dan detail ( DONE ) 

4. hallo bro gua punya case nih, bagaimana cara nya buat ROLE untuk Super admin, broker di laravel 12 & filament, gua pengen bedain akses & menu menu nya
   yang kegunaannya untuk tau siapa aja yang buat questionnaire. tolong buatkan bro dengan lengkap dan detail untuk proses nya ( PROGRESS )
==================================================================================

25 April 2025 UPDATE KERJAAN 
1. membuat middleware Authenticate Broker. yang tujuannya adalah untuk melakukan pembuatan template 
   secara custom sesuai dengan apa yang broker.  
2. pengerjain roles permision pakai spatie laravel.
3. role di buat dengan menggunakan Seeder


==================================================================================
<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Artisan; // ✅ Tambahkan ini

class RoleAndUserSeeder extends Seeder
{
   
    public function run(): void
    {
        // ✅ Jalankan command untuk generate permissions dari Shield
        // Artisan::call('shield:generate');

        // ✅ Buat roles
        $superAdmin = Role::firstOrCreate(['name' => 'Super Admin']);
        $broker = Role::firstOrCreate(['name' => 'Broker']);

        // ✅ Ambil semua permission setelah generate
        $allPermissions = Permission::all();

        // ✅ Assign semua permission ke Super Admin
        $superAdmin->syncPermissions($allPermissions);

        // ✅ Buat user Super Admin
        $superAdminUser = User::firstOrCreate(
            ['email' => 'superadmin@example.com'],
            [
                'name' => 'Super Admin',
                'username' => 'superadmin',
                'password' => Hash::make('password123'),
            ]
        );
        $superAdminUser->assignRole($superAdmin);

        // ✅ Buat user Broker
        $brokerUser = User::firstOrCreate(
            ['email' => 'broker@example.com'],
            [
                'name' => 'Broker User',
                'username' => 'brokeruser',
                'password' => Hash::make('password123'),
            ]
        );
        $brokerUser->assignRole($broker);
    }
}




// settingannya mau kaya gimana terserah
// template id 
// external id
// access kirim nya via apa ( opsional )
==================================================================================
TASK QUESTIONNAIRE

1. hapus package yang digunain untuk install laravel role & permission
2. setup role & permission nya.

==================================================================================
GENERATE FILAMENT SHIELD PLUGIN - 28 April 2025

1.composer require bezhansalleh/filament-shield
2.php artisan vendor:publish --tag="filament-shield-config"
3.setting di bagian User Model menambahakan use HasRoles

4.php artisan shield:setup
5.php artisan shield:install admin (sampe sini udah muncul menu filament shield)
6.php artisan shield:super-admin (untuk set siapa yang jadi superadmin nya)
7.php artisan shield:publish-admin (publish super admin)

==================================================================================
UPDATE KERJAAN QUESTIONNAIRE ( 30 April 2025 )

1.GIMANA CARA NYA BROKER BISA TAHU 
2.TRANSAKSI BROKER
3.COUNTER FOKUS KUESIONER UNTUK SEMENTARA HANYA BISA LEWAT V1. ( POINT PENTING )
==================================================================================
LANJUTAN KERJAAN QUESTIONNAIRE V1.
1. PENGAKUAN DOSA ()
2. PENGAKUAN DOSA ()
3. PENGAKUAN DOSA ()
4. COUNTER, UNTUK SEKARANG QUESTIONNAIRE V1 HANYA BISA MELALUI CMS SAJA YANG DI BUAT OLEH SUPER ADMIN, KARNA WAKTU YANG UDAH 
   JAUH YANG DI TENTUKAN
   UNTUK NEXT NYA PEMBUATAN TRANSAKSI UNTUK BROKER ? 

==================================================================================
QUESTIONNAIRE PHASE 1 ( MASTER MIND )
1. broker manage
2. request questionnaire by broker (api transaksi)
3. page questionnaire (yang di liat orang / nasabah )
4. api backend untuk list pertanyaan di page questionnaire
5. api backend submmit
6. api broker get hasil jawaban
7. api broker inquiry questionnaire
8. api broker inquiry questionnaire
9. dll
==================================================================================
external id itu uniq si broker, di ebuy punya order id, order id di kirimkan

1. bedakan questionnaire 
bikin phase, cms tugas nya craete template create broker hanya untuk super admin untuk di phase 1, di phase ini broker tidak
bisa bikin template cuma di sediakan super admin.

ebuy mau punya questionnaire request template questionnaire
sebagai super admin akan buatkan template questionnaire sehingga muncul id templatenya 


RANGKUMAN UPDATE PROJECT
1. cms tugas nya hanya melakukan create template, create broker melalui super admin, di phase ini broker tidak bisa bikin 
   template yang menyediakan hanya super admin.
2. sesuaikan flow transaksi questionnaire (broker) dari flow yang udah di kirim
==================================================================================
UPDATE KERJAAN 8 MAY 2025 ( QUESTIONNAIRE )
1. sudah mengerjakan untuk flow broker dari mas ferdi buat broker dengan menggunakan external id dan template id
   - dibagian broker juga udah di tambahin Authorization username & password dan juga untuk bagian header nya juga 
     berdasarkan api key & secret key

2. sudah deploy questionnaire ke vercel dengan detail - questionnaire-v2.vercel.app
3. melakukan format masking id dengan menambahkan method salt pada QNR id
4. buat validasi ketika questionnaire sudah di buat & dijawab, pada saat di akses kembali maka akan ke redirect ke halaman awal page ( home page )
5. merubah bagian qnr masking id di frontend pake method generate salt yang mengembalikan math random
6. nambahin validasi di backend questionnaire, ketika jawaban sudah di jawab ( is_answered ) maka questionnarie tidak bisa dijawab kembali, dan langsung redirect
7. merubah env di backend laravel, dengan menambahakan FRONTEND_URL yang isi nya adalah url hasil deploy yang berasal dari vercel. 
   untuk kebutuhan generate link di bagian broker yang tadi nya url tersebut http://backend-facisurance.test menjadi https://questionnaire-v2.vercel.app/questionnaire/id QNR
==================================================================================
UPDATE KERJAAN 9 MAY 2025 ( NEXT STEP ) 
1. buat questionnaire untuk user & di jawab oleh user
2. buat api untuk answer questionnaire untuk jawab questionnaire 
3. buat pakai encrypt cryptojs ( DONE )
4. cmsdev.ciputralife.com
5. selesain dulu untuk bagian validasi masking id nya kalo yang kurang 1 ilangin ( progress )
6. lewat WA & lewat email

==================================================================================
KERJAAN HARI INI ( 13 May 2025 ) 
1. buat api get untuk jawaban questionnaire berdasarkan qnr id nya di laravel ( DONE )
2. buat api untuk flag questionnaire ( progress )
3. buat questionnaire answers untuk jawab questionnaire ( DONE )
4. buat sebuah button validasi ketika questionnaire belum di jawab semua munculkan error, "Wajib diisi" tapi ketika 
   semua questionnaire sudah di isi maka lanjutkan ke button modal. (DONE)

5. oke bro, gua ada case nih untuk gambar pertama itu adalah hasil pembuatan template questionnaire di cms, yang gambar  ke 2 adalah error dari pengambilan questionnaire bertipe nested questionnaire.untuk bagian decode QNR dengan id yang ada adalah hasil generate template QTC, sementara questionnaire_id: QTC-id adalah hasil dari template questionnaire yang sudah dibuat.. pada case ini ketika memilih nested questionnaire baik itu ya / tidak, maka akan menyesuaikan template yang sudah di pilih
==================================================================================
NEXT STEP ( 15 May 2025 )
1. buat type_send untuk setiap user
2. buat flaging untuk questionnaire
3. validasi dari sisi external_id ( DONE)
4. buatkan sebuah survey-answer dengan method GET list-questionnaire-answer berdasarkan QNR ID nya ( DONE )

KEBUTUHAN BROKER ( 16 MAY 2025 )
1. api butuh dokumentasi (swagger/word/dll) untuk di kasih ke broker sebagai guidance integarsi (progress).
2. terkait credential api yang di berikan ke broker, mungkin di phase 1 ini bisa di generate dari superadmin (progress).
3. pastiin api apa aja yang bisa di kasih untuk broker (progress)
4. daftar endpoint yang bisa di akses broker (progress)
5. cek status template questionnaire yang sudah di buat, apakah ada atau tidak (done)
6. ambil jawaban questionnaire (progress)
7. dokumentasi untuk broker di word / pdf (progress)
8. expired questionnaire (progress)

API BROKER YANG DISIAPIN
1. post broker questionnaire ( external id & template id )
2. get questionnaire answer / qnr id
3. get template questionnaire
4. get create questionnaire by broker ( dari broker mana )


==================================================================================
UPDATE KERJAAN ( 19 MAY 2025 )
1. create API Get Status Template Question By QNR id
   fungsi untuk menampilkan status penggunaan template berdasarkan QNR yang sudah di buat
2. create API Get all template
   fungsi untuk menampilkan semua questionnaire (template) yang tersedia (QTC list)
3. create API Get List Questionnaire By Broker 
   fungsi untuk mengambil semua questionnaire yang dibuat oleh broker yang sedang login
4. create Get Jawaban Questionnaire (done) 
   broker ingin melihat jawaban yang dikirim dari user,
   endpoint /api/v1/broker/questionnaire-answers/{qnr_id}
   fungsi menampilkan jawaban dari user berdasarkan QNR_id nya 

==================================================================================
Tahapan buat e-book 
1. Tema ebook
2. draft daftar isi
3. isi ebook
4. cover & daftar pustaka

cara promosi produk digital
1. buat akun khusus promosi
2. bikin konten tentang produk digital dari cara penggunaan
3. promt chat gpt ( saya mau membuat ebook mengenai "..." target market "...", berikan 15 ide judul ebooknya dan beri
   nilai 1-10 untuk tiap ide judul ebook
4. buat daftar isi
5. membuat isi ebook
6. membuat cover ebook


NEXT_PUBLIC_API_KEY
NEXT_PUBLIC_SECRET_KEY

==================================================================================
NEXT QUESTIONNAIRE
1. BUAT GENERATE PDF BERDASARKAN QNR_ID NYA QUESTIONNAIRE ( progress ) 
2. ATASI LARAVEL SHIELD MULAI DARI SETUPAN DLL ( progress )
3. BUAT API INQUIRY QUESTIONNAIRE digunakan untuk ( progress )
   - Mengecek status dari questionnaire berdasarkan qnr_id.
   - Mengambil isi detail questionnaire (judul, deskripsi, struktur pertanyaan).
   - Menentukan apakah questionnaire sudah dijawab atau belum (is_answered).
   - Digunakan oleh frontend sebelum menampilkan form questionnaire ke user.
4. n8n di terapkan di questionnaire
5. base 64 pakai file_base64 untuk generate pdf nya 
   kebutuhan pdf untuk apa ? 

6. kebutuhan nya nanti itu untuk apa, kalo butuh attachment email maka pakai api generate pdf
   kebutuhannya ketika broker ingin melakukan generate pdf questionnaire dari yang sudah di buat
==================================================================================


TASK LIST BELAJAR & KERJAAN 

23 May 2025 ( KERJAAN )
=============================================
1. BELAJAR DOCKER UNTUK QUESTIONNAIRE 
2. BUAT GENERATE PDF BERDASARKAN QNR_ID NYA QUESTIONNAIRE ( progress ) 


KERJAAN
=============================================
1. BELAJAR DOCKER ( PROGRESS )
2. BELAJAR AI 

==================================================================================
KERJAAN HARI INI ( 26 MAY 2025 ) 
1. benerin format questionnaire_ menjadi nama yang flexible ( dinamis - progress ) 
2. melakukan formating blade pada code yang sudah di kasih ( progress )
3. buat link & barcode untuk membuka questionnaire tersebut ( progress )
4. file base 64 yang sudah jadi, yang sudah berhasil ke generate, di kirim dari broker dibuat attach ke email masing masing polis (progress)