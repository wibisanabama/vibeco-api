<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SchoolClassResource\Pages;
use App\Models\SchoolClass;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class SchoolClassResource extends Resource
{
    protected static ?string $model = SchoolClass::class;

    protected static ?string $navigationIcon = 'heroicon-o-home';

    protected static ?string $navigationLabel = 'School Classes';

    protected static ?string $navigationGroup = 'Academic';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Card::make()
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Class Name')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->placeholder('e.g. 10-A')
                            ->maxLength(50),
                        Forms\Components\Select::make('homeroom_teacher_id')
                            ->label('Homeroom Teacher')
                            ->relationship('homeroomTeacher', 'name')
                            ->searchable()
                            ->preload()
                            ->nullable()
                            ->helperText('Assign a teacher as the homeroom advisor for this class.'),
                    ])
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Class Name')
                    ->searchable()
                    ->sortable()
                    ->badge(),
                Tables\Columns\TextColumn::make('grade_level')
                    ->label('Grade Level')
                    ->state(function (SchoolClass $record): string {
                        preg_match('/^\d+/', $record->name, $matches);
                        return $matches[0] ?? 'N/A';
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('homeroomTeacher.name')
                    ->label('Homeroom Teacher')
                    ->searchable()
                    ->sortable()
                    ->placeholder('None Assigned'),
                Tables\Columns\TextColumn::make('students_count')
                    ->label('Students Count')
                    ->counts('students')
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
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
            'index' => Pages\ListSchoolClasses::route('/'),
            'create' => Pages\CreateSchoolClass::route('/create'),
            'edit' => Pages\EditSchoolClass::route('/{record}/edit'),
        ];
    }
}
