<?php 
    use Illuminate\Http\Request;
    use Illuminate\Support\Facades\Route;
    use App\Http\Controllers\Site\TourPageController;
    use App\Support\TourCatalog;

    Route::view('/', 'pages.index')->name('home');
    Route::view('/about', 'pages.about')->name('about');
    Route::view('/account', 'pages.account')->name('account');
    Route::view('/auth', 'pages.auth')->name('auth');
    Route::get('/auth/google', [\App\Http\Controllers\Site\GoogleAuthController::class, 'redirect'])->middleware('throttle:20,1')->name('auth.google');
    Route::get('/auth/google/callback', [\App\Http\Controllers\Site\GoogleAuthController::class, 'callback'])->middleware('throttle:20,1')->name('auth.google.callback');
    Route::view('/booking', 'pages.booking')->name('booking');
    Route::view('/booking-details', 'pages.booking-details')->name('booking-details');
    Route::view('/cancel-booking', 'pages.cancel-booking')->name('cancel-booking');
    Route::view('/contact', 'pages.contact')->name('contact');
    Route::view('/customizable-packages', 'pages.customizable-packages')->name('customizable-packages');
    Route::view('/combo-package', 'pages.combo-package')->name('combo-package');
    Route::get('/contact', [\App\Http\Controllers\Site\SiteController::class, 'contact'])->name('contact');
    Route::post('/contact', [\App\Http\Controllers\Site\SiteController::class, 'contactEnquiry'])->middleware('throttle:5,1')->name('contact.send');
    Route::get('/customizable-packages', [\App\Http\Controllers\Site\SiteController::class, 'customizablePackages'])->name('customizable-packages');
    Route::post('/customize-enquiry', \App\Http\Controllers\Site\CustomizeEnquirySubmitController::class)->middleware('throttle:5,1')->name('customize-enquiry');
    Route::view('/dashboard', 'pages.dashboard')->name('dashboard');
    Route::view('/documents', 'pages.documents')->name('documents');
    Route::view('/journeys', 'pages.journeys')->name('journeys');
    Route::view('/my-bookings', 'pages.my-bookings')->name('my-bookings');
    Route::view('/packages', 'pages.packages')->name('packages');

    Route::view('/privacy-policy', 'pages.privacy-policy')->name('privacypolicy');
    Route::view('/terms-and-conditions', 'pages.terms-and-conditions')->name('termsconditions');
    Route::view('/cancellation-policy', 'pages.cancellation-policy')->name('cancellationpolicy');

    // Tour pages.
    Route::controller(TourPageController::class)->prefix('packages/{category}')->group(function () {
        Route::get('/', 'listing')->name('packages.category');
        Route::get('/region/{subcategory}', 'listing')->name('packages.region');
        Route::get('/{package}', 'show')->name('packages.show');
        Route::get('/{package}/tiers', 'tiers')->name('packages.tiers');
        Route::get('/{package}/tiers/{tier}', 'tier')->name('packages.tier');
    });
    Route::view('/booking/{package}/{tier?}', 'pages.booking')->name('booking.package');

    // Old "?" addresses forward to the clean ones.
    foreach (['travel-packages' => 'travel', 'wellness-packages' => 'wellness', 'travel-wellness-combos' => 'combo'] as $old => $type) {
        Route::get("/{$old}", function () use ($type) {
            $category = \App\Models\TourCategory::active()->ordered()->get()->first(fn ($c) => TourCatalog::type($c) === $type);

            return $category ? redirect(TourCatalog::listingUrl($category)) : redirect()->route('packages');
        })->name($old);
    }

    foreach (['package-tiers', 'tour-detail', 'wellness-package', 'combo-package'] as $old) {
        Route::get("/{$old}", function (Request $request) {
            $slug = $request->query('package', $request->query('combo'));
            $package = TourCatalog::packages()->firstWhere('slug', $slug);

            return $package ? redirect(TourCatalog::url($package)) : redirect()->route('packages');
        })->name($old);
    }

    // Retired pages: forward old links to where they live now.
    Route::get('/customize', fn () => redirect()->route('customizable-packages'))->name('customize');

    Route::get('/combo-tiers', fn (Request $request) => $request->filled('combo')
        ? redirect()->route('combo-package', ['combo' => $request->query('combo')])
        : redirect()->route('travel-wellness-combos'))->name('combo-tiers');

    Route::get('/wellness-tiers', fn (Request $request) => $request->filled('package')
        ? redirect()->route('wellness-package', ['package' => $request->query('package')])
        : redirect()->route('wellness-packages'))->name('wellness-tiers');

    Route::get('/wellness-booking', function (Request $request) {
        $days = (int) $request->query('days') ?: 7;

        if ($request->query('type') === 'combo' && $request->filled('package')) {
            $query = ['package' => $request->query('package'), 'wellness' => $days];
        } else {
            $nearest = array_reduce([3, 5, 7, 10, 14], fn ($a, $b) => abs($b - $days) < abs($a - $days) ? $b : $a, 3);
            $query = ['package' => "ayurveda-{$nearest}-day"];
        }

        return redirect()->route('booking', $query + $request->only('tier', 'traveller'));
    })->name('wellness-booking');

    // Old static URLs such as /about.html keep working.
    Route::get('/{page}.html', function (Request $request, string $page) {
        $name = $page === 'index' ? 'home' : $page;
        abort_unless(Route::has($name), 404);

        return redirect()->route($name, $request->query(), 301);
    })->where('page', '[a-z-]+');