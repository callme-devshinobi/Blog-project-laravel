<?php

use App\Http\Controllers\Admin\ActivityController;
use App\Http\Controllers\Admin\BlogController as AdminBlogController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\PostController as AdminPostController;
use App\Http\Controllers\Admin\SubscriptionController as AdminSubscriptionController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\PostAssistController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicBlogController;
use App\Http\Controllers\SettingsController;
use App\Models\Blog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\PaystackWebhookController;
use App\Http\Controllers\Admin\PlanController as AdminPlanController;
use App\Http\Controllers\Admin\GeneralController as AdminGeneralController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\PagesController as AdminPagesController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\CommentModerationController;
use App\Http\Controllers\Admin\CommentController as AdminCommentController;
use App\Http\Controllers\SeoFilesController;
use App\Http\Controllers\AppearanceController;
use App\Http\Controllers\ThemeAssetController;
use App\Http\Controllers\Admin\ThemeController as AdminThemeController;
use App\Http\Controllers\InstallController;
use App\Http\Controllers\PaypalController;
use App\Http\Controllers\PaypalWebhookController;
use App\Http\Controllers\Admin\PaypalSettingsController;
use App\Http\Controllers\Admin\MailSettingsController;

Route::get('/theme-assets/{slug}/{path}', [ThemeAssetController::class, 'show'])
    ->where('path', '.+')
    ->name('theme.asset');
// ---------- Main site ----------
Route::get('/', [BlogController::class, 'home']);
Route::get('/posts', [BlogController::class, 'allPosts']);
Route::get('/categories', [BlogController::class, 'categoryIndex']);
Route::get('/show/{slug}', [BlogController::class, 'categoryShow']);
Route::get('/post/{id}', [BlogController::class, 'showPost']);
Route::get('/search', [BlogController::class, 'search'])->middleware('noindex:noindex,follow')->name('search');
    Route::get('/robots.txt', [SeoFilesController::class, 'robots'])->name('robots');
    Route::get('/sitemap.xml', [SeoFilesController::class, 'sitemap'])->name('sitemap');
    Route::get('/feed.xml', [SeoFilesController::class, 'feed'])->name('feed');

Route::get('/about', function () {
    return view('about');
});

Route::get('/contact', function () {
    return view('contact');
});

// ---------- Blogs directory + individual blogs (public) ----------
Route::get('/blogs', [PublicBlogController::class, 'index'])->name('blogs.index');

Route::prefix('@{blog:subdomain}')->group(function () {
    Route::get('/',            [PublicBlogController::class, 'show'])->name('blog.show');
    Route::get('/posts',       [PublicBlogController::class, 'allPosts'])->name('blog.posts');
    Route::get('/categories',  [PublicBlogController::class, 'categoryIndex'])->name('blog.categories');
    Route::get('/show/{slug}', [PublicBlogController::class, 'categoryShow'])->name('blog.category');
    Route::get('/post/{slug}', [PublicBlogController::class, 'post'])->name('blog.post');
    Route::get('/about',       [PublicBlogController::class, 'about'])->name('blog.about');
    Route::get('/contact',     [PublicBlogController::class, 'contact'])->name('blog.contact');
    Route::get('/search', [PublicBlogController::class, 'search'])->middleware('noindex:noindex,follow')->name('blog.search');
    Route::get('/robots.txt', [SeoFilesController::class, 'blogRobots'])->name('blog.robots');
    Route::get('/sitemap.xml', [SeoFilesController::class, 'blogSitemap'])->name('blog.sitemap');
    Route::get('/feed.xml', [SeoFilesController::class, 'blogFeed'])->name('blog.feed');
    Route::post('/post/{slug}/comments', [CommentController::class, 'store'])->middleware('throttle:6,1')->name('blog.comments.store');
});

// ---------- Auth ----------
Route::middleware(['guest', 'noindex'])->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    
    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:5,1')->name('password.update');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// ---------- Dashboard (logged-in users only) ----------
Route::middleware(['auth', 'noindex'])->group(function () { 
    Route::get('/dashboard', [BlogController::class, 'dashboard'])->name('dashboard');
    Route::get('/posts/create', [BlogController::class, 'create'])->name('posts.create');
    Route::post('/posts', [BlogController::class, 'store'])->name('posts.store');
    Route::get('/posts/drafts', [BlogController::class, 'drafts'])->name('posts.drafts');
    Route::post('/posts/{id}/publish', [BlogController::class, 'publish'])->name('posts.publish');
    Route::get('/posts/published', [BlogController::class, 'published'])->name('posts.published');
    Route::delete('/posts/{id}', [BlogController::class, 'destroy'])->name('posts.destroy');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::get('/settings', [SettingsController::class, 'edit'])->name('settings');
    Route::put('/settings/password', [SettingsController::class, 'updatePassword'])->name('settings.password');
    Route::delete('/settings/account', [SettingsController::class, 'destroy'])->name('settings.destroy');
    Route::put('/settings/domain', [SettingsController::class, 'saveDomain'])->name('settings.domain');
    Route::post('/settings/domain/verify', [SettingsController::class, 'verifyDomain'])->name('settings.domain.verify');
    Route::delete('/settings/domain', [SettingsController::class, 'removeDomain'])->name('settings.domain.destroy');
    Route::put('/settings/ai', [SettingsController::class, 'saveAiKey'])->middleware('throttle:6,1')->name('settings.ai');
    Route::delete('/settings/ai', [SettingsController::class, 'removeAiKey'])->name('settings.ai.destroy');

    Route::post('/posts/assist', [PostAssistController::class, 'suggest'])
        ->middleware('throttle:10,1')      // 10 requests per minute per user
        ->name('posts.assist');
    Route::post('/posts/generate', [PostAssistController::class, 'generate'])
        ->middleware('throttle:5,1')
        ->name('posts.generate');

        Route::get('/billing', [BillingController::class, 'show'])->name('billing');
        Route::post('/billing/paystack/checkout', [BillingController::class, 'paystackCheckout'])->middleware('throttle:6,1')->name('billing.paystack.checkout');
        Route::get('/billing/paystack/callback', [BillingController::class, 'paystackCallback'])->name('billing.paystack.callback');
        Route::post('/billing/paystack/card', [BillingController::class, 'paystackCard'])->name('billing.paystack.card');
        Route::post('/billing/cancel', [BillingController::class, 'cancel'])->name('billing.cancel');
        Route::post('/billing/resume', [BillingController::class, 'resume'])->name('billing.resume');

        Route::post('/billing/paypal/checkout', [PaypalController::class, 'checkout'])->name('billing.paypal.checkout');
        Route::get('/billing/paypal/complete', [PaypalController::class, 'complete'])->name('billing.paypal.complete');
        Route::get('/billing/paypal/cancel', [PaypalController::class, 'cancel'])->name('billing.paypal.cancel');


        Route::get('/comments', [CommentModerationController::class, 'index'])->name('comments');
        Route::put('/comments/settings', [CommentModerationController::class, 'settings'])->name('comments.settings');
        Route::post('/comments/{comment}/approve', [CommentModerationController::class, 'approve'])->name('comments.approve');
        Route::post('/comments/{comment}/spam', [CommentModerationController::class, 'spam'])->name('comments.spam');
        Route::post('/comments/{comment}/reply', [CommentModerationController::class, 'reply'])->name('comments.reply');
        Route::delete('/comments/{comment}', [CommentModerationController::class, 'destroy'])->name('comments.destroy');

        Route::get('/dashboard/appearance', [AppearanceController::class, 'index'])->name('appearance.index');
        Route::post('/dashboard/appearance', [AppearanceController::class, 'update'])->name('appearance.update');

    });
        Route::post('/webhooks/paystack', [PaystackWebhookController::class, 'handle'])->name('webhooks.paystack');
        Route::post('/webhooks/paypal', PaypalWebhookController::class);
// ---------- Admin area ----------
Route::middleware(['auth', 'admin', 'noindex'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/activity', [ActivityController::class, 'index'])->name('activity');

    Route::get('/users', [AdminUserController::class, 'index'])->name('users');
    Route::get('/users/{user}', [AdminUserController::class, 'show'])->name('users.show');
    Route::post('/users/{user}/suspend', [AdminUserController::class, 'suspend'])->name('users.suspend');
    Route::post('/users/{user}/unsuspend', [AdminUserController::class, 'unsuspend'])->name('users.unsuspend');
    Route::post('/users/{user}/revoke-admin', [AdminUserController::class, 'revokeAdmin'])->name('users.revoke');
    Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');

    Route::get('/blogs', [AdminBlogController::class, 'index'])->name('blogs');
    Route::get('/blogs/{blog}', [AdminBlogController::class, 'show'])->name('blogs.show');
    Route::put('/blogs/{blog}', [AdminBlogController::class, 'update'])->name('blogs.update');
    Route::post('/blogs/{blog}/suspend', [AdminBlogController::class, 'suspend'])->name('blogs.suspend');
    Route::post('/blogs/{blog}/unsuspend', [AdminBlogController::class, 'unsuspend'])->name('blogs.unsuspend');
    Route::delete('/blogs/{blog}/domain', [AdminBlogController::class, 'removeDomain'])->name('blogs.domain.destroy');

    Route::get('/posts', [AdminPostController::class, 'index'])->name('posts');
    Route::get('/posts/{post}', [AdminPostController::class, 'show'])->name('posts.show');
    Route::put('/posts/{post}', [AdminPostController::class, 'update'])->name('posts.update');
    Route::post('/posts/{post}/unpublish', [AdminPostController::class, 'unpublish'])->name('posts.unpublish');
    Route::post('/posts/{post}/restore', [AdminPostController::class, 'restore'])->name('posts.restore');
    Route::post('/posts/{post}/clear-flag', [AdminPostController::class, 'clearFlag'])->name('posts.clear');
    Route::delete('/posts/{post}', [AdminPostController::class, 'destroy'])->name('posts.destroy');

    Route::get('/subscriptions', [AdminSubscriptionController::class, 'index'])->name('subscriptions');
    Route::post('/subscriptions/grant', [AdminSubscriptionController::class, 'grant'])->name('subscriptions.grant');
    Route::get('/subscriptions/{subscription}', [AdminSubscriptionController::class, 'show'])->name('subscriptions.show');
    Route::post('/subscriptions/{subscription}/extend', [AdminSubscriptionController::class, 'extend'])->name('subscriptions.extend');
    Route::post('/subscriptions/{subscription}/expire', [AdminSubscriptionController::class, 'expire'])->name('subscriptions.expire');
 
    Route::post('/subscriptions/{subscription}/stop-renewal', [AdminSubscriptionController::class, 'stopRenewal'])->name('subscriptions.stop');

    Route::get('/plan', [AdminPlanController::class, 'index'])->name('plan');
    Route::put('/plan', [AdminPlanController::class, 'updateDetails'])->name('plan.update');
    Route::put('/plan/payments', [AdminPlanController::class, 'updatePayments'])->middleware('throttle:10,1')->name('plan.payments');
    Route::delete('/plan/payments', [AdminPlanController::class, 'clearPayments'])->middleware('throttle:10,1')->name('plan.payments.clear');
    Route::post('/plan/check', [AdminPlanController::class, 'check'])->middleware('throttle:10,1')->name('plan.check');
    Route::post('/plan/create-paystack-plan', [AdminPlanController::class, 'createPaystackPlan'])->middleware('throttle:5,1')->name('plan.create');

    Route::get('/general', [AdminGeneralController::class, 'index'])->name('general');
    Route::put('/general/branding', [AdminGeneralController::class, 'updateBranding'])->name('general.branding');
    Route::put('/general/colors', [AdminGeneralController::class, 'updateColors'])->name('general.colors');
    Route::delete('/general/colors', [AdminGeneralController::class, 'resetColors'])->name('general.colors.reset');
    Route::put('/general/hero', [AdminGeneralController::class, 'updateHero'])->name('general.hero');

    Route::get('/categories', [AdminCategoryController::class, 'index'])->name('categories');
    Route::post('/categories', [AdminCategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/{category}', [AdminCategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [AdminCategoryController::class, 'destroy'])->name('categories.destroy');

    Route::get('/pages', fn () => redirect()->route('admin.pages.about'))->name('pages');
    Route::get('/pages/about', [AdminPagesController::class, 'about'])->name('pages.about');
    Route::put('/pages/about', [AdminPagesController::class, 'saveAbout'])->name('pages.about.save');
    Route::get('/pages/contact', [AdminPagesController::class, 'contact'])->name('pages.contact');
    Route::put('/pages/contact', [AdminPagesController::class, 'saveContact'])->name('pages.contact.save');
    Route::get('/pages/faq', [AdminPagesController::class, 'faq'])->name('pages.faq');
    Route::put('/pages/faq', [AdminPagesController::class, 'saveFaq'])->name('pages.faq.save');
    Route::delete('/pages/{page}', [AdminPagesController::class, 'reset'])->where('page', 'about|contact|faq')->name('pages.reset');


    Route::put('/general/search', [AdminGeneralController::class, 'updateSearch'])->name('general.search');

    Route::get('/comments', [AdminCommentController::class, 'index'])->name('comments');
    Route::delete('/comments-spam', [AdminCommentController::class, 'clearSpam'])->name('comments.clear');
    Route::put('/comments-switch', [AdminCommentController::class, 'toggle'])->name('comments.toggle');
    Route::post('/comments/{comment}/approve', [AdminCommentController::class, 'approve'])->name('comments.approve');
    Route::post('/comments/{comment}/spam', [AdminCommentController::class, 'spam'])->name('comments.spam');
    Route::delete('/comments/{comment}', [AdminCommentController::class, 'destroy'])->name('comments.destroy');
    

    Route::get('themes', [AdminThemeController::class, 'index'])->name('themes.index');
    Route::post('themes', [AdminThemeController::class, 'store'])->name('themes.store');
    Route::patch('themes/{theme}', [AdminThemeController::class, 'update'])->name('themes.update');
    Route::delete('themes/{theme}', [AdminThemeController::class, 'destroy'])->name('themes.destroy');

    Route::get('paypal', [PaypalSettingsController::class, 'edit'])->name('paypal.edit');
    Route::post('paypal', [PaypalSettingsController::class, 'update'])->name('paypal.update');
    Route::post('paypal/test', [PaypalSettingsController::class, 'test'])->name('paypal.test');

    Route::get('email', [MailSettingsController::class, 'edit'])->name('email.edit');
    Route::post('email', [MailSettingsController::class, 'update'])->name('email.update');
    Route::post('email/test', [MailSettingsController::class, 'test'])->name('email.test');
});

Route::prefix('install')->group(function () {
    Route::get('/', [InstallController::class, 'requirements']);
    Route::get('/setup', [InstallController::class, 'form']);
    Route::post('/setup', [InstallController::class, 'run'])->middleware('throttle:10,1');
});

// ---------- Used by the web server to decide which domains may get HTTPS certificates ----------
Route::get('/internal/domain-check', function (Request $request) {
    abort_unless($request->ip() === '127.0.0.1', 404);

    $domain = strtolower($request->query('domain', ''));

    $blog = Blog::with('user')
        ->where('custom_domain', $domain)
        ->whereNotNull('custom_domain_verified_at')
        ->whereNull('suspended_at')
        ->first();

    $ok = in_array($domain, config('devnotes.main_hosts'), true)
        || ($blog && $blog->user?->hasPro());

    abort_unless($ok, 404);

    return response('ok');
});