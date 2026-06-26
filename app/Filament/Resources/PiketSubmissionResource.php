<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PiketSubmissionResource\Pages;
use App\Models\PiketSubmission;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PiketSubmissionResource extends Resource
{
    protected static ?string $model = PiketSubmission::class;

    protected static ?string $navigationIcon = 'heroicon-o-photo';

    protected static ?string $navigationLabel = 'Piket Submissions';

    protected static ?string $navigationGroup = 'Academic';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Grid::make(2)
                    ->schema([
                        Forms\Components\Card::make()
                            ->schema([
                                Forms\Components\TextInput::make('student_name')
                                    ->label('Submitted By')
                                    ->state(fn (PiketSubmission $record) => $record->student?->name)
                                    ->disabled(),
                                Forms\Components\TextInput::make('class_name')
                                    ->label('Class')
                                    ->state(fn (PiketSubmission $record) => $record->schoolClass?->name)
                                    ->disabled(),
                                Forms\Components\DatePicker::make('submission_date')
                                    ->disabled(),
                                Forms\Components\Grid::make(2)
                                    ->schema([
                                        Forms\Components\TextInput::make('latitude')
                                            ->disabled(),
                                        Forms\Components\TextInput::make('longitude')
                                            ->disabled(),
                                    ]),
                            ])
                            ->columnSpan(1),

                        Forms\Components\Card::make()
                            ->schema([
                                Forms\Components\TextInput::make('status')
                                    ->disabled(),
                                Forms\Components\Grid::make(2)
                                    ->schema([
                                        Forms\Components\TextInput::make('ai_score')
                                            ->label('AI Score')
                                            ->disabled(),
                                        Forms\Components\TextInput::make('final_score')
                                            ->label('Final Score')
                                            ->disabled(),
                                    ]),
                                Forms\Components\TagsInput::make('ai_findings')
                                    ->label('AI Findings')
                                    ->disabled(),
                                Forms\Components\TextInput::make('verifier_name')
                                    ->label('Verified By')
                                    ->state(fn (PiketSubmission $record) => $record->verifier?->name ?? 'N/A')
                                    ->disabled(),
                                Forms\Components\Textarea::make('notes')
                                    ->label('Verification Notes')
                                    ->disabled(),
                            ])
                            ->columnSpan(1),

                        Forms\Components\Card::make()
                            ->schema([
                                Forms\Components\FileUpload::make('photos')
                                    ->label('Classroom Photos')
                                    ->multiple()
                                    ->image()
                                    ->disabled()
                                    ->columnSpanFull(),
                            ])
                            ->columnSpan(2),
                    ])
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('schoolClass.name')
                    ->label('Class')
                    ->searchable()
                    ->sortable()
                    ->badge(),
                Tables\Columns\TextColumn::make('submission_date')
                    ->label('Date')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('student.name')
                    ->label('Student')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\ImageColumn::make('photos')
                    ->label('Photos')
                    ->stacked()
                    ->circular()
                    ->limit(3),
                Tables\Columns\TextColumn::make('ai_score')
                    ->label('AI Score')
                    ->numeric()
                    ->sortable()
                    ->alignCenter(),
                Tables\Columns\TextColumn::make('final_score')
                    ->label('Final Score')
                    ->numeric()
                    ->sortable()
                    ->alignCenter()
                    ->placeholder('N/A'),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'approved' => 'success',
                        'adjusted' => 'primary',
                        'rejected' => 'danger',
                        default => 'warning',
                    })
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('school_class_id')
                    ->label('Class')
                    ->relationship('schoolClass', 'name'),
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'approved' => 'Approved',
                        'adjusted' => 'Adjusted',
                        'rejected' => 'Rejected',
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
            ])
            ->bulkActions([
                // Read-only, no bulk delete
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
            'index' => Pages\ListPiketSubmissions::route('/'),
        ];
    }
}
