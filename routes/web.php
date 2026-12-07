<?php

use App\Http\Controllers\AdController;
use App\Http\Controllers\Admin\AdReviewController;
use App\Http\Controllers\Admin\LeadAdminController;
use App\Http\Controllers\Admin\ListingPostReviewController;
use App\Http\Controllers\Admin\OrderAdminController;
use App\Http\Controllers\AdRatingController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ContentController;
use App\Http\Controllers\Dashboard\AdController as DashboardAdController;
use App\Http\Controllers\Dashboard\EnquiryController;
use App\Http\Controllers\Dashboard\ListingPostController;
use App\Http\Controllers\Dashboard\OverviewController;
use App\Http\Controllers\Dashboard\SavedController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\NetworkController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\OpportunityController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReelController;
use App\Http\Controllers\ServicePackageController;
use App\Http\Controllers\ServiceRequestController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\TestGatewayController;
use Illuminate\Support\Facades\Route;

Route::get('/dashboard', OverviewController::class)->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

// Public site: URLs mirror the live site so SEO is preserved.
Route::get('/', [PageController::class, 'home'])->name('home');
Route::get('/home-classic', [PageController::class, 'homeClassic'])->name('home.classic');

Route::get('/classifieds-general', [AdController::class, 'index'])->defaults('type', 'classified');
Route::get('/classifieds-jobs', [AdController::class, 'index'])->defaults('type', 'job');
Route::get('/about-us', [ContentController::class, 'about']);
Route::get('/Faq', [ContentController::class, 'faq']);
Route::get('/advertising-products', [ContentController::class, 'advertising']);
Route::get('/solutions', [ContentController::class, 'solutions']);
Route::get('/magas-network', [NetworkController::class, 'index']);
Route::get('/downloads', [ContentController::class, 'downloads']);
Route::get('/services-ala-cart', [ContentController::class, 'alaCarte']);
Route::get('/landing/{slug}', [ContentController::class, 'landing'])->where('slug', '[a-z-]+');
Route::get('/services-packages', [ServicePackageController::class, 'index']);
Route::get('/services-packages/{package}', [ServicePackageController::class, 'show']);

Route::get('/locations/{country}/states', [LocationController::class, 'states']);
Route::get('/sme', [AdController::class, 'index'])->defaults('type', 'sme');
Route::get('/pro-premium', [AdController::class, 'index'])->defaults('type', 'pro_premium');
Route::get('/pro-standard', [AdController::class, 'index'])->defaults('type', 'pro_standard');
Route::get('/whitepaper-and-pr', [BlogController::class, 'index'])->defaults('kind', 'whitepaper');
Route::post('/newsletter', [NewsletterController::class, 'store'])->middleware('throttle:5,1');
Route::get('/classifieds', fn () => redirect('/classifieds-general', 301));
Route::get('/ad/{country}/{state}/{city}/{slug}/{id}', [AdController::class, 'show'])->whereNumber('id');

Route::get('/opportunities', [OpportunityController::class, 'index']);
Route::get('/opportunities/{opportunity}', [OpportunityController::class, 'show']);

Route::get('/blog', [BlogController::class, 'index']);
Route::get('/blog/{post}', [BlogController::class, 'show']);

Route::view('/contact-us', 'pages.contact');
Route::post('/contact-us', [LeadController::class, 'contact'])->middleware('throttle:5,1');
Route::post('/enquiry-store', [LeadController::class, 'enquiry'])->middleware('throttle:5,1');
// Signed-in only, as on the live site: the form collects ID documents.
Route::middleware('auth')->group(function () {
    Route::get('/request-a-service', [ServiceRequestController::class, 'create'])->name('service-request.create');
    Route::post('/request-a-service', [ServiceRequestController::class, 'store'])->middleware('throttle:5,1')->name('service-request.store');
});
Route::get('/reels/{post}', ReelController::class)->name('reels.show');
Route::get('/sitemap.xml', SitemapController::class);

Route::get('/auth/google', [GoogleController::class, 'redirect']);
Route::get('/auth/google/callback', [GoogleController::class, 'callback']);

Route::middleware('auth')->prefix('dashboard')->name('dashboard.')->group(function () {
    Route::get('enquiries', [EnquiryController::class, 'index'])->name('enquiries.index');
    Route::post('enquiries/read-all', [EnquiryController::class, 'readAll'])->name('enquiries.read-all');
    Route::patch('enquiries/{lead}/read', [EnquiryController::class, 'toggle'])->name('enquiries.toggle');
    Route::get('saved', [SavedController::class, 'index'])->name('saved.index');
    Route::resource('ads', DashboardAdController::class)->except('show');
    Route::get('ads/{ad}/posts', [ListingPostController::class, 'index'])->name('posts.index');
    Route::post('ads/{ad}/posts', [ListingPostController::class, 'store'])->middleware('throttle:10,1')->name('posts.store');
    Route::delete('ads/{ad}/posts/{post}', [ListingPostController::class, 'destroy'])->scopeBindings()->name('posts.destroy');
    Route::get('states/{country}', [DashboardAdController::class, 'states']);
    Route::get('cities/{state}', [DashboardAdController::class, 'cities']);
});

Route::middleware('auth')->group(function () {
    Route::get('/checkout/{product}', [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post('/checkout/{product}', [CheckoutController::class, 'store'])->name('checkout.store');
    Route::post('/ads/{ad}/favorite', [AdController::class, 'favorite'])->name('ads.favorite');
    Route::post('/ads/{ad}/rate', [AdRatingController::class, 'store'])->middleware('throttle:30,1')->name('ads.rate');
    Route::get('/billing', [BillingController::class, 'index'])->name('billing.index');
    Route::get('/billing/{order}', [BillingController::class, 'show'])->name('billing.show');

    // Local payment simulator only. Never registered in production.
    if (! app()->environment('production')) {
        Route::get('/pay/test/{order}', [TestGatewayController::class, 'show'])->name('pay.test');
        Route::post('/pay/test/{order}/pay', [TestGatewayController::class, 'pay'])->name('pay.test.pay');
        Route::post('/pay/test/{order}/fail', [TestGatewayController::class, 'fail'])->name('pay.test.fail');
    }
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('ads', [AdReviewController::class, 'index'])->name('ads.index');
    Route::get('ads/{ad}', [AdReviewController::class, 'show'])->name('ads.show');
    Route::patch('ads/{ad}/approve', [AdReviewController::class, 'approve'])->name('ads.approve');
    Route::patch('ads/{ad}/reject', [AdReviewController::class, 'reject'])->name('ads.reject');

    Route::get('posts', [ListingPostReviewController::class, 'index'])->name('posts.index');
    Route::patch('posts/{post}', [ListingPostReviewController::class, 'update'])->name('posts.update');

    Route::get('orders', [OrderAdminController::class, 'index'])->name('orders.index');
    Route::get('leads', [LeadAdminController::class, 'index'])->name('leads.index');
    Route::get('leads/{lead}/files/{file}', [LeadAdminController::class, 'file'])->whereIn('file', ['id_proof', 'brochure'])->name('leads.file');
    Route::get('leads-export', [LeadAdminController::class, 'export'])->name('leads.export');
    Route::patch('leads/{lead}/toggle', [LeadAdminController::class, 'toggle'])->name('leads.toggle');
});

// Pages not built yet fall back to a placeholder.
$built = ['classifieds-general', 'classifieds-jobs', 'opportunities', 'blog', 'contact-us', 'pro-standard', 'pro-premium', 'about-us', 'Faq', 'advertising-products', 'solutions', 'magas-network', 'services-ala-cart', 'services-packages'];
foreach (array_diff(array_keys(config('magas.sections')), $built) as $slug) {
    Route::get("/$slug", [PageController::class, 'section'])->defaults('slug', $slug);
}
foreach (config('magas.services') as $slug) {
    Route::get("/$slug", [PageController::class, 'service'])->defaults('slug', $slug);
}

// Design system reference, local development only.
if (app()->environment('local')) {
    Route::view('/styleguide', 'styleguide.index');
}
