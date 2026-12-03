<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DestinationController;
use App\Http\Controllers\Admin\FaqController;
use App\Http\Controllers\Admin\GalleryCategoryController;
use App\Http\Controllers\Admin\GalleryImageController;
use App\Http\Controllers\Admin\InvoiceController;
use App\Http\Controllers\Admin\InquiryController;
use App\Http\Controllers\Admin\PackageBuilderController;
use App\Http\Controllers\Admin\PackageController as AdminPackageController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\TaxiRouteController;
use App\Http\Controllers\Admin\TestimonialController;
use App\Http\Controllers\Admin\VehicleCapacityController;
use App\Http\Controllers\Admin\VehicleController;
use App\Http\Controllers\Admin\VehicleTypeController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\TaxiController;
use App\Models\Setting;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::post('/inquiry', [HomeController::class, 'storeInquiry'])->name('inquiry.store');
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/taxi', [TaxiController::class, 'index'])->name('taxi');
Route::get('/packages', [PackageController::class, 'index'])->name('packages');
Route::get('/package-{slug}', [PackageController::class, 'show'])->name('package.show');
Route::get('/gallery', [GalleryController::class, 'index'])->name('gallery');
Route::get('/about', function () {
    $settings = Setting::current();
    return view('about', compact('settings'));
})->name('about');
Route::get('/contact', function () {
    $settings = Setting::current();
    return view('contact', compact('settings'));
})->name('contact');

Route::get('/storage-link', function () {
    $options = request()->boolean('force') ? ['--force' => true] : [];
    Artisan::call('storage:link', $options);
    $output = trim(Artisan::output());

    return response('<pre>' . ($output !== '' ? $output : 'The storage:link command has executed successfully.') . '</pre>');
})->name('storage.link');

Route::get('/storage:link', function () {
    $options = request()->boolean('force') ? ['--force' => true] : [];
    Artisan::call('storage:link', $options);
    $output = trim(Artisan::output());

    return response('<pre>' . ($output !== '' ? $output : 'The storage:link command has executed successfully.') . '</pre>');
});

Route::get('/storage-unlink', function () {
    Artisan::call('storage:unlink');
    $output = trim(Artisan::output());

    return response('<pre>' . ($output !== '' ? $output : 'The storage:unlink command has executed successfully.') . '</pre>');
})->name('storage.unlink');

Route::get('/storage:unlink', function () {
    Artisan::call('storage:unlink');
    $output = trim(Artisan::output());

    return response('<pre>' . ($output !== '' ? $output : 'The storage:unlink command has executed successfully.') . '</pre>');
});

Route::get('/migrate', function () {
    try {
        $options = ['--force' => true];
        if (request()->has('status')) {
            $exitCode = Artisan::call('migrate:status');
        } else {
            $exitCode = Artisan::call('migrate', $options);
        }
        $output = trim(Artisan::output());

        return response('<pre>' . ($output !== '' ? $output : ($exitCode === 0 ? 'Migrations executed successfully.' : 'Migration failed.')) . '</pre>', $exitCode === 0 ? 200 : 500);
    } catch (\Throwable $e) {
        return response('<pre>Migration Error: ' . $e->getMessage() . '</pre>', 500);
    }
})->withoutMiddleware('web')->name('migrate');

Route::get('/migrate-status', function () {
    try {
        $exitCode = Artisan::call('migrate:status');
        $output = trim(Artisan::output());

        return response('<pre>' . ($output !== '' ? $output : 'No migration status output.') . '</pre>', $exitCode === 0 ? 200 : 500);
    } catch (\Throwable $e) {
        return response('<pre>Migration Status Error: ' . $e->getMessage() . '</pre>', 500);
    }
})->withoutMiddleware('web')->name('migrate.status');

Route::get('/seed-taxi-routes', function () {
    try {
        $exitCode = Artisan::call('db:seed', [
            '--class' => 'Database\\Seeders\\TaxiRouteSeeder',
            '--force' => true,
        ]);
        $output = trim(Artisan::output());

        return response('<pre>' . ($output !== '' ? $output : 'Taxi routes and vehicle fares seeded successfully.') . '</pre>', $exitCode === 0 ? 200 : 500);
    } catch (\Throwable $e) {
        return response('<pre>Seeding Error: ' . $e->getMessage() . '</pre>', 500);
    }
})->withoutMiddleware('web')->name('seed.taxi_routes');

Route::get('/view-clear', function () {
    try {
        $exitCode = Artisan::call('view:clear');
        $output = trim(Artisan::output());

        return response('<pre>' . ($output !== '' ? $output : 'Blade views cache cleared successfully.') . '</pre>', $exitCode === 0 ? 200 : 500);
    } catch (\Throwable $e) {
        return response('<pre>View Clear Error: ' . $e->getMessage() . '</pre>', 500);
    }
})->withoutMiddleware('web')->name('view.clear');

Route::get('/optimize-clean', function () {
    try {
        $exitCode = Artisan::call('optimize:clear');
        $output = trim(Artisan::output());
        $message = $exitCode === 0 ? 'Optimization caches cleared successfully.' : 'Unable to clear optimization caches.';

        return response($output !== '' ? $output : $message, $exitCode === 0 ? 200 : 500)
            ->header('Content-Type', 'text/plain; charset=UTF-8')
            ->header('Cache-Control', 'no-store');
    } catch (\Throwable $exception) {
        report($exception);

        return response('Unable to clear optimization caches.', 500);
    }
})->withoutMiddleware('web')->name('optimize.clear');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [AuthController::class, 'create'])->name('login');
        Route::post('login', [AuthController::class, 'store'])->name('login.store');
    });

    Route::middleware(['auth', 'auth.session'])->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::post('logout', [AuthController::class, 'destroy'])->name('logout');
        Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::put('profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
        Route::get('settings', [SettingsController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [SettingsController::class, 'update'])->name('settings.update');
        Route::get('routes/data', [TaxiRouteController::class, 'data'])->name('routes.data');
        Route::resource('routes', TaxiRouteController::class)->except('show')->parameters(['routes' => 'taxiRoute']);
        Route::get('vehicles/data', [VehicleController::class, 'data'])->name('vehicles.data');
        Route::resource('vehicles', VehicleController::class)->except('show');
        Route::get('vehicle-types/data', [VehicleTypeController::class, 'data'])->name('vehicle-types.data');
        Route::resource('vehicle-types', VehicleTypeController::class)->except('show')->parameters(['vehicle-types' => 'vehicleType']);
        Route::get('vehicle-capacities/data', [VehicleCapacityController::class, 'data'])->name('vehicle-capacities.data');
        Route::resource('vehicle-capacities', VehicleCapacityController::class)->except('show')->parameters(['vehicle-capacities' => 'vehicleCapacity']);
        Route::get('faqs/data', [FaqController::class, 'data'])->name('faqs.data');
        Route::resource('faqs', FaqController::class)->except('show');
        Route::get('destinations/data', [DestinationController::class, 'data'])->name('destinations.data');
        Route::resource('destinations', DestinationController::class)->except('show');
        Route::post('gallery-categories/reorder', [GalleryCategoryController::class, 'reorder'])->name('gallery-categories.reorder');
        Route::resource('gallery-categories', GalleryCategoryController::class)->except(['show', 'create', 'edit'])->parameters(['gallery-categories' => 'galleryCategory']);
        Route::get('gallery-images/data', [GalleryImageController::class, 'data'])->name('gallery-images.data');
        Route::resource('gallery-images', GalleryImageController::class)->except('show')->parameters(['gallery-images' => 'galleryImage']);
        Route::get('packages/data', [AdminPackageController::class, 'data'])->name('packages.data');
        Route::resource('packages', AdminPackageController::class)->except('show');
        Route::get('testimonials/data', [TestimonialController::class, 'data'])->name('testimonials.data');
        Route::resource('testimonials', TestimonialController::class)->except('show');
        Route::get('inquiries/data', [InquiryController::class, 'data'])->name('inquiries.data');
        Route::resource('inquiries', InquiryController::class)->only(['index', 'show', 'update', 'destroy']);
        Route::get('custom-packages/data', [PackageBuilderController::class, 'data'])->name('custom-packages.data');
        Route::get('custom-packages/{customPackage}/pdf', [PackageBuilderController::class, 'downloadPdf'])->name('custom-packages.pdf');
        Route::resource('custom-packages', PackageBuilderController::class)->except('show')->parameters(['custom-packages' => 'customPackage']);
        Route::get('invoices/data', [InvoiceController::class, 'data'])->name('invoices.data');
        Route::get('invoices/{invoice}/pdf', [InvoiceController::class, 'downloadPdf'])->name('invoices.pdf');
        Route::resource('invoices', InvoiceController::class)->except('show');
    });
});
