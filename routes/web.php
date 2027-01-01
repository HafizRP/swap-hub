<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\BadgeController;
use App\Http\Controllers\Admin\CodeReviewController;
use App\Http\Controllers\Admin\CourseController;
use App\Http\Controllers\Admin\CreditController;
use App\Http\Controllers\Admin\SkillController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GitHubAuthController;
use App\Http\Controllers\GitHubWebhookController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ResumeController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SkillSwapController;
use App\Http\Controllers\UsabilitySurveyController;
use App\Livewire\Campus\CodeReviewBounty;
use App\Livewire\Campus\CourseTagging;
use App\Livewire\Campus\CreditLedger;
use App\Livewire\Campus\MilestoneRoadmap;
use App\Livewire\Campus\StudentPortfolio;
use App\Livewire\Campus\StudyDesk;
use App\Livewire\Campus\TeamMatchmaker;
use App\Livewire\Chat\ChatPage;
use App\Livewire\SystemHealth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Health & Readiness Probes
Route::get('/healthz', [HealthController::class, 'liveness'])->name('healthz');
Route::get('/readyz', [HealthController::class, 'readiness'])->name('readyz');

Route::middleware('auth')->group(function () {
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/search/live', [SearchController::class, 'live'])->name('search.live');

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::get('/profile/{user}', [ProfileController::class, 'show'])->name('profile.show');
    Route::post('/profile/skills', [ProfileController::class, 'addSkill'])->name('profile.skills.add');
    Route::delete('/profile/skills/{skill}', [ProfileController::class, 'removeSkill'])->name('profile.skills.remove');
    Route::get('/profile/{user}/resume', [ResumeController::class, 'download'])->name('profile.resume');

    // Projects
    Route::resource('projects', ProjectController::class);
    Route::get('/projects/{project}/workspace', [ProjectController::class, 'workspace'])->name('projects.workspace');
    Route::post('/projects/{project}/members', [ProjectController::class, 'addMember'])->name('projects.members.add');
    Route::post('/projects/{project}/webhook/reconnect', [ProjectController::class, 'reconnectWebhook'])->name('projects.webhook.reconnect');
    Route::delete('/projects/{project}/members/{user}', [ProjectController::class, 'removeMember'])->name('projects.members.remove');
    Route::post('/projects/{project}/validate/{user}', [ProjectController::class, 'validateMember'])->name('projects.members.validate');

    // Applications
    Route::post('/projects/{project}/apply', [ProjectController::class, 'apply'])->name('projects.apply');
    Route::post('/projects/{project}/applications/{user}/accept', [ProjectController::class, 'acceptApplication'])->name('projects.applications.accept');
    Route::post('/projects/{project}/applications/{user}/reject', [ProjectController::class, 'rejectApplication'])->name('projects.applications.reject');

    // Skill Swaps
    Route::get('/skills/swap', [SkillSwapController::class, 'index'])->name('skills.swap.index');
    Route::get('/skills/swap/create', [SkillSwapController::class, 'create'])->name('skills.swap.create');
    Route::post('/skills/swap', [SkillSwapController::class, 'store'])->name('skills.swap.store');
    Route::post('/skills/swap/{skillSwap}/accept', [SkillSwapController::class, 'accept'])->name('skills.swap.accept');
    Route::post('/skills/swap/{skillSwap}/complete', [SkillSwapController::class, 'complete'])->name('skills.swap.complete');
    Route::post('/skills/swap/{skillSwap}/cancel', [SkillSwapController::class, 'cancel'])->name('skills.swap.cancel');

    // Chat - Full Livewire SPA
    Route::get('/chat/{conversation?}', ChatPage::class)->name('chat');
    Route::post('/chat/direct/{user}', [ChatController::class, 'createDirectConversation'])->name('chat.direct');
    Route::post('/messages', [ChatController::class, 'storeMessage'])->name('messages.store');

    // Campus Features
    Route::get('/campus/credits', CreditLedger::class)->name('campus.credits');
    Route::get('/campus/code-reviews', CodeReviewBounty::class)->name('campus.code-reviews');
    Route::get('/campus/study-desk', StudyDesk::class)->name('campus.study-desk');
    Route::get('/campus/courses', CourseTagging::class)->name('campus.courses');
    Route::get('/projects/{project}/matchmaker', TeamMatchmaker::class)->name('projects.matchmaker');
    Route::get('/projects/{project}/milestones', MilestoneRoadmap::class)->name('projects.milestones');
    Route::get('/portfolio/{user}', StudentPortfolio::class)->name('portfolio.show');

    // System Usability Scale (SUS) Survey
    Route::get('/usability-survey', [UsabilitySurveyController::class, 'create'])->name('survey.sus');
    Route::post('/usability-survey', [UsabilitySurveyController::class, 'store'])->name('survey.sus.store');
})->middleware('verified');

// Admin Routes
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('dashboard');

    // User Management
    Route::resource('users', UserController::class);
    Route::post('users/{user}/toggle-role', [UserController::class, 'toggleRole'])->name('users.toggle-role');
    Route::post('users/{user}/toggle-suspension', [UserController::class, 'toggleSuspension'])->name('users.toggle-suspension');

    // Project Management
    Route::resource('projects', App\Http\Controllers\Admin\ProjectController::class);
    Route::post('projects/{project}/archive', [App\Http\Controllers\Admin\ProjectController::class, 'archive'])->name('projects.archive');
    // Credit & Bounty Moderation
    Route::get('/credits', [CreditController::class, 'index'])->name('credits.index');
    Route::post('/credits/adjust', [CreditController::class, 'adjust'])->name('credits.adjust');
    Route::get('/code-reviews', [CodeReviewController::class, 'index'])->name('code-reviews.index');
    Route::post('/code-reviews/{codeReview}/cancel', [CodeReviewController::class, 'cancel'])->name('code-reviews.cancel');

    // Skill Swap Moderation
    Route::get('/swaps', [App\Http\Controllers\Admin\SkillSwapController::class, 'index'])->name('swaps.index');
    Route::post('/swaps/{skillSwap}/cancel', [App\Http\Controllers\Admin\SkillSwapController::class, 'cancel'])->name('swaps.cancel');
    Route::post('/swaps/{skillSwap}/complete', [App\Http\Controllers\Admin\SkillSwapController::class, 'complete'])->name('swaps.complete');

    // Campus Master Data
    Route::resource('skills', SkillController::class)->except(['create', 'show', 'edit']);
    Route::resource('courses', CourseController::class)->except(['create', 'show', 'edit']);
    Route::resource('badges', BadgeController::class)->except(['create', 'show', 'edit']);
    Route::post('/badges/assign', [BadgeController::class, 'assign'])->name('badges.assign');

    // Audit Trail
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

    // System Health
    Route::get('/system-health', SystemHealth::class)->name('health.index');

    // Usability Scale Report (Academic Research)
    Route::get('/usability', [UsabilitySurveyController::class, 'adminReport'])->name('usability.index');
});

// GitHub OAuth
Route::get('/auth/github', [GitHubAuthController::class, 'redirect'])->name('auth.github');
Route::get('/auth/github/callback', [GitHubAuthController::class, 'callback']);

// Google OAuth
Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->name('auth.google');
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback']);

// GitHub Webhook (Excluded from CSRF)
Route::post('/webhooks/github', [GitHubWebhookController::class, 'handle'])->middleware('throttle:60,1')->name('github.webhook');

// PWA Routes
Route::get('/manifest.json', function () {
    return response(file_get_contents(public_path('manifest.json')), 200, [
        'Content-Type' => 'application/manifest+json; charset=utf-8',
        'Cache-Control' => 'no-cache, must-revalidate',
    ]);
});

Route::get('/manifest.webmanifest', function () {
    return response(file_get_contents(public_path('manifest.webmanifest')), 200, [
        'Content-Type' => 'application/manifest+json; charset=utf-8',
        'Cache-Control' => 'no-cache, must-revalidate',
    ]);
});

Route::get('/sw.js', function () {
    return response(file_get_contents(public_path('sw.js')), 200, [
        'Content-Type' => 'application/javascript; charset=utf-8',
        'Cache-Control' => 'no-cache, no-store, must-revalidate',
        'Service-Worker-Allowed' => '/',
    ]);
});

Route::view('/offline', 'offline')->name('pwa.offline');

require __DIR__.'/auth.php';
