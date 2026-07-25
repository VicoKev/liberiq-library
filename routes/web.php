<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\LogoutController;
use App\Livewire\ActivityLog\Index as ActivityLogIndex;
use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Auth\ResetPassword;
use App\Livewire\Auth\VerifyOtp;
use App\Livewire\Authors\Index as AuthorsIndex;
use App\Livewire\Books\Import as BooksImport;
use App\Livewire\Books\Index as BooksIndex;
use App\Livewire\Books\Show as BooksShow;
use App\Livewire\Borrowings\Mine as BorrowingsMine;
use App\Livewire\Branches\Index as BranchesIndex;
use App\Livewire\Calendar\Index as CalendarIndex;
use App\Livewire\Categories\Index as CategoriesIndex;
use App\Livewire\Circulation\Desk as CirculationDesk;
use App\Livewire\Collections\Index as CollectionsIndex;
use App\Livewire\Dashboard;
use App\Livewire\Kyc\Index as KycIndex;
use App\Livewire\Kyc\Submit as KycSubmit;
use App\Livewire\MembershipPlans\Index as MembershipPlansIndex;
use App\Livewire\Profile\Edit as ProfileEdit;
use App\Livewire\Publishers\Index as PublishersIndex;
use App\Livewire\Reports\Index as ReportsIndex;
use App\Livewire\Reservations\Index as ReservationsIndex;
use App\Livewire\Roles\Index as RolesIndex;
use App\Livewire\Staff\AcceptInvitation as StaffAcceptInvitation;
use App\Livewire\Staff\Index as StaffIndex;
use App\Livewire\Subscriptions\Show as SubscriptionShow;
use App\Livewire\Wishlist\Index as WishlistIndex;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('dashboard');
    }

    return view('landing');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/register', Register::class)->name('register');
    Route::get('/login', Login::class)->name('login');
    Route::get('/forgot-password', ForgotPassword::class)->name('password.request');
    Route::get('/reset-password/{token}', ResetPassword::class)->name('password.reset');
    Route::get('/staff-invitations/{staffInvitation}/accept', StaffAcceptInvitation::class)->name('staff-invitations.accept');
});

Route::middleware('auth')->group(function () {
    Route::get('/verify-otp', VerifyOtp::class)->name('verify-otp');
    Route::post('/logout', LogoutController::class)->name('logout');

    Route::middleware('otp.verified')->group(function () {
        Route::get('/dashboard', Dashboard::class)->name('dashboard');
        Route::get('/profile', ProfileEdit::class)->name('profile.edit');
        Route::get('/kyc/submit', KycSubmit::class)->name('kyc.submit');
        Route::get('/subscription', SubscriptionShow::class)->name('subscription.index');
        Route::get('/my-borrowings', BorrowingsMine::class)->name('borrowings.mine');
        Route::get('/my-wishlist', WishlistIndex::class)->name('wishlist.index');
        Route::get('/branches', BranchesIndex::class)->name('branches.index');
        Route::get('/staff', StaffIndex::class)->name('staff.index');
        Route::get('/authors', AuthorsIndex::class)->name('authors.index');
        Route::get('/categories', CategoriesIndex::class)->name('categories.index');
        Route::get('/publishers', PublishersIndex::class)->name('publishers.index');
        Route::get('/collections', CollectionsIndex::class)->name('collections.index');
        Route::get('/books', BooksIndex::class)->name('books.index');
        Route::get('/books/import', BooksImport::class)->name('books.import');
        Route::get('/books/{book}', BooksShow::class)->name('books.show');
        Route::get('/circulation', CirculationDesk::class)->name('circulation.desk');
        Route::get('/calendar', CalendarIndex::class)->name('calendar.index');
        Route::get('/reservations', ReservationsIndex::class)->name('reservations.index');
        Route::get('/membership-plans', MembershipPlansIndex::class)->name('membership-plans.index');
        Route::get('/kyc', KycIndex::class)->name('kyc.index');
        Route::get('/roles', RolesIndex::class)->name('roles.index');
        Route::get('/activity-log', ActivityLogIndex::class)->name('activity-log.index');
        Route::get('/reports', ReportsIndex::class)->name('reports.index');
    });
});
