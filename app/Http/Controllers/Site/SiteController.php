<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\CustomizePackage;
use App\Models\TourPackage;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Http\Request;
use App\Models\ContactEnquiry;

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

    public function contact()
    {
        $subcategories = DB::table('tour_subcategories')
            ->when(Schema::hasColumn('tour_subcategories', 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'))
            ->orderBy('name')
            ->pluck('name')
            ->unique();

        return view('pages.contact', ['subcategories' => $subcategories]);
    }

    public function contactEnquiry(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150',
            'country_code' => 'nullable|string|max:8',
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9\s()+-]{6,20}$/'],
            'when' => 'nullable|string|max:50',
            'interest' => 'nullable|string|max:160',
            'message' => 'nullable|string|max:2000',
        ]);

        $enquiry = ContactEnquiry::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => empty($data['phone']) ? null : trim(($data['country_code'] ?? '') . ' ' . $data['phone']),
            'travel_when' => $data['when'] ?? null,
            'interest' => $data['interest'] ?? null,
            'message' => $data['message'] ?? null,
        ]);

        // Already saved, so a mail problem never loses the enquiry.
        try {
            Mail::send('emails.contact-enquiry', ['enquiry' => $enquiry], function ($mail) use ($enquiry) {
                $mail->to('developer@extrememedia.in')
                    ->replyTo($enquiry->email, $enquiry->name)
                    ->subject('Contact enquiry #' . $enquiry->id . ' from ' . $enquiry->name);
            });
            $enquiry->update(['emailed_at' => now()]);
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json(['ok' => true], 201);
    }

    public function customizablePackages()
    {
        return view('pages.customizable-packages', ['customPackages' => $this->customPackages()]);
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

    /** Every tour package, in the shape customize-enquiry.js reads. Day-wise options only where customize exists. */
    private function customPackages(): array
    {
        $customs = CustomizePackage::query()->active()->with('activePlaces')->get()->keyBy('tour_package_id');

        return TourPackage::query()
            ->with(['itineraries', 'images'])
            ->orderBy('title')
            ->get()
            ->reject(fn ($tour) => $tour->deleted_at)
            ->map(function ($tour) use ($customs) {
                $options = $customs->get($tour->id)?->activePlaces->groupBy('day_number') ?? collect();
                $titles = $tour->itineraries->keyBy('day_number');
                $custom = $options->isNotEmpty();
                $total = (int) max($options->keys()->max(), $titles->keys()->max()) ?: (int) $tour->days;

                return [
                    'slug' => $tour->slug ?: 'package-' . $tour->id,
                    'name' => (string) $tour->title,
                    'card' => $this->imageUrl($tour->cover_image ?: $tour->images->first()?->url),
                    'dest' => (string) ($tour->destination ?? ''),
                    'short' => (string) ($tour->short_description ?? ''),
                    'custom' => $custom,
                    'length' => $total,
                    'days' => $custom ? collect(range(1, $total))->map(fn ($day) => [
                        't' => (string) ($titles->get($day)?->title ?? ''),
                        's' => (string) ($titles->get($day)?->subtitle ?? ''),
                        // [time, text], as in the catalog. Options have no time.
                        'ev' => $options->get($day, collect())->map(fn ($p) => ['', $p->name])->values()->all(),
                    ])->all() : [],
                ];
            })
            ->sortByDesc('custom')   // customisable packages first
            ->values()
            ->all();
    }

    /** Full URLs, files inside public/ and files on the "public" disk. */
    private function imageUrl(?string $path): string
    {
        if (! $path) {
            return '';
        }
        if (preg_match('#^(https?:)?//#', $path)) {
            return $path;
        }
        $path = ltrim(str_replace('\\', '/', $path), '/');

        // asset() follows the address you are browsing, so a wrong APP_URL does not matter.
        return asset(is_file(public_path($path)) ? $path : 'storage/' . preg_replace('#^(public|storage)/#', '', $path));
    }

    private function packages(): array
    {
        return File::json(resource_path('data/packages.json'));
    }
}