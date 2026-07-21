<?php

namespace App\Services;

use App\Models\Student;
use App\Models\AppSetting;
use App\Models\Holiday;
use App\Models\PiketTeam;
use Carbon\Carbon;

class SubmissionValidationService
{
    
    public function validate(Student $student, float $latitude, float $longitude, ?Carbon $dateTime = null): array
    {
        $dateTime = $dateTime ? $dateTime->copy()->setTimezone('Asia/Jakarta') : Carbon::now('Asia/Jakarta');
        $dateStr = $dateTime->toDateString();
        $timeStr = $dateTime->format('H:i:s');

        
        if ($dateTime->isSunday()) {
            $isOnDutySunday = PiketTeam::where('student_id', $student->id)
                ->where('day_of_week', 'Sunday')
                ->exists();
            if (!$isOnDutySunday) {
                return [
                    'valid' => false,
                    'message' => 'Piket submissions are not allowed on Sundays.'
                ];
            }
        }

        
        $isHoliday = Holiday::whereDate('date', $dateStr)->exists();
        if ($isHoliday) {
            return [
                'valid' => false,
                'message' => 'Piket submissions are not allowed on holidays.'
            ];
        }

        
        $dayOfWeek = $dateTime->format('l'); 
        $isOnDuty = PiketTeam::where('student_id', $student->id)
            ->where('day_of_week', $dayOfWeek)
            ->exists();

        if (!$isOnDuty) {
            return [
                'valid' => false,
                'message' => "You are not scheduled for piket duty on {$dayOfWeek}."
            ];
        }

        
        $startTimeStr = AppSetting::where('key', 'upload_start_time')->value('value')
            ?? AppSetting::where('key', 'piket_start_time')->value('value')
            ?? '06:00';
        $endTimeStr = AppSetting::where('key', 'upload_end_time')->value('value')
            ?? AppSetting::where('key', 'piket_end_time')->value('value')
            ?? '08:00';

        $startTime = Carbon::parse($startTimeStr, 'Asia/Jakarta')->format('H:i:s');
        $endTime = Carbon::parse($endTimeStr, 'Asia/Jakarta')->format('H:i:s');
        $currentTime = $dateTime->format('H:i:s');

        if ($currentTime < $startTime || $currentTime > $endTime) {
            return [
                'valid' => false,
                'message' => "Piket upload is only allowed between {$startTimeStr} and {$endTimeStr}."
            ];
        }

        
        $schoolLat = (float) (AppSetting::where('key', 'school_latitude')->value('value') ?? -6.826834);
        $schoolLng = (float) (AppSetting::where('key', 'school_longitude')->value('value') ?? 107.137322);
        $radius = (float) (AppSetting::where('key', 'school_radius')->value('value') ?? 100.0); 

        $distance = $this->calculateDistance($latitude, $longitude, $schoolLat, $schoolLng);

        if ($radius <= 0.0 || $distance > $radius) {
            return [
                'valid' => false,
                'message' => sprintf("You are too far from school (distance: %.2fm, maximum: %.2fm).", $distance, $radius)
            ];
        }

        return [
            'valid' => true
        ];
    }

    
    private function calculateDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000; 

        $latFrom = deg2rad($lat1);
        $lonFrom = deg2rad($lon1);
        $latTo = deg2rad($lat2);
        $lonTo = deg2rad($lon2);

        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $angle = 2 * asin(sqrt(pow(sin($latDelta / 2), 2) +
            cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)));

        return $angle * $earthRadius;
    }
}
