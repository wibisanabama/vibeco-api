<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TeacherResource\Pages;
use App\Models\Teacher;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class TeacherResource extends Resource
{
    protected static ?string $model = Teacher::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationGroup = 'User Management';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Card::make()
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('nip')
                            ->label('NIP (Nomor Induk Pegawai)')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(50),
                        Forms\Components\Toggle::make('is_plh')
                            ->label('Pendidikan Lingkungan Hidup (PLH) Teacher')
                            ->helperText('Enable if this teacher is responsible for validating classroom cleanliness submissions.')
                            ->default(false),
                        Forms\Components\TextInput::make('password')
                            ->password()
                            ->dehydrated(false)
                            ->required(fn ($livewire) => $livewire instanceof Pages\CreateTeacher)
                            ->maxLength(255)
                            ->helperText(fn ($livewire) => $livewire instanceof Pages\EditTeacher ? 'Leave blank to keep current password.' : ''),
                    ])
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nip')
                    ->label('NIP')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('role_type')
                    ->label('Role Type')
                    ->badge()
                    ->state(function (Teacher $record): string {
                        if ($record->is_plh) {
                            return 'PLH';
                        }
                        if ($record->homeroomClass()->exists()) {
                            return 'Homeroom (' . $record->homeroomClass->name . ')';
                        }
                        return 'Regular';
                    })
                    ->color(fn (string $state): string => match (true) {
                        str_starts_with($state, 'Homeroom') => 'primary',
                        $state === 'PLH' => 'success',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_plh')
                    ->label('Is PLH Teacher'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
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

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTeachers::route('/'),
            'create' => Pages\CreateTeacher::route('/create'),
            'edit' => Pages\EditTeacher::route('/{record}/edit'),
        ];
    }
}
