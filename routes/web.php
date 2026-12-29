<?php

use App\Http\Controllers\AdminCrudController;
use App\Http\Controllers\AiAssistantController;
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
Route::post('/register', [AuthController::class, 'register'])->name('register.post');
Route::get('/auth/google', [AuthController::class, 'redirectToGoogle'])->name('auth.google');
Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');
Route::post('/auth/gmail-login', [AuthController::class, 'gmailLocalLogin'])->name('auth.gmail.local');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
Route::get('/lang/{locale}', [AuthController::class, 'switchLang'])->name('lang.switch');
Route::get('/csrf-token', function () {
    return response()->json(['token' => csrf_token()])
        ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
})->name('csrf.refresh');

// Protected Application Routes
Route::middleware('auth')->group(function () {
    Route::get('/', function (Request $request) {
        $site = AppSite::current($request);
        if (! $request->user()->canAccessHub($site)) {
            auth()->logout();
            return redirect('/login')->withErrors(['login' => 'Akun Anda tidak memiliki akses ke situs ini.']);
        }
        return response()
            ->view('app', ['site' => $site])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache');
    })->name('home');

    Route::prefix('api')->group(function () {
        Route::get('/bootstrap', [SparkApiController::class, 'bootstrap']);
        Route::get('/expansion', [ExpansionApiController::class, 'summary']);
        Route::post('/notifications/read-all', [SparkApiController::class, 'markAllNotificationsRead']);
        Route::post('/notifications/{notification}/read', [SparkApiController::class, 'markNotificationRead']);

        // Shared Admin Users CRUD (strictly guarded by site admin RBAC)
        Route::prefix('admin')->group(function () {
            Route::get('/users', [AdminCrudController::class, 'listUsers']);
            Route::post('/users', [AdminCrudController::class, 'storeUser']);
            Route::put('/users/{id}', [AdminCrudController::class, 'updateUser']);
            Route::delete('/users/{id}', [AdminCrudController::class, 'deleteUser']);
        });

        // AI Assistant Chatbot & Database Organizer (DB tools restricted to Admins)
        Route::prefix('ai')->group(function () {
            Route::get('/history', [AiAssistantController::class, 'history']);
            Route::post('/chat', [AiAssistantController::class, 'chat']);
            Route::delete('/history', [AiAssistantController::class, 'clearHistory']);
            Route::get('/db-health', [AiAssistantController::class, 'dbHealth']);
            Route::post('/db-cleanup', [AiAssistantController::class, 'dbCleanup']);
        });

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

            // PRESTASI Admin CRUD
            Route::put('/courses/{id}', function (Request $request, AdminCrudController $c, int $id) {
                abort_unless(AppSite::current($request) === 'prestasi', 404);
                return $c->updateCourse($request, $id);
            });
            Route::delete('/courses/{id}', function (Request $request, AdminCrudController $c, int $id) {
                abort_unless(AppSite::current($request) === 'prestasi', 404);
                return $c->deleteCourse($request, $id);
            });
            Route::post('/webinars', function (Request $request, AdminCrudController $c) {
                abort_unless(AppSite::current($request) === 'prestasi', 404);
                return $c->storeWebinar($request);
            });
            Route::put('/webinars/{id}', function (Request $request, AdminCrudController $c, int $id) {
                abort_unless(AppSite::current($request) === 'prestasi', 404);
                return $c->updateWebinar($request, $id);
            });
            Route::delete('/webinars/{id}', function (Request $request, AdminCrudController $c, int $id) {
                abort_unless(AppSite::current($request) === 'prestasi', 404);
                return $c->deleteWebinar($request, $id);
            });
            Route::post('/resources', function (Request $request, AdminCrudController $c) {
                abort_unless(AppSite::current($request) === 'prestasi', 404);
                return $c->storeResource($request);
            });
            Route::put('/resources/{id}', function (Request $request, AdminCrudController $c, int $id) {
                abort_unless(AppSite::current($request) === 'prestasi', 404);
                return $c->updateResource($request, $id);
            });
            Route::delete('/resources/{id}', function (Request $request, AdminCrudController $c, int $id) {
                abort_unless(AppSite::current($request) === 'prestasi', 404);
                return $c->deleteResource($request, $id);
            });
            Route::put('/games/{id}', function (Request $request, AdminCrudController $c, int $id) {
                abort_unless(AppSite::current($request) === 'prestasi', 404);
                return $c->updateGameSession($request, $id);
            });
            Route::delete('/games/{id}', function (Request $request, AdminCrudController $c, int $id) {
                abort_unless(AppSite::current($request) === 'prestasi', 404);
                return $c->deleteGameSession($request, $id);
            });
            Route::post('/gamification/rewards', function (Request $request, AdminCrudController $c) {
                abort_unless(AppSite::current($request) === 'prestasi', 404);
                return $c->storeReward($request);
            });
            Route::put('/gamification/rewards/{id}', function (Request $request, AdminCrudController $c, int $id) {
                abort_unless(AppSite::current($request) === 'prestasi', 404);
                return $c->updateReward($request, $id);
            });
            Route::delete('/gamification/rewards/{id}', function (Request $request, AdminCrudController $c, int $id) {
                abort_unless(AppSite::current($request) === 'prestasi', 404);
                return $c->deleteReward($request, $id);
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

            // HumHub Admin CRUD
            Route::put('/sitreps/{id}', function (Request $request, AdminCrudController $c, int $id) {
                abort_unless(AppSite::current($request) === 'humhub', 404);
                return $c->updateSitrep($request, $id);
            });
            Route::delete('/sitreps/{id}', function (Request $request, AdminCrudController $c, int $id) {
                abort_unless(AppSite::current($request) === 'humhub', 404);
                return $c->deleteSitrep($request, $id);
            });
            Route::put('/marketplace/{id}', function (Request $request, AdminCrudController $c, int $id) {
                abort_unless(AppSite::current($request) === 'humhub', 404);
                return $c->updateMarketplace($request, $id);
            });
            Route::delete('/marketplace/{id}', function (Request $request, AdminCrudController $c, int $id) {
                abort_unless(AppSite::current($request) === 'humhub', 404);
                return $c->deleteMarketplace($request, $id);
            });
            Route::post('/tools', function (Request $request, AdminCrudController $c) {
                abort_unless(AppSite::current($request) === 'humhub', 404);
                return $c->storeTool($request);
            });
            Route::put('/tools/{id}', function (Request $request, AdminCrudController $c, int $id) {
                abort_unless(AppSite::current($request) === 'humhub', 404);
                return $c->updateTool($request, $id);
            });
            Route::delete('/tools/{id}', function (Request $request, AdminCrudController $c, int $id) {
                abort_unless(AppSite::current($request) === 'humhub', 404);
                return $c->deleteTool($request, $id);
            });
            Route::post('/vendors', function (Request $request, AdminCrudController $c) {
                abort_unless(AppSite::current($request) === 'humhub', 404);
                return $c->storeVendorAdmin($request);
            });
            Route::put('/vendors/{id}', function (Request $request, AdminCrudController $c, int $id) {
                abort_unless(AppSite::current($request) === 'humhub', 404);
                return $c->updateVendorAdmin($request, $id);
            });
            Route::delete('/vendors/{id}', function (Request $request, AdminCrudController $c, int $id) {
                abort_unless(AppSite::current($request) === 'humhub', 404);
                return $c->deleteVendorAdmin($request, $id);
            });
            Route::post('/vouchers', function (Request $request, AdminCrudController $c) {
                abort_unless(AppSite::current($request) === 'humhub', 404);
                return $c->storeVoucher($request);
            });
            Route::put('/vouchers/{id}', function (Request $request, AdminCrudController $c, int $id) {
                abort_unless(AppSite::current($request) === 'humhub', 404);
                return $c->updateVoucher($request, $id);
            });
            Route::delete('/vouchers/{id}', function (Request $request, AdminCrudController $c, int $id) {
                abort_unless(AppSite::current($request) === 'humhub', 404);
                return $c->deleteVoucher($request, $id);
            });
            Route::put('/feedback/{id}', function (Request $request, AdminCrudController $c, int $id) {
                abort_unless(AppSite::current($request) === 'humhub', 404);
                return $c->updateFeedbackStatus($request, $id);
            });
            Route::delete('/feedback/{id}', function (Request $request, AdminCrudController $c, int $id) {
                abort_unless(AppSite::current($request) === 'humhub', 404);
                return $c->deleteFeedback($request, $id);
            });
        });
    });
});
