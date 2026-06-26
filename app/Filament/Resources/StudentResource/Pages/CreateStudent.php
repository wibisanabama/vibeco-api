<?php

namespace App\Filament\Resources\StudentResource\Pages;

use App\Filament\Resources\StudentResource;
use App\Models\User;
use App\Models\Student;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Hash;

class CreateStudent extends CreateRecord
{
    protected static string $resource = StudentResource::class;

    protected function afterCreate(): void
    {
        /** @var Student $student */
        $student = $this->record;
        $password = $this->data['password'] ?? 'password';

        User::create([
            'userable_type' => Student::class,
            'userable_id' => $student->id,
            'login_identifier' => $student->nis,
            'password' => Hash::make($password),
        ]);
    }
}
