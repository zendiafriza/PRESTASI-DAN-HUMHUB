<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ExpansionApiController;
use App\Http\Controllers\GamificationController;
use App\Http\Controllers\HumhubController;
use App\Http\Controllers\HumhubSuperAppController;
use App\Http\Controllers\PrestasiController;
use App\Http\Controllers\PrestasiGameController;
use App\Http\Controllers\SparkApiController;
use App\Services\AppSite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public Authentication Routes (strictly branded per standalone website)
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Protected Application Routes
Route::middleware('auth')->group(function () {
    Route::get('/', function (Request $request) {
        $site = AppSite::current($request);
        if (! $request->user()->canAccessHub($site)) {
            auth()->logout();
            return redirect('/login')->withErrors(['login' => 'Akun Anda tidak memiliki akses ke situs ini.']);
        }
        return view('app', ['site' => $site]);
    })->name('home');

    Route::prefix('api')->group(function () {
        Route::get('/bootstrap', [SparkApiController::class, 'bootstrap']);
        Route::get('/expansion', [ExpansionApiController::class, 'summary']);
        Route::post('/notifications/read-all', [SparkApiController::class, 'markAllNotificationsRead']);
        Route::post('/notifications/{notification}/read', [SparkApiController::class, 'markNotificationRead']);

        // PRESTASI Standalone API (LMS v5 + Gamifikasi)
        Route::prefix('prestasi')->group(function () {
            Route::post('/courses', function (Request $request, PrestasiController $c) {
                abort_unless(AppSite::current($request) === 'prestasi', 404);
                return $c->storeCourse($request);
            });
            Route::post('/courses/{course}/enroll', function (Request $request, PrestasiController $c, $course) {
                abort_unless(AppSite::current($request) === 'prestasi', 404);
                return $c->enroll($request, \App\Models\Course::findOrFail($course));
            });
            Route::post('/courses/{course}/bookmark', function (Request $request, PrestasiController $c, $course) {
                abort_unless(AppSite::current($request) === 'prestasi', 404);
                return $c->toggleBookmark($request, \App\Models\Course::findOrFail($course));
            });
            Route::post('/courses/{course}/modules/{module}/toggle', function (Request $request, PrestasiController $c, $course, $module) {
                abort_unless(AppSite::current($request) === 'prestasi', 404);
                return $c->toggleModule($request, \App\Models\Course::findOrFail($course), \App\Models\CourseModule::findOrFail($module));
            });
            Route::post('/courses/{course}/quiz', function (Request $request, PrestasiController $c, $course) {
                abort_unless(AppSite::current($request) === 'prestasi', 404);
                return $c->submitQuiz($request, \App\Models\Course::findOrFail($course));
            });
            Route::post('/webinars/{webinar}/toggle', function (Request $request, PrestasiController $c, $webinar) {
                abort_unless(AppSite::current($request) === 'prestasi', 404);
                return $c->toggleWebinar($request, \App\Models\Webinar::findOrFail($webinar));
            });
            Route::post('/competencies', function (Request $request, ExpansionApiController $c) {
                abort_unless(AppSite::current($request) === 'prestasi', 404);
                return $c->updateCompetency($request);
            });
            Route::post('/org-certs/{id}/doc', function (Request $request, ExpansionApiController $c, int $id) {
                abort_unless(AppSite::current($request) === 'prestasi', 404);
                return $c->toggleOrgDoc($request, $id);
            });
            Route::post('/lsp/{id}/register', function (Request $request, ExpansionApiController $c, int $id) {
                abort_unless(AppSite::current($request) === 'prestasi', 404);
                return $c->registerLsp($request, $id);
            });
            Route::post('/pool/{id}/invite', function (Request $request, ExpansionApiController $c, int $id) {
                abort_unless(AppSite::current($request) === 'prestasi', 404);
                return $c->toggleInviteExpert($request, $id);
            });
            Route::post('/jobs/{id}/apply', function (Request $request, ExpansionApiController $c, int $id) {
                abort_unless(AppSite::current($request) === 'prestasi', 404);
                return $c->applyJob($request, $id);
            });
            Route::post('/mitra-programs/{id}/apply', function (Request $request, ExpansionApiController $c, int $id) {
                abort_unless(AppSite::current($request) === 'prestasi', 404);
                return $c->applyMitraProgram($request, $id);
            });

            // Gamifikasi PRESTASI
            Route::get('/gamification', function (Request $request, GamificationController $c) {
                abort_unless(AppSite::current($request) === 'prestasi', 404);
                return $c->status($request);
            });
            Route::post('/gamification/checkin', function (Request $request, GamificationController $c) {
                abort_unless(AppSite::current($request) === 'prestasi', 404);
                return $c->dailyCheckIn($request);
            });
            Route::post('/gamification/quests/{id}/claim', function (Request $request, GamificationController $c, int $id) {
                abort_unless(AppSite::current($request) === 'prestasi', 404);
                return $c->claimQuest($request, $id);
            });
            Route::post('/gamification/rewards/{id}/redeem', function (Request $request, GamificationController $c, int $id) {
                abort_unless(AppSite::current($request) === 'prestasi', 404);
                return $c->redeemReward($request, $id);
            });
            Route::post('/gamification/title', function (Request $request, GamificationController $c) {
                abort_unless(AppSite::current($request) === 'prestasi', 404);
                return $c->equipTitle($request);
            });

            // Video + Quizizz Game (All-in-One Session)
            Route::get('/games', function (Request $request, PrestasiGameController $c) {
                abort_unless(AppSite::current($request) === 'prestasi', 404);
                return $c->index($request);
            });
            Route::post('/games', function (Request $request, PrestasiGameController $c) {
                abort_unless(AppSite::current($request) === 'prestasi', 404);
                return $c->storeSession($request);
            });
            Route::post('/games/{id}/complete', function (Request $request, PrestasiGameController $c, int $id) {
                abort_unless(AppSite::current($request) === 'prestasi', 404);
                return $c->complete($request, $id);
            });
        });

        // HumHub Standalone API (Humanitarian Hub v15)
        Route::prefix('humhub')->group(function () {
            Route::post('/sitreps', function (Request $request, HumhubController $c) {
                abort_unless(AppSite::current($request) === 'humhub', 404);
                return $c->storeSitrep($request);
            });
            Route::post('/marketplace', function (Request $request, HumhubController $c) {
                abort_unless(AppSite::current($request) === 'humhub', 404);
                return $c->storeMarketplace($request);
            });
            Route::post('/marketplace/{item}/approve', function (Request $request, HumhubController $c, $item) {
                abort_unless(AppSite::current($request) === 'humhub', 404);
                return $c->approveMarketplace($request, \App\Models\MarketplaceItem::findOrFail($item));
            });
            Route::post('/marketplace/{item}/match', function (Request $request, HumhubController $c, $item) {
                abort_unless(AppSite::current($request) === 'humhub', 404);
                return $c->matchMarketplace($request, \App\Models\MarketplaceItem::findOrFail($item));
            });
            Route::post('/threads', function (Request $request, HumhubController $c) {
                abort_unless(AppSite::current($request) === 'humhub', 404);
                return $c->storeThread($request);
            });
            Route::post('/threads/{thread}/reply', function (Request $request, HumhubController $c, $thread) {
                abort_unless(AppSite::current($request) === 'humhub', 404);
                return $c->storeReply($request, \App\Models\ClusterThread::findOrFail($thread));
            });
            Route::post('/feedback', function (Request $request, HumhubController $c) {
                abort_unless(AppSite::current($request) === 'humhub', 404);
                return $c->storeFeedback($request);
            });
            Route::post('/units/{code}/hybrid', function (Request $request, ExpansionApiController $c, string $code) {
                abort_unless(AppSite::current($request) === 'humhub', 404);
                return $c->updateUnitHybrid($request, $code);
            });
            Route::post('/signals/{id}/triage', function (Request $request, ExpansionApiController $c, int $id) {
                abort_unless(AppSite::current($request) === 'humhub', 404);
                return $c->triageSignal($request, $id);
            });
            Route::post('/er/{id}/check', function (Request $request, ExpansionApiController $c, int $id) {
                abort_unless(AppSite::current($request) === 'humhub', 404);
                return $c->toggleErCheck($request, $id);
            });

            // HumHub Super-App (Gojek × Tokopedia × Shopee × Lalamove × Vendor Center)
            Route::get('/superapp', function (Request $request, HumhubSuperAppController $c) {
                abort_unless(AppSite::current($request) === 'humhub', 404);
                return $c->overview($request);
            });
            Route::post('/cart/add', function (Request $request, HumhubSuperAppController $c) {
                abort_unless(AppSite::current($request) === 'humhub', 404);
                return $c->addToCart($request);
            });
            Route::post('/cart/{id}/update', function (Request $request, HumhubSuperAppController $c, int $id) {
                abort_unless(AppSite::current($request) === 'humhub', 404);
                return $c->updateCartItem($request, $id);
            });
            Route::delete('/cart/{id}', function (Request $request, HumhubSuperAppController $c, int $id) {
                abort_unless(AppSite::current($request) === 'humhub', 404);
                return $c->removeCartItem($request, $id);
            });
            Route::post('/checkout', function (Request $request, HumhubSuperAppController $c) {
                abort_unless(AppSite::current($request) === 'humhub', 404);
                return $c->checkout($request);
            });
            Route::post('/orders/{id}/status', function (Request $request, HumhubSuperAppController $c, int $id) {
                abort_unless(AppSite::current($request) === 'humhub', 404);
                return $c->updateOrderStatus($request, $id);
            });
            Route::post('/products/{id}/review', function (Request $request, HumhubSuperAppController $c, int $id) {
                abort_unless(AppSite::current($request) === 'humhub', 404);
                return $c->storeReview($request, $id);
            });
            Route::post('/shipments', function (Request $request, HumhubSuperAppController $c) {
                abort_unless(AppSite::current($request) === 'humhub', 404);
                return $c->createShipment($request);
            });
            Route::post('/shipments/{id}/advance', function (Request $request, HumhubSuperAppController $c, int $id) {
                abort_unless(AppSite::current($request) === 'humhub', 404);
                return $c->advanceShipment($request, $id);
            });
            Route::post('/vendor/register', function (Request $request, HumhubSuperAppController $c) {
                abort_unless(AppSite::current($request) === 'humhub', 404);
                return $c->registerVendor($request);
            });
            Route::post('/vendor/products', function (Request $request, HumhubSuperAppController $c) {
                abort_unless(AppSite::current($request) === 'humhub', 404);
                return $c->storeProduct($request);
            });
            Route::post('/vendor/products/{id}', function (Request $request, HumhubSuperAppController $c, int $id) {
                abort_unless(AppSite::current($request) === 'humhub', 404);
                return $c->updateProduct($request, $id);
            });
            Route::delete('/vendor/products/{id}', function (Request $request, HumhubSuperAppController $c, int $id) {
                abort_unless(AppSite::current($request) === 'humhub', 404);
                return $c->deleteProduct($request, $id);
            });
            Route::post('/vendor/order-items/{id}/status', function (Request $request, HumhubSuperAppController $c, int $id) {
                abort_unless(AppSite::current($request) === 'humhub', 404);
                return $c->updateSellerOrderItem($request, $id);
            });
        });
    });
});
