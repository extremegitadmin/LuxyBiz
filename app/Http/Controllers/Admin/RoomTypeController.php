<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RoomType;
use App\Support\SafeAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RoomTypeController extends Controller
{
    public function index()
    {
        return view('admin.room-types.index', ['types' => RoomType::orderBy('sort_order')->orderBy('id')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['code' => Str::slug((string) ($request->input('code') ?: $request->input('name')), '-')]);
        $request->validate(['code' => ['required', 'string', 'max:30', 'regex:/^[a-z0-9-]+$/', Rule::unique('room_types', 'code')]]);

        $data = $this->validated($request, null);
        $type = RoomType::create($data + ['code' => $request->input('code'), 'sort_order' => (int) RoomType::max('sort_order') + 1]);
        SafeAudit::log('room_type.created', 'Room type added', ['id' => $type->id, 'code' => $type->code]);

        return back()->with('success', 'Room type added.');
    }

    public function update(Request $request, RoomType $roomType): RedirectResponse
    {
        $roomType->update($this->validated($request, $roomType));
        SafeAudit::log('room_type.updated', 'Room type changed', ['id' => $roomType->id, 'code' => $roomType->code]);

        return back()->with('success', 'Room type saved.');
    }

    public function destroy(RoomType $roomType): RedirectResponse
    {
        if ($roomType->is_system) {
            return back()->withErrors(['delete' => 'Single Room and Twin-Sharing Room are used by the price calculation and cannot be deleted.']);
        }

        SafeAudit::log('room_type.deleted', 'Room type deleted', ['id' => $roomType->id, 'code' => $roomType->code]);
        $roomType->delete();

        return back()->with('success', 'Room type deleted.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?RoomType $existing): array
    {
        $adults = $existing?->is_system ? $existing->adults : (int) $request->input('adults', 1);

        $rules = [
            'name' => ['required', 'string', 'max:80'],
            'free_children' => ['required', 'integer', 'min:0', 'max:3'],
            'extra_child_fee' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ];
        if (! $existing?->is_system) {
            $rules['adults'] = ['required', 'integer', 'in:1,2'];
        }
        if ($adults === 2) {
            $rules['second_adult_mode'] = ['required', Rule::in(RoomType::MODES)];
            $rules['second_adult_value'] = ['required', 'numeric', 'min:0', 'max:999999'];
        }

        $data = $request->validate($rules, [
            'second_adult_mode.required' => 'Choose how the 2nd adult is priced: percentage or flat amount.',
            'second_adult_value.required' => 'Enter the 2nd adult amount.',
        ]);

        if ($adults === 2 && ($data['second_adult_mode'] ?? null) === 'percent' && (float) $data['second_adult_value'] > 100) {
            throw ValidationException::withMessages(['second_adult_value' => 'A percentage cannot be more than 100.']);
        }

        $data['adults'] = $adults;
        if ($adults !== 2) {
            $data['second_adult_mode'] = null;
            $data['second_adult_value'] = null;
        }
        if (! isset($data['sort_order'])) {
            unset($data['sort_order']);
        }
        // The two base rooms cannot be switched off: the price calculation needs them.
        $data['is_active'] = $existing?->is_system ? true : $request->boolean('is_active');

        return $data;
    }
}
