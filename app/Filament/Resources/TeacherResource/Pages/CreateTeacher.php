<?php

namespace App\Filament\Resources\TeacherResource\Pages;

use App\Filament\Resources\TeacherResource;
use App\Models\User;
use App\Models\Teacher;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Hash;

class CreateTeacher extends CreateRecord
{
    protected static string $resource = TeacherResource::class;

    protected function afterCreate(): void
    {
        /** @var Teacher $teacher */
        $teacher = $this->record;
        $password = $this->data['password'] ?? 'password';

        User::create([
            'userable_type' => Teacher::class,
            'userable_id' => $teacher->id,
            'login_identifier' => $teacher->nip,
            'password' => Hash::make($password),
        ]);
    }
}
