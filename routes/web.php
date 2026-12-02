<?php

use App\Http\Controllers\AdminInvoiceController;
use App\Http\Controllers\Auth\AdminForgotPasswordController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Auth\SignUpController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\BrandGuidelineController;
use App\Http\Controllers\CaseStudyController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\Checkout\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\GiftCardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LangController;
use App\Http\Controllers\MediaInquiryController;
use App\Http\Controllers\MediaResourceController;
use App\Http\Controllers\MediaVideoController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PressReleaseController;
use App\Http\Controllers\RadioShowController;
use App\Http\Controllers\RandomActsOfKindnessController;
use App\Http\Controllers\RecommendedController;
use App\Http\Controllers\RequestInformationController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\ServicePageController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\TalkShowGuestController;
use App\Http\Controllers\TestimonialController;
use App\Http\Middleware\CheckUserLogin;

Route::get('/', [HomeController::class, 'index'])->name('home');

// ==============================
// USER DASHBOARD ROUTES
// ==============================
Route::middleware(CheckUserLogin::class)->prefix('dashboard')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/orders', [DashboardController::class, 'orders'])->name('dashboard.orders');
    Route::get('/order_invoice/{order_id}', [DashboardController::class, 'orderInvoice'])->name('dashboard.order_invoice');
    Route::get('/user_settings', [DashboardController::class, 'userSettings'])->name('dashboard.user_settings');
    Route::get('/user_settings_update/{user_id}', [DashboardController::class, 'userSettingsUpdate'])->name('dashboard.user_settings_update');
    Route::post('/user_settings_validate/{user_id}', [DashboardController::class, 'userSettingsValidate'])->name('dashboard.user_settings_validate');

    Route::get('/giftcard', [DashboardController::class, 'giftcard'])->name('dashboard.giftcard');
    Route::get('/giftcard_invoice/{order_id}', [DashboardController::class, 'giftcardInvoice'])->name('dashboard.giftcard_invoice');
    Route::get('/testimonial', [DashboardController::class, 'testimonial'])->name('dashboard.testimonial');
    Route::get('/testimonial_add/{id?}', [DashboardController::class, 'testimonialAdd'])->name('dashboard.testimonial_add');
    Route::post('/testimonial_validate/{id?}', [DashboardController::class, 'testimonialValidate'])->name('dashboard.testimonial_validate');
});

// ==============================
// AUTHENTICATION ROUTES
// ==============================
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('login.submit');

Route::get('/sign-up', [SignUpController::class, 'showSignUpForm'])->name('sign-up');
Route::post('/sign-up/validate', [SignUpController::class, 'validate'])
    ->name('sign-up.validate')
    ->middleware('throttle:5,1');

Route::get('/forgot-password', [ForgotPasswordController::class, 'showForm'])->name('forgot-password');
Route::post('/forgot-pass', [ForgotPasswordController::class, 'sendResetLink'])
    ->name('forgot-pass')
    ->middleware('throttle:5,1');
Route::get('/reset-password/{token}', [ResetPasswordController::class, 'showResetForm'])->name('reset-password');
Route::post('/reset-password', [ResetPasswordController::class, 'reset'])
    ->name('reset-password.update')
    ->middleware('throttle:5,1');

// ==============================
// ADMIN PASSWORD RESET ROUTES
// Token-based reset replacing the original CI admin Forgot_password backdoor
// (which logged you in with only an email address).
// ==============================
Route::get('/admin/forgot-password', [AdminForgotPasswordController::class, 'showForm'])
    ->name('admin.forgot-password');
Route::post('/admin/forgot-password', [AdminForgotPasswordController::class, 'send'])
    ->name('admin.forgot-password.send')
    ->middleware('throttle:5,1');
Route::get('/admin/reset-password/{token}', [AdminForgotPasswordController::class, 'showResetForm'])
    ->name('admin.reset-password');
Route::post('/admin/reset-password', [AdminForgotPasswordController::class, 'reset'])
    ->name('admin.reset-password.update')
    ->middleware('throttle:5,1');

// ==============================
// ADMIN INVOICE ROUTES (parity: CI admin/orders/transaction_invoice)
// ==============================
Route::middleware('auth:admin')->prefix('admin')->group(function () {
    Route::get('/order_invoice/{order_id}', [AdminInvoiceController::class, 'orderInvoice'])
        ->name('admin.order_invoice');
    Route::get('/giftcard_invoice/{order_id}', [AdminInvoiceController::class, 'giftcardInvoice'])
        ->name('admin.giftcard_invoice');
    Route::get('/talk_show/{talkShow}/signed-pdf', [ContactController::class, 'downloadSignedPdf'])
        ->name('admin.talk_show.signed_pdf');
});

Route::post('/logout', [LogoutController::class, 'logout'])->name('logout');

// ==============================
// CONTACT ROUTES
// ==============================
Route::get('/contact', [ContactController::class, 'show'])->name('contact');
Route::post('/contact', [ContactController::class, 'submit'])
    ->name('contact.submit')
    ->middleware('throttle:5,1');
Route::post('/home/interview_submit', [ContactController::class, 'interviewSubmit'])
    ->name('contact.interview')
    ->middleware('throttle:5,1');
Route::post('/home/load_restaurants', [ContactController::class, 'loadWork'])
    ->name('contact.load_restaurants');

// Newsletter: local handler by default; production can point the form at
// Mailchimp with NEWSLETTER_FORM_ACTION instead.
Route::post('/newsletter/subscribe', [NewsletterController::class, 'subscribe'])
    ->name('newsletter.subscribe');

Route::get('/newsletter/confirm/{token}', [NewsletterController::class, 'confirm'])
    ->name('newsletter.confirm')
    ->where('token', '[A-Za-z0-9]+');

Route::get('/newsletter/unsubscribe/{token}', [NewsletterController::class, 'unsubscribe'])
    ->name('newsletter.unsubscribe')
    ->where('token', '[A-Za-z0-9]+');

// ==============================
// CART ROUTES
// ==============================
Route::get('/cart', [CartController::class, 'index'])->name('cart');
Route::post('/cart/updateItemQty/{rowid}/{qty}', [CartController::class, 'updateItemQty'])
    ->name('cart.update')
    ->middleware('throttle:30,1');
Route::post('/cart/couponCode/{code}', [CartController::class, 'couponCode'])
    ->name('cart.coupon')
    ->middleware('throttle:10,1');
Route::post('/cart/removeItem/{rowid}', [CartController::class, 'removeItem'])->name('cart.remove');

// ==============================
// CHECKOUT & ORDER ROUTES
// ==============================

Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout')->middleware('auth.user');
Route::get('/checkout-confirm', [CheckoutController::class, 'confirm'])->name('checkout.confirm')->middleware('auth.user');
Route::post('/home/placeOrder', [CheckoutController::class, 'placeOrder'])
    ->name('place.order')
    ->middleware('throttle:10,1');
Route::post('/home/placeOrderGiftcard', [CheckoutController::class, 'placeOrderGiftCard'])
    ->name('place.gift')
    ->middleware('throttle:10,1');
Route::post('/home/checkout_from_data', [CheckoutController::class, 'saveFormData'])
    ->name('checkout.data')
    ->middleware('throttle:10,1');
Route::post('/home/chargeCreditCard', [PaymentController::class, 'chargeCreditCard'])
    ->name('charge.card')
    ->middleware('throttle:5,1');
Route::get('/checkout-success', [CheckoutController::class, 'success'])->name('checkout.success');

// ==============================
// ADD TO CART
// ==============================
Route::post('/home/addToCartPackages', [CartController::class, 'addPackages'])
    ->name('add.cart.packages')
    ->middleware('throttle:30,1');
Route::post('/home/addToCartGift', [CartController::class, 'addGiftCard'])
    ->name('add.cart.gift')
    ->middleware('throttle:30,1');
Route::get('/home/single_package/{id}', [PackageController::class, 'single'])->name('single.package');

// ==============================
// PACKAGES
// ==============================
Route::get('/packages', [PackageController::class, 'list'])->name('packages');
Route::get('/packages/{category}', [PackageController::class, 'detail'])->name('packages.detail');

// ==============================
// NEWS (ported from CI: home/news_list + home/news_detail)
// ==============================
Route::get('/news', [NewsController::class, 'list'])->name('news');
Route::get('/news/index/{start}', [NewsController::class, 'list'])->name('news.index');
Route::get('/news/{link}', [NewsController::class, 'detail'])->name('news.detail');

// Blog detail route used by the news page sidebar; the full blog feature ships separately.
Route::get('/blog/{link}', [BlogController::class, 'detail'])->name('blog.detail');

// ==============================
// CONTENT PAGE STUBS (placeholder until real pages are built)
// ==============================
Route::get('/it-service-providers-in-new-jersey-for-homes-and-businesses', [PageController::class, 'show'])->name('it-service-providers-in-new-jersey-for-homes-and-businesses');
Route::get('/network-cyber-security-internet-safety', [PageController::class, 'show'])->name('network-cyber-security-internet-safety');
Route::get('/hardware-firewalls-and-utm-devices', [PageController::class, 'show'])->name('hardware-firewalls-and-utm-devices');
Route::get('/antivirus-malware-ransomware-vunerability-endpoint-management-solutions', fn () => view('frontend.coming-soon'))->name('antivirus-malware-ransomware-vunerability-endpoint-management-solutions');
Route::get('/ai-solutions-for-businesses-consumers-safe-secure-ai-integrations-in-nj-and-beyond', [PageController::class, 'show'])->name('ai-solutions-for-businesses-consumers-safe-secure-ai-integrations-in-nj-and-beyond');
Route::get('/technical-relocation-services', [PageController::class, 'show'])->name('technical-relocation-services');

Route::get('/about-us', [PageController::class, 'show'])->name('about-us');
Route::get('/about', fn () => view('frontend.coming-soon'))->name('about');
Route::get('/our-mission', [PageController::class, 'show'])->name('our-mission');
Route::get('/our-dei-diversiety-equity-inclusion-non-discrimination-policy', [PageController::class, 'show'])->name('our-dei-diversiety-equity-inclusion-non-discrimination-policy');
Route::get('/why-choose-jmor', [PageController::class, 'show'])->name('why-choose-jmor');
Route::get('/testimonials', [TestimonialController::class, 'index'])->name('testimonials');
Route::get('/technology-guides-it-resources-the-jmor-connection-inc', [PageController::class, 'show'])->name('technology-guides-it-resources-the-jmor-connection-inc');
Route::get('/events', [EventController::class, 'posts'])->name('events');
Route::get('/events/{link}', [EventController::class, 'detail'])->name('events.detail');

Route::get('/case-studies', [CaseStudyController::class, 'posts'])->name('case-studies');
Route::get('/case-studies/{link}', [CaseStudyController::class, 'detail'])->name('case-studies.detail');

Route::get('/jmor-shows', [RadioShowController::class, 'posts'])->name('jmor-shows');
Route::get('/jmor-shows/{link}', [RadioShowController::class, 'detail'])->name('jmor-shows.detail');
Route::get('/category-jmor-shows/{category}', [RadioShowController::class, 'category'])->name('category-jmor-shows');
Route::get('/category-jmor-shows/{category}/{year}', [RadioShowController::class, 'category'])->name('category-jmor-shows.year');

// Guest appearances are their own feed, separate from the main blog (020).
Route::get('/shows-i-appeared-as-a-guest-on', [RadioShowController::class, 'guestAppearances'])
    ->name('guest-appearances');

// The old "JMOR Tech Talk Cast" page duplicated "JMOR Tech Talk Show" and split
// its search authority, so both legacy URLs permanently redirect to the show
// category feed (023).
Route::redirect('/jmor-tech-talk-cast', '/category-jmor-shows/jmor-tech-talk-show', 301);
Route::redirect('/jmor-tech-talk-show', '/category-jmor-shows/jmor-tech-talk-show', 301);
Route::post('/home/get_categories_list', [RadioShowController::class, 'categoriesList'])
    ->name('radio.categories-list');
Route::get('/search-shows', [SearchController::class, 'radio'])->name('search-shows');
Route::get('/the-jmor-store', fn () => view('frontend.coming-soon'))->name('the-jmor-store');

Route::get('/refund-policy', fn () => app(PageController::class)->show('refund-policy'))->name('refund-policy');
Route::get('/privacy-policy', fn () => app(PageController::class)->show('privacy-policy'))->name('privacy-policy');
Route::get('/terms', fn () => app(PageController::class)->show('terms-and-conditions'))->name('terms');
Route::get('/sitemap', [SitemapController::class, 'index'])->name('sitemap');
Route::get('/home/sitemap_xml', [SitemapController::class, 'xml'])->name('sitemap_xml');
Route::get('/home/sitemap_xml_upload', [SitemapController::class, 'ping'])->name('sitemap_xml_upload');

Route::get('/solutions', fn () => app(PageController::class)->show('solutions'))->name('solutions');
Route::get('/service', [ServicePageController::class, 'list'])->name('service');
Route::get('/service/{link}', [ServicePageController::class, 'detail'])->name('service.detail');

Route::get('/attorneys-law-firms', [PageController::class, 'show'])->name('attorneys-law-firms');
Route::get('/cpa-firms', [PageController::class, 'show'])->name('cpa-firms');
Route::get('/dentists', [PageController::class, 'show'])->name('dentists');
Route::get('/general-practice-doctors', [PageController::class, 'show'])->name('general-practice-doctors');
Route::get('/fast-food-restaurants', [PageController::class, 'show'])->name('fast-food-restaurants');
Route::get('/manufacturers', [PageController::class, 'show'])->name('manufacturers');
Route::get('/office-managers', [PageController::class, 'show'])->name('office-managers');

Route::get('/gift-card', [GiftCardController::class, 'list'])->name('gift-card');
Route::get('/search', [SearchController::class, 'content'])
    ->name('search')
    ->middleware('throttle:30,1');
Route::post('/search', [SearchController::class, 'content'])
    ->name('search.submit')
    ->middleware('throttle:30,1');

// ==============================
// DB MENU LINK STUBS (extra menu items surfaced in the megamenu)
// ==============================
Route::get('/we-serve', fn () => app(PageController::class)->show('we-serve'))->name('we-serve');
Route::get('/social', fn () => view('frontend.coming-soon'))->name('social');
Route::get('/request-information', [RequestInformationController::class, 'index'])->name('request-information');
Route::post('/request-information', [RequestInformationController::class, 'validate'])
    ->name('request-information.validate')
    ->middleware('throttle:5,1');
Route::get('/custom-built-technology-solutions-in-nj', [PageController::class, 'show'])->name('custom-built-technology-solutions-in-nj');
Route::get('/it-support-solutions-for-new-jersey-businesses-and-homes-the-jmor-connection', [PageController::class, 'show'])->name('it-support-solutions-for-new-jersey-businesses-and-homes-the-jmor-connection');
// Print management never had published content; the live site serves it from the
// home page, so this legacy URL keeps working as a permanent redirect (014).
Route::redirect('/print-management-solution', '/', 301)->name('print-management-solution');
Route::get('/remote-employee-engagement-solutions', [PageController::class, 'show'])->name('remote-employee-engagement-solutions');
Route::get('/covid19-remote-friendly-support-service', [PageController::class, 'show'])->name('covid19-remote-friendly-support-service');
// The original linktree page only pointed at the JMOR Linktree profile (017).
Route::redirect('/linktree', 'https://linktr.ee/johncmorleyserialentrepreneur', 301)->name('linktree');
Route::get('/jmor-tech-byte-sized-blunders-laugh-and-learn', [PageController::class, 'show'])->name('jmor-tech-byte-sized-blunders-laugh-and-learn');
Route::get('/blog', [BlogController::class, 'posts'])->name('blog');
Route::get('/blog/blog/{link}', fn (string $link) => redirect()->route('blog.detail', $link, 301))->name('blog.legacy_redirect');

Route::get('/recommended', [RecommendedController::class, 'posts'])->name('recommended');
Route::get('/recommended/{link}', [RecommendedController::class, 'detail'])->name('recommended.detail');
Route::get('/random-acts-of-kindness', [RandomActsOfKindnessController::class, 'posts'])->name('random-acts-of-kindness');
Route::get('/random-acts-of-kindness/{link}', [RandomActsOfKindnessController::class, 'detail'])->name('random-acts-of-kindness.detail');
// "JMOR Tech Talk Cast" is gone: the show lives on the canonical category feed
// and this legacy URL keeps its inbound links working (023).
Route::get('/media-resources', [MediaResourceController::class, 'posts'])->name('media-resources');
Route::get('/media-resources/{link}', [MediaResourceController::class, 'detail'])->name('media-resources.detail');
Route::get('/media-video', [MediaVideoController::class, 'posts'])->name('media-video');
Route::get('/media-video/{link}', [MediaVideoController::class, 'detail'])->name('media-video.detail');
Route::get('/press-releases', [PressReleaseController::class, 'posts'])->name('press-releases');
Route::get('/press-releases/{link}', [PressReleaseController::class, 'detail'])->name('press-releases.detail');
Route::get('/brand-guidelines', [BrandGuidelineController::class, 'posts'])->name('brand-guidelines');
Route::get('/brand-guidelines/{link}', [BrandGuidelineController::class, 'detail'])->name('brand-guidelines.detail');
Route::get('/media-inquiries', [MediaInquiryController::class, 'index'])->name('media-inquiries');
Route::post('/media-inquiries', [MediaInquiryController::class, 'validate'])
    ->name('media-inquiries.validate')
    ->middleware('throttle:5,1');
Route::get('/pcs', fn () => view('frontend.coming-soon'))->name('pcs');
Route::get('/servers', fn () => view('frontend.coming-soon'))->name('servers');
Route::get('/laptops', fn () => view('frontend.coming-soon'))->name('laptops');
Route::get('/accessories', fn () => view('frontend.coming-soon'))->name('accessories');
Route::get('/it-tech-support-services-in-nj', [PageController::class, 'show'])->name('it-tech-support-services-in-nj');
Route::get('/custom-built-solutions', [PageController::class, 'show'])->name('custom-built-solutions');
Route::get('/nj-technical-relocation-services', [PageController::class, 'show'])->name('nj-technical-relocation-services');

Route::get('/lang/change/{name}', [LangController::class, 'change'])->name('lang.change');
Route::get('/category/index/{id?}', [CategoryController::class, 'index'])->name('category.index');
Route::get('/home/talk_show_checkout', [TalkShowGuestController::class, 'checkout'])->name('talk-show.checkout');
Route::post('/home/guestchargecard', [TalkShowGuestController::class, 'charge'])
    ->name('talk-show.charge')
    ->middleware('throttle:5,1');

// Legacy CI 410s (original: Home::gone_410 for old product/category URLs)
Route::get('/product/edit/{id}', fn () => response('This page has been permanently removed.', 410));
Route::get('/cate/{id}', fn () => response('This page has been permanently removed.', 410));

// CMS pages catch-all (must be last)
Route::get('/{pageLink}', [PageController::class, 'show'])->name('pages');
