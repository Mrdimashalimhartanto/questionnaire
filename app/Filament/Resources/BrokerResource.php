<?php

namespace App\Filament\Resources;

use App\Filament\Clusters\Users;
use App\Filament\Resources\BrokerResource\Pages;
use App\Filament\Resources\BrokerResource\RelationManagers;
use App\Models\Broker;
use Filament\Forms;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class BrokerResource extends Resource
{
    protected static ?string $model = Broker::class;

    protected static ?string $navigationIcon = 'heroicon-s-users';

    protected static ?string $navigationGroup = 'Brokers';

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('broker_name')
                    ->required(),
                TextInput::make('email')
                    ->email()
                    ->required(),
                TextInput::make('password')
                    ->password()
                    ->required(),
                TextInput::make('phone')
                    ->label('Nomor WhatsApp')
                    ->placeholder('contoh: 6281234567890')
                    ->helperText('Gunakan format internasional tanpa tanda + (contoh: 6281234567890)')
                    ->maxLength(20)
                    ->regex('/^62\d{8,15}$/')
                    ->validationAttribute('nomor WhatsApp')
                    ->columnSpanFull()
                    ->required()
                    ->prefix('🇮🇩')
                    ->suffixIcon('heroicon-o-phone'),
                Select::make('roles')
                    ->relationship('roles', 'name')
                    ->multiple()
                    ->preload()
                    ->searchable()
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('broker_id')->searchable(),
                TextColumn::make('broker_name')
                    ->badge()
                    ->colors([
                        'primary' => 'primary'
                    ])
                    ->searchable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('api_key')
                    ->badge()
                    ->colors([
                        'danger' => 'rejected'
                    ])
                    ->copyable(),
                TextColumn::make('secret_key')
                    ->badge()
                    ->colors([
                        'danger' => 'rejected'
                    ])
                    ->copyable(),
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

    public static function beforeCreate($record)
    {
        $record->api_key = (string) Str::uuid();
        $record->secret_key = Str::random(64);
    }

    public static function afterCreate($record)
    {
        // Assign default role broker kalau belum punya role
        if (!$record->hasRole('broker')) {
            $record->assignRole('broker');
        }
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
            'index' => Pages\ListBrokers::route('/'),
            'create' => Pages\CreateBroker::route('/create'),
            'edit' => Pages\EditBroker::route('/{record}/edit'),
        ];
    }
}
