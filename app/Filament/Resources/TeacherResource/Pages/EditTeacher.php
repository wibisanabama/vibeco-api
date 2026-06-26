<?php

namespace App\Filament\Resources\TeacherResource\Pages;

use App\Filament\Resources\TeacherResource;
use App\Models\User;
use App\Models\Teacher;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Hash;

class EditTeacher extends EditRecord
{
    protected static string $resource = TeacherResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        /** @var Teacher $teacher */
        $teacher = $this->record;
        $user = $teacher->user;

        if (!$user) {
            $user = User::create([
                'userable_type' => Teacher::class,
                'userable_id' => $teacher->id,
                'login_identifier' => $teacher->nip,
                'password' => Hash::make($this->data['password'] ?? 'password'),
            ]);
        } else {
            $updateData = ['login_identifier' => $teacher->nip];
            if (!empty($this->data['password'])) {
                $updateData['password'] = Hash::make($this->data['password']);
            }
            $user->update($updateData);
        }
    }
}
