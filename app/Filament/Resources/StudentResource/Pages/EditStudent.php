<?php

namespace App\Filament\Resources\StudentResource\Pages;

use App\Filament\Resources\StudentResource;
use App\Models\User;
use App\Models\Student;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Hash;

class EditStudent extends EditRecord
{
    protected static string $resource = StudentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        /** @var Student $student */
        $student = $this->record;
        $user = $student->user;

        if (!$user) {
            $user = User::create([
                'userable_type' => Student::class,
                'userable_id' => $student->id,
                'login_identifier' => $student->nis,
                'password' => Hash::make($this->data['password'] ?? 'password'),
            ]);
        } else {
            $updateData = ['login_identifier' => $student->nis];
            if (!empty($this->data['password'])) {
                $updateData['password'] = Hash::make($this->data['password']);
            }
            $user->update($updateData);
        }
    }
}
