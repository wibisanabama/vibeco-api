<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\Holiday;
use Illuminate\Http\Request;

class AdminSettingsController extends Controller
{
    /**
     * Get all app settings.
     */
    public function index()
    {
        $settings = AppSetting::all()->pluck('value', 'key');
        return response()->json($settings);
    }

    /**
     * List all holidays.
     */
    public function listHolidays()
    {
        $holidays = Holiday::orderBy('date', 'asc')->get();
        return response()->json($holidays);
    }

    /**
     * Create a holiday.
     */
    public function storeHoliday(Request $request)
    {
        $request->validate([
            'date' => 'required|date|unique:holidays,date',
            'name' => 'required|string|max:255',
        ]);

        $holiday = Holiday::create([
            'date' => $request->date,
            'name' => $request->name,
        ]);

        return response()->json([
            'message' => 'Holiday created successfully.',
            'holiday' => $holiday
        ], 201);
    }

    /**
     * Delete a holiday.
     */
    public function destroyHoliday($id)
    {
        $holiday = Holiday::findOrFail($id);
        $holiday->delete();

        return response()->json([
            'message' => 'Holiday deleted successfully.'
        ]);
    }

    /**
     * Update geofence settings.
     */
    public function updateGeofence(Request $request)
    {
        $request->validate([
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'radius' => 'required|numeric|min:0',
        ]);

        AppSetting::updateOrCreate(['key' => 'school_latitude'], ['value' => number_format($request->latitude, 6, '.', '')]);
        AppSetting::updateOrCreate(['key' => 'school_longitude'], ['value' => number_format($request->longitude, 6, '.', '')]);
        AppSetting::updateOrCreate(['key' => 'school_radius'], ['value' => (string) $request->radius]);

        return response()->json([
            'message' => 'Geofence settings updated successfully.',
            'settings' => [
                'school_latitude' => number_format($request->latitude, 6, '.', ''),
                'school_longitude' => number_format($request->longitude, 6, '.', ''),
                'school_radius' => $request->radius,
            ]
        ]);
    }

    /**
     * Update upload time window.
     */
    public function updateTimeWindow(Request $request)
    {
        $request->validate([
            'start_time' => 'required|string|regex:/^\d{2}:\d{2}(:\d{2})?$/',
            'end_time' => 'required|string|regex:/^\d{2}:\d{2}(:\d{2})?$/',
        ]);

        AppSetting::updateOrCreate(['key' => 'upload_start_time'], ['value' => $request->start_time]);
        AppSetting::updateOrCreate(['key' => 'upload_end_time'], ['value' => $request->end_time]);

        return response()->json([
            'message' => 'Upload time window updated successfully.',
            'settings' => [
                'upload_start_time' => $request->start_time,
                'upload_end_time' => $request->end_time,
            ]
        ]);
    }
}
