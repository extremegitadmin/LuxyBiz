<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HealthIntakeMaster;
use App\Support\SafeAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HealthIntakeMasterController extends Controller
{
    public function edit()
    {
        return view('admin.health-intake-master.edit', ['master' => HealthIntakeMaster::current()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate(['content' => ['nullable', 'string', 'max:5000']]);
        HealthIntakeMaster::current()->update(['content' => $data['content'] ?? null]);
        SafeAudit::log('health_intake_master.updated', 'Health & intake master text changed');   // the text itself is not written to the log

        return back()->with('success', 'Health & intake text saved.');
    }
}
