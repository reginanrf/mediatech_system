<?php

namespace App\Providers;

use App\Models\Finance\Payment;
use App\Models\Permission;
use App\Models\Sales\Invoice;
use App\Models\Sales\Quotation;
use App\Models\User;
use App\Policies\InvoicePolicy;
use App\Policies\PaymentPolicy;
use App\Services\Cms\CmsContentService;
use App\View\Composers\PrintDocumentComposer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Satu instance per request agar konten CMS hanya dibaca sekali.
        $this->app->singleton(CmsContentService::class);
    }

    public function boot(): void
    {
        View::composer(array_keys(PrintDocumentComposer::TYPES), PrintDocumentComposer::class);

        Gate::define('view-delivery-notes', fn (User $user) => $user->can('inventory.read') || $user->can('delivery_notes.read'));
        Gate::define('manage-tax-settings', fn (User $user) => $user->roles()->where('roles.is_active', true)
            ->whereIn('role_name', ['Manager', 'Director', 'Finance Manager/Director'])->exists());
        Gate::policy(Invoice::class, InvoicePolicy::class);
        Gate::policy(Payment::class, PaymentPolicy::class);
        // Permission dibaca dari database setiap pemeriksaan. Permission baru
        // dapat langsung dipakai tanpa daftar Gate yang ditulis manual.
        Gate::before(function (?User $user, string $ability) {
            if (! $user) {
                return null;
            }

            if (! $user->is_active) {
                return false;
            }

            if ($user->isSuperAdmin()) {
                return true;
            }

            $isDynamicPermission = Permission::query()
                ->where('permission_code', $ability)
                ->where('is_active', true)
                ->exists();

            return $isDynamicPermission ? $user->hasPermissionTo($ability) : null;
        });

        RateLimiter::for('login', function (Request $request) {
            $email = Str::transliterate(Str::lower(trim((string) $request->input('email'))));

            return [
                Limit::perMinute(5)->by('login:'.$email.'|'.$request->ip()),
                Limit::perMinute(30)->by('login-ip:'.$request->ip()),
            ];
        });

        RateLimiter::for('password-reset', function (Request $request) {
            $email = Str::transliterate(Str::lower(trim((string) $request->input('email'))));

            return [
                Limit::perMinute(3)->by('password-reset:'.$email.'|'.$request->ip()),
                Limit::perMinute(10)->by('password-reset-ip:'.$request->ip()),
            ];
        });

        // Formulir "Hubungi kami" di website publik: batasi per IP agar tidak dibanjiri spam.
        RateLimiter::for('contact', function (Request $request) {
            return [
                Limit::perMinute(3)->by('contact:'.$request->ip()),
                Limit::perHour(15)->by('contact-hour:'.$request->ip()),
            ];
        });

        View::composer(['components.admin.sidebar-admin', 'components.admin.navbar-admin'], function ($view) {
            $alerts = request()->attributes->get('workspace_alerts');
            if ($alerts === null) {
                $alerts = [];
                if (auth()->user()?->can('quotations.read')) {
                    $alerts['quotations'] = [
                        'count' => Quotation::where('status', 'Pending Approval')->count(),
                        'label' => 'quotation menunggu persetujuan',
                        'url' => route('quotations.index', ['status' => 'Pending Approval']),
                    ];
                }
                if (auth()->user()?->can('payments.read')) {
                    $alerts['payments'] = [
                        'count' => Payment::where('status', 'Pending Validation')->count(),
                        'label' => 'pembayaran menunggu validasi',
                        'url' => route('payments.index', ['status' => 'Pending Validation']),
                    ];
                }
                request()->attributes->set('workspace_alerts', $alerts);
            }
            $view->with('workspaceAlerts', $alerts);
        });

        // Bagikan konten CMS ke layout & view publik (header, footer, section).
        View::composer(['layouts.public', 'public.*'], function ($view) {
            $content = app(CmsContentService::class);
            $cms = request()->routeIs('cms.pages.preview')
                ? $content->allWithDrafts()
                : $content->all();

            $view->with('cms', $cms);
        });
    }
}
