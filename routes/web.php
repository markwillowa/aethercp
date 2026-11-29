<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Account\AccountController;
use App\Http\Controllers\Public\NewsController;
use App\Http\Controllers\Public\RankingController;
use App\Http\Controllers\Public\ItemDbController;
use App\Http\Controllers\Public\DownloadController;
use App\Http\Controllers\Public\DonationController;
use App\Http\Controllers\Admin\AdminController;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/
Route::get('/home', [HomeController::class, 'index'])->name('portal.home');
Route::get('/', function (\Illuminate\Http\Request $request) {
    try {
        if (app(\App\Services\Module\ModuleManager::class)->isEnabled('pre_registration')) {
            $preRegService = app(\App\Services\PreRegistration\PreRegistrationService::class);
            if ($preRegService->resolvePublicCampaign()) {
                return app(\App\Http\Controllers\Public\PreRegistrationController::class)->index($request);
            }
        }
    } catch (\Throwable) {
    }
    return app(HomeController::class)->index();
})->name('home');

// News & CMS
Route::middleware('module:news')->group(function () {
    Route::get('/news', [NewsController::class, 'index'])->name('news.index');
    Route::get('/news/{slug}', [NewsController::class, 'show'])->name('news.show');
});

// Rankings
Route::middleware('module:rankings')->group(function () {
    Route::get('/rankings', [RankingController::class, 'index'])->name('rankings.index');
    Route::get('/rankings/feed/{category}', [RankingController::class, 'feed'])->name('rankings.feed');
});

// Guilds & Emblems
Route::middleware('module:guild')->group(function () {
    Route::get('/guilds', [\App\Http\Controllers\Public\GuildController::class, 'index'])->name('guilds.index');
    Route::get('/guilds/{id}', [\App\Http\Controllers\Public\GuildController::class, 'show'])->name('guilds.show')->where('id', '[0-9]+');
    Route::get('/guilds/{id}/emblem', [\App\Http\Controllers\Public\GuildController::class, 'emblem'])->name('guilds.emblem')->where('id', '[0-9]+');
});

// Characters & Online Roster
Route::middleware('module:character')->group(function () {
    Route::get('/characters/{name}', [\App\Http\Controllers\Public\CharacterViewController::class, 'show'])->name('characters.show');
    Route::get('/players/{name}', [\App\Http\Controllers\Public\CharacterViewController::class, 'show'])->name('players.show');
    Route::get('/online', [\App\Http\Controllers\Public\CharacterViewController::class, 'online'])->name('characters.online');
    Route::post('/account/characters/{charId}/privacy', [\App\Http\Controllers\Public\CharacterViewController::class, 'updatePrivacy'])->middleware('auth')->name('account.characters.privacy');
});

// War of Emperium
Route::middleware('module:guild')->group(function () {
    Route::get('/woe', [\App\Http\Controllers\Public\WoeController::class, 'index'])->name('woe.index');
});

// Item, Monster, Map & Game Database Center
Route::middleware('module:database')->group(function () {
    Route::get('/database/items', [ItemDbController::class, 'index'])->name('itemdb.index');
    Route::get('/database', [ItemDbController::class, 'index'])->name('database.items');
    Route::get('/database/items/{id}', [ItemDbController::class, 'show'])->name('itemdb.show');
    Route::get('/database/monsters', [ItemDbController::class, 'monsters'])->name('database.monsters');
    Route::get('/database/monsters/{id}', [ItemDbController::class, 'showMonster'])->name('database.monsters.show');
    Route::get('/database/maps', [ItemDbController::class, 'maps'])->name('database.maps');
});

// Server Status & Demographics
Route::get('/server-status', [\App\Http\Controllers\Public\ServerStatusController::class, 'index'])->name('server.status');
Route::get('/status', [\App\Http\Controllers\Public\ServerStatusController::class, 'index'])->name('status');

// Downloads
Route::middleware('module:downloads')->group(function () {
    Route::get('/downloads', [DownloadController::class, 'index'])->name('downloads.index');
});

// Gallery & Screenshots
Route::middleware('module:gallery')->group(function () {
    Route::get('/gallery', [\App\Http\Controllers\Public\GalleryController::class, 'index'])->name('gallery.index');
});

// Donations
Route::middleware('module:donations')->group(function () {
    Route::get('/donations', [DonationController::class, 'index'])->name('donations.index');
    Route::post('/donations/submit', [DonationController::class, 'submitManual'])->name('donations.submit')->middleware('auth');
    Route::post('/donations/paypal/checkout/{package}', [DonationController::class, 'checkoutPayPal'])->name('donations.paypal.checkout')->middleware('auth');
    Route::post('/donations/paypal/ipn', [DonationController::class, 'paypalIpn'])->name('donations.paypal.ipn');
    Route::get('/donations/paypal/success', [DonationController::class, 'paypalSuccess'])->name('donations.paypal.success');
    Route::get('/donations/paypal/cancel', [DonationController::class, 'paypalCancel'])->name('donations.paypal.cancel');
});

// Player Marketplace
Route::middleware(['auth', 'module:marketplace'])->prefix('marketplace')->name('marketplace.')->group(function () {
    Route::get('/', [\App\Http\Controllers\Public\MarketplaceController::class, 'index'])->name('index');
    Route::post('/character', [\App\Http\Controllers\Public\MarketplaceController::class, 'selectCharacter'])->name('character');
    Route::post('/transfer', [\App\Http\Controllers\Public\MarketplaceController::class, 'transfer'])->name('transfer');
    Route::post('/list', [\App\Http\Controllers\Public\MarketplaceController::class, 'createListing'])->name('list');
    Route::post('/cancel/{id}', [\App\Http\Controllers\Public\MarketplaceController::class, 'cancel'])->name('cancel');
    Route::post('/withdraw/{id}', [\App\Http\Controllers\Public\MarketplaceController::class, 'withdraw'])->name('withdraw');
    Route::post('/buy/{id}', [\App\Http\Controllers\Public\MarketplaceController::class, 'buy'])->name('buy');
});

// Support Center & Ticket Management
Route::middleware(['auth', 'module:support'])->prefix('support')->name('support.')->group(function () {
    Route::get('/', [\App\Http\Controllers\Public\SupportController::class, 'index'])->name('index');
    Route::get('/my-tickets', [\App\Http\Controllers\Public\SupportController::class, 'myTickets'])->name('my-tickets');
    Route::get('/create', [\App\Http\Controllers\Public\SupportController::class, 'create'])->name('create');
    Route::post('/create', [\App\Http\Controllers\Public\SupportController::class, 'store'])->name('store');
    Route::get('/tickets/{reference}', [\App\Http\Controllers\Public\SupportController::class, 'show'])->name('show');
    Route::post('/tickets/{reference}/reply', [\App\Http\Controllers\Public\SupportController::class, 'reply'])->name('reply');
    Route::post('/tickets/{reference}/close', [\App\Http\Controllers\Public\SupportController::class, 'close'])->name('close');
    Route::post('/tickets/{reference}/reopen', [\App\Http\Controllers\Public\SupportController::class, 'reopen'])->name('reopen');
    Route::get('/tickets/{reference}/attachments/{attachmentId}', [\App\Http\Controllers\Public\SupportController::class, 'downloadAttachment'])->name('attachment');
});

// FAQ & Knowledge Base
Route::middleware('module:faq')->prefix('faq')->name('faq.')->group(function () {
    Route::get('/', [\App\Http\Controllers\Public\FaqController::class, 'index'])->name('index');
    Route::get('/category/{slug}', [\App\Http\Controllers\Public\FaqController::class, 'category'])->name('category');
    Route::get('/{slug}', [\App\Http\Controllers\Public\FaqController::class, 'show'])->name('show');
    Route::post('/{id}/feedback', [\App\Http\Controllers\Public\FaqController::class, 'feedback'])->name('feedback');
});

// Dynamic Theme Assets Route
Route::get('/themes/{theme}/assets/{path}', function (string $theme, string $path) {
    $filePath = base_path("themes/{$theme}/assets/{$path}");
    if (!file_exists($filePath) || str_contains($path, '..')) {
        abort(404);
    }
    $mime = match (pathinfo($filePath, PATHINFO_EXTENSION)) {
        'css' => 'text/css',
        'js' => 'application/javascript',
        'png' => 'image/png',
        'jpg', 'jpeg' => 'image/jpeg',
        'svg' => 'image/svg+xml',
        'woff2' => 'font/woff2',
        default => mime_content_type($filePath) ?: 'text/plain',
    };
    return response()->file($filePath, ['Content-Type' => $mime]);
})->where('path', '.*')->name('theme.asset');

// Cash Shop & Web Item Mall (Gated by 'cash_shop' module)
Route::middleware('module:cash_shop')->prefix('cash-shop')->name('cash-shop.')->group(function () {
    Route::get('/', [\App\Http\Controllers\Public\CashShopController::class, 'index'])->name('index');
    Route::get('/history', [\App\Http\Controllers\Public\CashShopController::class, 'history'])->middleware('auth')->name('history');
    Route::get('/product/{slug}', [\App\Http\Controllers\Public\CashShopController::class, 'show'])->name('show');
    Route::post('/buy/{id}', [\App\Http\Controllers\Public\CashShopController::class, 'buy'])->middleware('auth')->name('buy');
});

// Daily Rewards & Attendance System (Gated by 'attendance' module)
Route::middleware('module:attendance')->group(function () {
    Route::get('/attendance', [\App\Http\Controllers\Public\AttendanceController::class, 'index'])->name('attendance.index');
    Route::post('/attendance/{campaign}/claim', [\App\Http\Controllers\Public\AttendanceController::class, 'claim'])->middleware('auth')->name('attendance.claim');
});

// Community Forum, Character Identity & Reputation System (Gated by 'forum' module)
Route::middleware('module:forum')->prefix('forum')->name('forum.')->group(function () {
    Route::get('/', [\App\Http\Controllers\Public\ForumController::class, 'index'])->name('index');
    Route::get('/board/{slug}', [\App\Http\Controllers\Public\ForumController::class, 'board'])->name('board');
    Route::get('/topic/{slug}', [\App\Http\Controllers\Public\ForumController::class, 'showTopic'])->name('topic.show');
    Route::get('/members/{username}', [\App\Http\Controllers\Public\ForumProfileController::class, 'show'])->name('profile.show');
    Route::get('/leaderboard', [\App\Http\Controllers\Public\ForumProfileController::class, 'leaderboard'])->name('leaderboard');

    Route::middleware('auth')->group(function () {
        Route::get('/create', [\App\Http\Controllers\Public\ForumController::class, 'createTopic'])->name('topic.create');
        Route::post('/topics', [\App\Http\Controllers\Public\ForumController::class, 'storeTopic'])->middleware('throttle:10,1')->name('topic.store');
        Route::post('/topic/{slug}/reply', [\App\Http\Controllers\Public\ForumController::class, 'storeReply'])->middleware('throttle:20,1')->name('topic.reply');
        Route::get('/posts/{post}/edit', [\App\Http\Controllers\Public\ForumController::class, 'editPost'])->name('post.edit');
        Route::put('/posts/{post}', [\App\Http\Controllers\Public\ForumController::class, 'updatePost'])->name('post.update');
        Route::delete('/posts/{post}', [\App\Http\Controllers\Public\ForumController::class, 'deletePost'])->name('post.delete');
        Route::post('/posts/{post}/react', [\App\Http\Controllers\Public\ForumController::class, 'toggleReaction'])->middleware('throttle:30,1')->name('post.react');
        Route::post('/topic/{topic}/accept/{post}', [\App\Http\Controllers\Public\ForumController::class, 'acceptAnswer'])->name('topic.accept');
        Route::post('/topic/{topic}/subscribe', [\App\Http\Controllers\Public\ForumController::class, 'toggleSubscription'])->name('topic.subscribe');
        Route::post('/report', [\App\Http\Controllers\Public\ForumController::class, 'report'])->middleware('throttle:10,1')->name('report');
        Route::get('/attachments/{attachment}', [\App\Http\Controllers\Public\ForumController::class, 'downloadAttachment'])->name('attachment.download');

        // Moderation actions
        Route::post('/topic/{topic}/pin', [\App\Http\Controllers\Public\ForumController::class, 'togglePin'])->name('topic.pin');
        Route::post('/topic/{topic}/lock', [\App\Http\Controllers\Public\ForumController::class, 'toggleLock'])->name('topic.lock');
        Route::post('/topic/{topic}/approve-guide', [\App\Http\Controllers\Public\ForumController::class, 'approveGuide'])->name('topic.approve-guide');
        Route::post('/posts/{post}/recognize', [\App\Http\Controllers\Public\ForumController::class, 'recognizePost'])->name('post.recognize');

        // Character Identity Settings
        Route::get('/settings/identity', [\App\Http\Controllers\Public\ForumProfileController::class, 'settings'])->name('identity.settings');
        Route::post('/settings/identity', [\App\Http\Controllers\Public\ForumProfileController::class, 'updateSettings'])->name('identity.update');
    });
});

// Escrow Inbox (Central clearinghouse for Daily Rewards, Marketplace, Rankings, Donations)
Route::middleware('auth')->group(function () {
    Route::get('/escrow', [\App\Http\Controllers\Public\EscrowInboxController::class, 'index'])->name('escrow.index');
    Route::post('/escrow/{item}/claim-storage', [\App\Http\Controllers\Public\EscrowInboxController::class, 'claimToStorage'])->name('escrow.claim-storage');
    Route::post('/escrow/{item}/claim-character', [\App\Http\Controllers\Public\EscrowInboxController::class, 'claimToCharacter'])->name('escrow.claim-character');

    // Backward-compatibility aliases for /inbox
    Route::get('/inbox', fn() => redirect()->route('escrow.index'))->name('inbox.index');
    Route::post('/inbox/{item}/claim-storage', [\App\Http\Controllers\Public\EscrowInboxController::class, 'claimToStorage'])->name('inbox.claim-storage');
});

// Unified Pre-Registration & Community Campaigns (Gated by 'pre_registration' module)
Route::middleware('module:pre_registration')->group(function () {
    Route::get('/pre-register', [\App\Http\Controllers\Public\PreRegistrationController::class, 'index'])->name('pre-register.index');
    Route::get('/pre-register/{slug}', [\App\Http\Controllers\Public\PreRegistrationController::class, 'index'])->name('pre-register.campaign');
    Route::post('/pre-register/{slug?}', [\App\Http\Controllers\Public\PreRegistrationController::class, 'storeIndividual'])->middleware('throttle:10,1')->name('pre-register.store');
    Route::post('/pre-register-lookup/{slug?}', [\App\Http\Controllers\Public\PreRegistrationController::class, 'lookup'])->middleware('throttle:15,1')->name('pre-register.lookup');
    Route::post('/pre-register-guild/{slug?}', [\App\Http\Controllers\Public\PreRegistrationController::class, 'storeGuild'])->middleware('throttle:5,1')->name('pre-register.guild.store');
    Route::post('/pre-register-guild/{guild}/join', [\App\Http\Controllers\Public\PreRegistrationController::class, 'requestJoinGuild'])->middleware('throttle:10,1')->name('pre-register.guild.join');
    Route::post('/pre-register-guild/membership/{membership}/cancel', [\App\Http\Controllers\Public\PreRegistrationController::class, 'cancelGuildRequest'])->name('pre-register.guild.cancel');
    Route::post('/pre-register-guild/membership/{membership}/leave', [\App\Http\Controllers\Public\PreRegistrationController::class, 'leaveGuild'])->name('pre-register.guild.leave');
    Route::post('/pre-register-guild/membership/{membership}/decide', [\App\Http\Controllers\Public\PreRegistrationController::class, 'decideMembership'])->name('pre-register.guild.decide');
    Route::post('/pre-register-guild/{guild}/recruitment', [\App\Http\Controllers\Public\PreRegistrationController::class, 'toggleGuildRecruitment'])->name('pre-register.guild.recruitment');
});

/*
|--------------------------------------------------------------------------
| Guest Authentication Routes
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
});

/*
|--------------------------------------------------------------------------
| Authenticated User Routes
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::prefix('account')->name('account.')->group(function () {
        Route::get('/profile', [AccountController::class, 'profile'])->name('profile');
        Route::post('/password', [AccountController::class, 'changePassword'])->name('password');
        Route::post('/email', [AccountController::class, 'changeEmail'])->name('email');
        Route::post('/pincode', [AccountController::class, 'changePincode'])->name('pincode');
        Route::get('/characters', [AccountController::class, 'characters'])->name('characters');
        Route::get('/characters/create', [\App\Http\Controllers\Public\CharacterCreationController::class, 'create'])->middleware('module:character_creation')->name('characters.create');
        Route::get('/characters/sprite-preview', [\App\Http\Controllers\Public\CharacterCreationController::class, 'spritePreview'])->name('characters.sprite-preview');
        Route::get('/characters/hair-preview', [\App\Http\Controllers\Public\CharacterCreationController::class, 'hairPreview'])->name('characters.hair-preview');
        Route::post('/characters', [\App\Http\Controllers\Public\CharacterCreationController::class, 'store'])->middleware('module:character_creation')->name('characters.store');
        Route::middleware('module:character')->group(function () {
            Route::get('/characters/{id}/manage', [\App\Http\Controllers\Public\PlayerCharacterServiceController::class, 'manage'])->name('characters.manage');
            Route::post('/characters/{id}/services/rename', [\App\Http\Controllers\Public\PlayerCharacterServiceController::class, 'rename'])->middleware('throttle:10,1')->name('characters.services.rename');
            Route::post('/characters/{id}/services/appearance', [\App\Http\Controllers\Public\PlayerCharacterServiceController::class, 'appearance'])->middleware('throttle:10,1')->name('characters.services.appearance');
            Route::post('/characters/{id}/services/stat-reset', [\App\Http\Controllers\Public\PlayerCharacterServiceController::class, 'resetStats'])->middleware('throttle:10,1')->name('characters.services.stat-reset');
            Route::post('/characters/{id}/services/skill-reset', [\App\Http\Controllers\Public\PlayerCharacterServiceController::class, 'resetSkills'])->middleware('throttle:10,1')->name('characters.services.skill-reset');
            Route::post('/characters/{id}/services/gender', [\App\Http\Controllers\Public\PlayerCharacterServiceController::class, 'changeGender'])->middleware('throttle:5,1')->name('characters.services.gender');
            Route::post('/characters/{id}/services/job', [\App\Http\Controllers\Public\PlayerCharacterServiceController::class, 'changeJob'])->middleware('throttle:5,1')->name('characters.services.job');
            Route::post('/characters/{id}/services/lock', [\App\Http\Controllers\Public\PlayerCharacterServiceController::class, 'toggleLock'])->name('characters.services.lock');
            Route::post('/characters/{id}/services/deletion/request', [\App\Http\Controllers\Public\PlayerCharacterServiceController::class, 'requestDeletion'])->name('characters.services.deletion.request');
            Route::post('/characters/{id}/services/deletion/cancel', [\App\Http\Controllers\Public\PlayerCharacterServiceController::class, 'cancelDeletion'])->name('characters.services.deletion.cancel');
            Route::post('/characters/{id}/services/recovery/request', [\App\Http\Controllers\Public\PlayerCharacterServiceController::class, 'requestRecovery'])->name('characters.services.recovery.request');
        });
        Route::post('/characters/{id}/unstuck', [AccountController::class, 'unstuck'])->name('unstuck');
        Route::post('/characters/{id}/reset-position', [AccountController::class, 'unstuck'])->name('characters.reset-position');
        Route::delete('/characters/{id}', [AccountController::class, 'deleteCharacter'])->name('characters.delete');

        // Redeem Codes (Player)
        Route::middleware('module:redeem_codes')->prefix('redeem')->name('redeem.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Public\RedeemCodeController::class, 'index'])->name('index');
            Route::post('/preview', [\App\Http\Controllers\Public\RedeemCodeController::class, 'preview'])->middleware('throttle:15,1')->name('preview');
            Route::post('/', [\App\Http\Controllers\Public\RedeemCodeController::class, 'store'])->middleware('throttle:10,1')->name('store');
        });
    });
});

/*
|--------------------------------------------------------------------------
| Admin Control Panel Routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');

    // Account Management
    Route::get('/accounts', [AdminController::class, 'accounts'])->name('accounts');
    Route::post('/accounts/{id}/ban', [AdminController::class, 'toggleBan'])->name('accounts.ban');

    // Redeem Codes Management
    Route::middleware('module:redeem_codes')->prefix('redeem-codes')->name('redeem.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\AdminRedeemCodeController::class, 'index'])->name('index');
        Route::post('/campaigns', [\App\Http\Controllers\Admin\AdminRedeemCodeController::class, 'storeCampaign'])->name('campaigns.store');
        Route::get('/campaigns/{id}', [\App\Http\Controllers\Admin\AdminRedeemCodeController::class, 'showCampaign'])->name('show');
        Route::put('/campaigns/{id}', [\App\Http\Controllers\Admin\AdminRedeemCodeController::class, 'updateCampaign'])->name('campaigns.update');
        Route::post('/campaigns/{id}/codes', [\App\Http\Controllers\Admin\AdminRedeemCodeController::class, 'generateCodes'])->name('codes.generate');
        Route::get('/campaigns/{id}/export-csv', [\App\Http\Controllers\Admin\AdminRedeemCodeController::class, 'exportGeneratedCsv'])->name('codes.export');
        Route::post('/codes/{codeId}/toggle', [\App\Http\Controllers\Admin\AdminRedeemCodeController::class, 'toggleCode'])->name('codes.toggle');
        Route::post('/campaigns/{id}/rewards', [\App\Http\Controllers\Admin\AdminRedeemCodeController::class, 'addReward'])->name('rewards.store');
        Route::delete('/rewards/{rewardId}', [\App\Http\Controllers\Admin\AdminRedeemCodeController::class, 'deleteReward'])->name('rewards.delete');
        Route::get('/logs', [\App\Http\Controllers\Admin\AdminRedeemCodeController::class, 'logs'])->name('logs');
        Route::get('/logs/export', [\App\Http\Controllers\Admin\AdminRedeemCodeController::class, 'exportLogs'])->name('logs.export');
        Route::post('/deliveries/{deliveryId}/retry', [\App\Http\Controllers\Admin\AdminRedeemCodeController::class, 'retryDelivery'])->name('deliveries.retry');
        Route::post('/permissions', [\App\Http\Controllers\Admin\AdminRedeemCodeController::class, 'updatePermissions'])->name('permissions.update');
    });

    // Character Management
    Route::middleware('module:character')->group(function () {
        Route::get('/characters', [\App\Http\Controllers\Admin\AdminCharacterManagementController::class, 'index'])->name('characters');
        Route::get('/characters/settings', [\App\Http\Controllers\Admin\AdminCharacterManagementController::class, 'settings'])->name('characters.settings');
        Route::post('/characters/settings', [\App\Http\Controllers\Admin\AdminCharacterManagementController::class, 'updateSettings'])->name('characters.settings.update');
        Route::get('/characters/{charId}', [\App\Http\Controllers\Admin\AdminCharacterManagementController::class, 'show'])->whereNumber('charId')->name('characters.show');
        Route::post('/characters/{charId}/update', [\App\Http\Controllers\Admin\AdminCharacterManagementController::class, 'update'])->whereNumber('charId')->name('characters.update');
        Route::post('/characters/{charId}/moderate', [\App\Http\Controllers\Admin\AdminCharacterManagementController::class, 'moderate'])->whereNumber('charId')->name('characters.moderate');
        Route::post('/characters/{charId}/give-item', [\App\Http\Controllers\Admin\AdminCharacterManagementController::class, 'giveItem'])->whereNumber('charId')->name('characters.give-item');
        Route::post('/characters/{charId}/container/{container}/{rowId}', [\App\Http\Controllers\Admin\AdminCharacterManagementController::class, 'modifyContainerItem'])->whereNumber(['charId', 'rowId'])->name('characters.container-item');
        Route::post('/characters/{charId}/refund/{transactionId}', [\App\Http\Controllers\Admin\AdminCharacterManagementController::class, 'refundTransaction'])->whereNumber(['charId', 'transactionId'])->name('characters.refund');
        Route::post('/characters/{charId}/notes', [\App\Http\Controllers\Admin\AdminCharacterManagementController::class, 'addNote'])->whereNumber('charId')->name('characters.notes.store');
    });
    Route::get('/character-creation', [\App\Http\Controllers\Admin\AdminCharacterCreationController::class, 'index'])->name('character-creation.index');
    Route::post('/character-creation', [\App\Http\Controllers\Admin\AdminCharacterCreationController::class, 'update'])->name('character-creation.update');
    Route::post('/character-creation/preset', [\App\Http\Controllers\Admin\AdminCharacterCreationController::class, 'applyPreset'])->name('character-creation.preset');

    // Guild Management
    Route::get('/guilds', [AdminController::class, 'guilds'])->name('guilds');

    // News & Content
    Route::get('/news', [AdminController::class, 'news'])->name('news.index');
    Route::get('/news/create', [AdminController::class, 'createNews'])->name('news.create');
    Route::post('/news', [AdminController::class, 'storeNews'])->name('news.store');
    Route::delete('/news/{id}', [AdminController::class, 'deleteNews'])->name('news.delete');

    // Donations
    Route::get('/donations', [AdminController::class, 'donations'])->name('donations');
    Route::post('/donations/{id}/status', [AdminController::class, 'updateDonationStatus'])->name('donations.status');
    Route::post('/donations/grant', [AdminController::class, 'grantDonationReward'])->name('donations.grant');
    Route::get('/donations/packages', [AdminController::class, 'donationPackages'])->name('donations.packages');
    Route::post('/donations/packages', [AdminController::class, 'storeDonationPackage'])->name('donations.packages.store');
    Route::put('/donations/packages/{id}', [AdminController::class, 'updateDonationPackage'])->name('donations.packages.update');
    Route::delete('/donations/packages/{id}', [AdminController::class, 'deleteDonationPackage'])->name('donations.packages.delete');
    Route::post('/donations/packages/{id}/toggle', [AdminController::class, 'toggleDonationPackage'])->name('donations.packages.toggle');
    Route::post('/donations/settings', [AdminController::class, 'updateDonationSettings'])->name('donations.settings.update');
    Route::post('/donations/settings/reset', [AdminController::class, 'resetDefaultDonationSettings'])->name('donations.settings.reset');

    // Downloads Editor
    Route::get('/downloads', [AdminController::class, 'downloads'])->name('downloads.index');
    Route::post('/downloads', [AdminController::class, 'storeDownload'])->name('downloads.store');
    Route::put('/downloads/{id}', [AdminController::class, 'updateDownload'])->name('downloads.update');
    Route::delete('/downloads/{id}', [AdminController::class, 'deleteDownload'])->name('downloads.delete');
    Route::post('/downloads/{id}/toggle', [AdminController::class, 'toggleDownload'])->name('downloads.toggle');

    // Gallery Manager
    Route::get('/gallery', [\App\Http\Controllers\Admin\AdminGalleryController::class, 'index'])->name('gallery.index');
    Route::post('/gallery', [\App\Http\Controllers\Admin\AdminGalleryController::class, 'store'])->name('gallery.store');
    Route::put('/gallery/{id}', [\App\Http\Controllers\Admin\AdminGalleryController::class, 'update'])->name('gallery.update');
    Route::delete('/gallery/{id}', [\App\Http\Controllers\Admin\AdminGalleryController::class, 'destroy'])->name('gallery.destroy');
    Route::post('/gallery/reset', [\App\Http\Controllers\Admin\AdminGalleryController::class, 'resetDefaults'])->name('gallery.reset');

    // Marketplace Manager
    Route::get('/marketplace', [\App\Http\Controllers\Admin\AdminMarketplaceController::class, 'index'])->name('marketplace.index');
    Route::post('/marketplace/settings', [\App\Http\Controllers\Admin\AdminMarketplaceController::class, 'updateSettings'])->name('marketplace.settings');
    Route::post('/marketplace/cancel/{id}', [\App\Http\Controllers\Admin\AdminMarketplaceController::class, 'cancelListing'])->name('marketplace.cancel');
    Route::post('/marketplace/moderate/{id}', [\App\Http\Controllers\Admin\AdminMarketplaceController::class, 'cancelListing'])->name('marketplace.moderate');
    Route::post('/marketplace/return/{id}', [\App\Http\Controllers\Admin\AdminMarketplaceController::class, 'returnItem'])->name('marketplace.return');
    Route::post('/marketplace/refund/{id}', [\App\Http\Controllers\Admin\AdminMarketplaceController::class, 'returnItem'])->name('marketplace.custody.refund');

    // Cash Shop / Web Item Mall Manager (Gated by 'cash_shop' module)
    Route::middleware('module:cash_shop')->prefix('cash-shop')->name('cash-shop.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\AdminCashShopController::class, 'index'])->name('index');
        Route::get('/create', [\App\Http\Controllers\Admin\AdminCashShopController::class, 'create'])->name('create');
        Route::post('/', [\App\Http\Controllers\Admin\AdminCashShopController::class, 'store'])->name('store');
        Route::get('/categories', [\App\Http\Controllers\Admin\AdminCashShopController::class, 'categories'])->name('categories');
        Route::post('/categories', [\App\Http\Controllers\Admin\AdminCashShopController::class, 'storeCategory'])->name('categories.store');
        Route::put('/categories/{category}', [\App\Http\Controllers\Admin\AdminCashShopController::class, 'updateCategory'])->name('categories.update');
        Route::delete('/categories/{category}', [\App\Http\Controllers\Admin\AdminCashShopController::class, 'destroyCategory'])->name('categories.destroy');
        Route::get('/purchases', [\App\Http\Controllers\Admin\AdminCashShopController::class, 'purchases'])->name('purchases');
        Route::get('/items/search', [\App\Http\Controllers\Admin\AdminCashShopController::class, 'searchItems'])->name('items.search');
        Route::get('/{product}/edit', [\App\Http\Controllers\Admin\AdminCashShopController::class, 'edit'])->name('edit');
        Route::put('/{product}', [\App\Http\Controllers\Admin\AdminCashShopController::class, 'update'])->name('update');
        Route::post('/{product}/duplicate', [\App\Http\Controllers\Admin\AdminCashShopController::class, 'duplicate'])->name('duplicate');
        Route::delete('/{product}', [\App\Http\Controllers\Admin\AdminCashShopController::class, 'destroy'])->name('destroy');
    });

    // Support Center Management
    Route::get('/support', [\App\Http\Controllers\Admin\AdminSupportController::class, 'index'])->name('support.index');
    Route::get('/support/settings', [\App\Http\Controllers\Admin\AdminSupportController::class, 'settings'])->name('support.settings');
    Route::post('/support/settings', [\App\Http\Controllers\Admin\AdminSupportController::class, 'updateSettings'])->name('support.settings.update');
    Route::get('/support/tickets/{id}', [\App\Http\Controllers\Admin\AdminSupportController::class, 'show'])->name('support.show');
    Route::post('/support/tickets/{id}/reply', [\App\Http\Controllers\Admin\AdminSupportController::class, 'reply'])->name('support.reply');
    Route::post('/support/tickets/{id}/update', [\App\Http\Controllers\Admin\AdminSupportController::class, 'update'])->name('support.update');
    Route::get('/support/tickets/{id}/attachments/{attachmentId}', [\App\Http\Controllers\Admin\AdminSupportController::class, 'downloadAttachment'])->name('support.attachment');

    // FAQ Management
    Route::prefix('faq')->name('faq.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\AdminFaqController::class, 'index'])->name('index');
        Route::get('/create', [\App\Http\Controllers\Admin\AdminFaqController::class, 'create'])->name('create');
        Route::post('/', [\App\Http\Controllers\Admin\AdminFaqController::class, 'store'])->name('store');
        Route::get('/categories', [\App\Http\Controllers\Admin\AdminFaqController::class, 'categories'])->name('categories');
        Route::post('/categories', [\App\Http\Controllers\Admin\AdminFaqController::class, 'storeCategory'])->name('categories.store');
        Route::put('/categories/{id}', [\App\Http\Controllers\Admin\AdminFaqController::class, 'updateCategory'])->name('categories.update');
        Route::delete('/categories/{id}', [\App\Http\Controllers\Admin\AdminFaqController::class, 'destroyCategory'])->name('categories.destroy');
        Route::get('/{id}/edit', [\App\Http\Controllers\Admin\AdminFaqController::class, 'edit'])->name('edit');
        Route::put('/{id}', [\App\Http\Controllers\Admin\AdminFaqController::class, 'update'])->name('update');
        Route::post('/{id}/toggle', [\App\Http\Controllers\Admin\AdminFaqController::class, 'toggleStatus'])->name('toggle');
        Route::delete('/{id}', [\App\Http\Controllers\Admin\AdminFaqController::class, 'destroy'])->name('destroy');
    });

    // Item Database Search for Admin Selectors
    Route::get('/items/search', [AdminController::class, 'searchItems'])->name('items.search');

    // Modules & Themes
    Route::get('/modules', [AdminController::class, 'modules'])->name('modules');
    Route::post('/modules/{key}/toggle', [AdminController::class, 'toggleModule'])->name('modules.toggle');
    Route::get('/themes', [AdminController::class, 'themes'])->name('themes');
    Route::post('/themes/{theme}/activate', [AdminController::class, 'activateTheme'])->name('themes.activate');

    // Database & YAML Importer
    Route::get('/importer', [AdminController::class, 'importer'])->name('importer');
    Route::post('/importer', [AdminController::class, 'runImport'])->name('importer.run');

    // Logs & Settings
    Route::get('/logs', [AdminController::class, 'activityLogs'])->name('logs');
    Route::get('/settings', [AdminController::class, 'settings'])->name('settings');
    Route::post('/settings', [AdminController::class, 'updateSettings'])->name('settings.update');

    // Ranking Engine, Badges, Rewards & Synchronization Management (Gated by 'rankings' module)
    Route::middleware('module:rankings')->group(function () {
        Route::get('/rankings', [\App\Http\Controllers\Admin\AdminRankingController::class, 'index'])->name('rankings.index');
        Route::post('/rankings/settings', [\App\Http\Controllers\Admin\AdminRankingController::class, 'updateSettings'])->name('rankings.settings');
        Route::post('/rankings/sync', [\App\Http\Controllers\Admin\AdminRankingController::class, 'syncNow'])->name('rankings.sync');
        Route::post('/rankings/token', [\App\Http\Controllers\Admin\AdminRankingController::class, 'regenerateToken'])->name('rankings.token');

        // Badge & Tier Management
        Route::get('/badges', [\App\Http\Controllers\Admin\AdminBadgeController::class, 'index'])->name('badges.index');
        Route::post('/badges', [\App\Http\Controllers\Admin\AdminBadgeController::class, 'store'])->name('badges.store');
        Route::put('/badges/{id}', [\App\Http\Controllers\Admin\AdminBadgeController::class, 'update'])->name('badges.update');
        Route::post('/badges/{id}/toggle', [\App\Http\Controllers\Admin\AdminBadgeController::class, 'toggle'])->name('badges.toggle');
        Route::post('/badges/tiers', [\App\Http\Controllers\Admin\AdminBadgeController::class, 'updateTiers'])->name('badges.tiers');
        Route::post('/badges/assign', [\App\Http\Controllers\Admin\AdminBadgeController::class, 'assign'])->name('badges.assign');
        Route::post('/badges/assignments/{id}/revoke', [\App\Http\Controllers\Admin\AdminBadgeController::class, 'revoke'])->name('badges.revoke');
        Route::post('/badges/recalculate', [\App\Http\Controllers\Admin\AdminBadgeController::class, 'recalculate'])->name('badges.recalculate');

        // Milestone Reward System
        Route::get('/rewards', [\App\Http\Controllers\Admin\AdminRewardController::class, 'index'])->name('rewards.index');
        Route::post('/rewards', [\App\Http\Controllers\Admin\AdminRewardController::class, 'store'])->name('rewards.store');
        Route::post('/rewards/{id}/toggle', [\App\Http\Controllers\Admin\AdminRewardController::class, 'toggle'])->name('rewards.toggle');
        Route::post('/rewards/issuances/{id}/retry', [\App\Http\Controllers\Admin\AdminRewardController::class, 'retry'])->name('rewards.retry');
    });

    // Daily Rewards & Attendance Campaign Management (Gated by 'attendance' module)
    Route::middleware('module:attendance')->group(function () {
        Route::get('/attendance', [\App\Http\Controllers\Admin\AdminAttendanceController::class, 'index'])->name('attendance.index');
        Route::get('/attendance/create', [\App\Http\Controllers\Admin\AdminAttendanceController::class, 'create'])->name('attendance.create');
        Route::post('/attendance', [\App\Http\Controllers\Admin\AdminAttendanceController::class, 'store'])->name('attendance.store');
        Route::get('/attendance/{campaign}/edit', [\App\Http\Controllers\Admin\AdminAttendanceController::class, 'edit'])->name('attendance.edit');
        Route::put('/attendance/{campaign}', [\App\Http\Controllers\Admin\AdminAttendanceController::class, 'update'])->name('attendance.update');
        Route::delete('/attendance/{campaign}', [\App\Http\Controllers\Admin\AdminAttendanceController::class, 'destroy'])->name('attendance.destroy');
        Route::post('/attendance/{campaign}/toggle-status', [\App\Http\Controllers\Admin\AdminAttendanceController::class, 'toggleStatus'])->name('attendance.toggle-status');
        Route::post('/attendance/{campaign}/duplicate', [\App\Http\Controllers\Admin\AdminAttendanceController::class, 'duplicate'])->name('attendance.duplicate');

        // Reward Schedule Builder
        Route::get('/attendance/{campaign}/schedule', [\App\Http\Controllers\Admin\AdminAttendanceController::class, 'schedule'])->name('attendance.schedule');
        Route::post('/attendance/{campaign}/schedule/generate', [\App\Http\Controllers\Admin\AdminAttendanceController::class, 'generateSchedule'])->name('attendance.schedule.generate');
        Route::post('/attendance/{campaign}/schedule/day/{dayNumber}/item', [\App\Http\Controllers\Admin\AdminAttendanceController::class, 'addItem'])->name('attendance.schedule.add-item');
        Route::delete('/attendance/{campaign}/schedule/item/{itemId}', [\App\Http\Controllers\Admin\AdminAttendanceController::class, 'deleteItem'])->name('attendance.schedule.delete-item');
        Route::put('/attendance/{campaign}/schedule/day/{dayNumber}', [\App\Http\Controllers\Admin\AdminAttendanceController::class, 'updateDay'])->name('attendance.schedule.update-day');

        // Deliveries & Reports
        Route::get('/attendance-deliveries', [\App\Http\Controllers\Admin\AdminAttendanceController::class, 'deliveries'])->name('attendance.deliveries');
        Route::post('/attendance-deliveries/{deliveryId}/retry', [\App\Http\Controllers\Admin\AdminAttendanceController::class, 'retryDelivery'])->name('attendance.deliveries.retry');
        Route::get('/attendance-reports', [\App\Http\Controllers\Admin\AdminAttendanceController::class, 'reports'])->name('attendance.reports');
    });

    // Forum & Reputation Administration (Gated by 'forum' module)
    Route::middleware('module:forum')->prefix('forum')->name('forum.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\AdminForumController::class, 'index'])->name('index');
        Route::post('/categories', [\App\Http\Controllers\Admin\AdminForumController::class, 'storeCategory'])->name('categories.store');
        Route::post('/boards', [\App\Http\Controllers\Admin\AdminForumController::class, 'storeBoard'])->name('boards.store');
        Route::post('/boards/{board}/toggle-lock', [\App\Http\Controllers\Admin\AdminForumController::class, 'toggleBoardLock'])->name('boards.toggle-lock');
        Route::post('/reports/{report}/resolve', [\App\Http\Controllers\Admin\AdminForumController::class, 'resolveReport'])->name('reports.resolve');
        Route::get('/reputation', [\App\Http\Controllers\Admin\AdminForumController::class, 'reputationSettings'])->name('reputation.settings');
        Route::post('/reputation', [\App\Http\Controllers\Admin\AdminForumController::class, 'updateReputationSettings'])->name('reputation.settings.update');
        Route::post('/reputation/levels', [\App\Http\Controllers\Admin\AdminForumController::class, 'updateReputationLevels'])->name('reputation.levels.update');
        Route::get('/reputation/history', [\App\Http\Controllers\Admin\AdminForumController::class, 'reputationHistory'])->name('reputation.history');
        Route::post('/reputation/adjust', [\App\Http\Controllers\Admin\AdminForumController::class, 'manualAdjust'])->name('reputation.adjust');
    });

    // Pre-Registration & Campaign Management (Gated by 'pre_registration' module)
    Route::middleware('module:pre_registration')->prefix('pre-registration')->name('pre-registration.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\AdminPreRegistrationController::class, 'index'])->name('index');
        Route::post('/campaigns', [\App\Http\Controllers\Admin\AdminPreRegistrationController::class, 'storeCampaign'])->name('campaigns.store');
        Route::put('/campaigns/{campaign}', [\App\Http\Controllers\Admin\AdminPreRegistrationController::class, 'updateCampaign'])->name('campaigns.update');
        Route::post('/campaigns/{campaign}/duplicate', [\App\Http\Controllers\Admin\AdminPreRegistrationController::class, 'duplicateCampaign'])->name('campaigns.duplicate');
        Route::get('/campaigns/{campaign}/export', [\App\Http\Controllers\Admin\AdminPreRegistrationController::class, 'exportCsv'])->name('campaigns.export');

        Route::post('/registrations/{registration}/approve', [\App\Http\Controllers\Admin\AdminPreRegistrationController::class, 'approveRegistration'])->name('registrations.approve');
        Route::post('/registrations/{registration}/reject', [\App\Http\Controllers\Admin\AdminPreRegistrationController::class, 'rejectRegistration'])->name('registrations.reject');
        Route::post('/registrations/{registration}/convert', [\App\Http\Controllers\Admin\AdminPreRegistrationController::class, 'convertRegistration'])->name('registrations.convert');
        Route::post('/registrations/bulk', [\App\Http\Controllers\Admin\AdminPreRegistrationController::class, 'bulkRegistrations'])->name('registrations.bulk');

        Route::post('/campaigns/{campaign}/milestones', [\App\Http\Controllers\Admin\AdminPreRegistrationController::class, 'storeMilestone'])->name('milestones.store');
        Route::delete('/milestones/{milestone}', [\App\Http\Controllers\Admin\AdminPreRegistrationController::class, 'deleteMilestone'])->name('milestones.delete');

        Route::post('/campaigns/{campaign}/early-bird', [\App\Http\Controllers\Admin\AdminPreRegistrationController::class, 'storeEarlyBirdTier'])->name('early-bird.store');
        Route::delete('/early-bird/{tier}', [\App\Http\Controllers\Admin\AdminPreRegistrationController::class, 'deleteEarlyBirdTier'])->name('early-bird.delete');

        Route::post('/guilds/{guild}/approve', [\App\Http\Controllers\Admin\AdminPreRegistrationController::class, 'approveGuild'])->name('guilds.approve');
        Route::post('/guilds/{guild}/reject', [\App\Http\Controllers\Admin\AdminPreRegistrationController::class, 'rejectGuild'])->name('guilds.reject');
        Route::post('/guilds/{guild}/featured', [\App\Http\Controllers\Admin\AdminPreRegistrationController::class, 'toggleGuildFeatured'])->name('guilds.featured');
        Route::post('/campaigns/{campaign}/guild-rewards', [\App\Http\Controllers\Admin\AdminPreRegistrationController::class, 'storeGuildReward'])->name('guild-rewards.store');

        Route::post('/campaigns/{campaign}/distributions/process', [\App\Http\Controllers\Admin\AdminPreRegistrationController::class, 'processDistributions'])->name('distributions.process');
        Route::post('/distributions/{distribution}/retry', [\App\Http\Controllers\Admin\AdminPreRegistrationController::class, 'retryDistribution'])->name('distributions.retry');

        Route::post('/campaigns/{campaign}/faqs', [\App\Http\Controllers\Admin\AdminPreRegistrationController::class, 'storeFaq'])->name('faqs.store');
        Route::delete('/faqs/{faq}', [\App\Http\Controllers\Admin\AdminPreRegistrationController::class, 'deleteFaq'])->name('faqs.delete');

        Route::post('/permissions', [\App\Http\Controllers\Admin\AdminPreRegistrationController::class, 'updatePermissions'])->name('permissions.update');
    });
});

/*
|--------------------------------------------------------------------------
| Authenticated Emulator Event Ingestion Bridge
|--------------------------------------------------------------------------
*/
Route::prefix('api/emulator')->middleware('module:rankings')->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])->group(function () {
    Route::post('/events', [\App\Http\Controllers\Api\EmulatorEventController::class, 'store'])->name('api.emulator.events.store');
    Route::post('/events/batch', [\App\Http\Controllers\Api\EmulatorEventController::class, 'batch'])->name('api.emulator.events.batch');
});

/*
|--------------------------------------------------------------------------
| Installation Wizard Routes
|--------------------------------------------------------------------------
*/
Route::prefix('install')->name('install.')->group(function () {
    Route::get('/', [\App\Http\Controllers\Install\InstallController::class, 'index'])->name('index');
    Route::get('/requirements', [\App\Http\Controllers\Install\InstallController::class, 'checkRequirements'])->name('requirements');
    Route::get('/download-sql/{type}', [\App\Http\Controllers\Install\InstallController::class, 'downloadSql'])->name('download-sql');
    Route::post('/test-database', [\App\Http\Controllers\Install\InstallController::class, 'testDatabase'])->name('test-database');
    Route::post('/test-game-database', [\App\Http\Controllers\Install\InstallController::class, 'testGameDatabase'])->name('test-game-database');
    Route::post('/setup-environment', [\App\Http\Controllers\Install\InstallController::class, 'setupEnvironment'])->name('setup-environment');
    Route::post('/verify-manual-sql', [\App\Http\Controllers\Install\InstallController::class, 'verifyManualSql'])->name('verify-manual-sql');
    Route::post('/setup-admin', [\App\Http\Controllers\Install\InstallController::class, 'setupAdmin'])->name('setup-admin');
});

