<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AttendanceLocation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceLocationController extends Controller
{
    public function index(): View
    {
        $locations = AttendanceLocation::query()
            ->withCount('records')
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        return view('admin.attendance.locations', compact('locations'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validated($request);

        AttendanceLocation::create([
            ...$validated,
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('admin.attendance.locations.index')
            ->with('success', 'Attendance location added.');
    }

    public function update(Request $request, AttendanceLocation $location): RedirectResponse
    {
        $location->update($this->validated($request));

        return redirect()->route('admin.attendance.locations.index')
            ->with('success', 'Attendance location updated.');
    }

    public function toggle(AttendanceLocation $location): RedirectResponse
    {
        $location->update(['is_active' => ! $location->is_active]);

        return redirect()->route('admin.attendance.locations.index')
            ->with('success', $location->is_active
                ? 'Attendance location activated.'
                : 'Attendance location deactivated. Clock in there is no longer allowed.');
    }

    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'radius_meters' => ['required', 'integer', 'min:10', 'max:5000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        return $validated;
    }
}
