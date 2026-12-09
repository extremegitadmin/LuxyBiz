<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Promocode;
use App\Support\Audit;

class PromocodeController extends Controller
{
    public function index()
    {
        return view('admin.promocode.index', ['options' => Promocode::orderBy('id')->get()]);
    }

    public function store(Request $request)
    {
        $option = Promocode::create($this->validated($request));
        Audit::log('promocode.created', $option);

        return redirect()->back()->with('success', "Promo code added");
    }

    public function update(Request $request, Promocode $option)
    {
        $option->update($this->validated($request));
        Audit::log('promocode.updated', $option);

        return redirect()->back()->with('success', 'Promo code Option saved.');
    }

    public function destroy(Promocode $option)
    {
        Audit::log('prmocode.deleted', $option, ['label' => $option->label]);
        $option->delete();

        return redirect()->back()->with('success', 'Insurance Option deleted.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'price' => ['nullable', 'numeric', 'min:0', 'max:999999'],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        
        return $data;
    }
}
