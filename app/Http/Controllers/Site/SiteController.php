<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class SiteController extends Controller
{
    public function home()
    {
        return view('pages.index', ['packages' => $this->packages()]);
    }

    public function page(string $page)
    {
        if ($page === 'index') {
            return redirect('/');
        }
        abort_unless(view()->exists("pages.$page"), 404);

        return view("pages.$page");
    }

    public function packagesJs()
    {
        $json = json_encode((object) $this->packages(), JSON_HEX_TAG);

        return response("window.LUXY_PACKAGES = $json;")->header('Content-Type', 'application/javascript');
    }

    public function enquiry(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150',
            'phone' => 'nullable|string|max:20',
            'details' => 'nullable|array|max:20',
            'details.*' => 'nullable|string|max:2000',
        ]);

        $line = json_encode(['date' => now()->toDateTimeString()] + $data);
        File::append(storage_path('app/enquiries.jsonl'), $line.PHP_EOL);

        return response()->json(['ok' => true], 201);
    }

    private function packages(): array
    {
        return File::json(resource_path('data/packages.json'));
    }
}
