<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\PaymentGateway;
use App\Contracts\SignatureProvider;
use App\Contracts\WhatsAppClient;
use App\Models\Booking;
use App\Models\Contract;
use App\Models\Room;
use App\Policies\BookingPolicy;
use App\Policies\ContractPolicy;
use App\Policies\RoomPolicy;
use App\Services\Integrations\GovBrPortalSignatureProvider;
use App\Services\Payments\InfinitePayGateway;
use App\Services\WhatsApp\MetaWhatsAppClient;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(PaymentGateway::class, InfinitePayGateway::class);
        $this->app->bind(WhatsAppClient::class, MetaWhatsAppClient::class);
        $this->app->bind(SignatureProvider::class, GovBrPortalSignatureProvider::class);
    }

    public function boot(): void
    {
        Gate::policy(Room::class, RoomPolicy::class);
        Gate::policy(Booking::class, BookingPolicy::class);
        Gate::policy(Contract::class, ContractPolicy::class);

        RateLimiter::for('auth', function (Request $request): Limit {
            $cpf = preg_replace('/\D+/', '', (string) $request->input('cpf')) ?? '';

            return Limit::perMinute(10)->by(hash('sha256', $request->ip().'|'.$cpf));
        });
        RateLimiter::for('booking', fn (Request $request): Limit => Limit::perMinute(30)->by((string) optional($request->user())->getAuthIdentifier() ?: $request->ip()));
        RateLimiter::for('webhooks', fn (Request $request): Limit => Limit::perMinute(240)->by($request->ip()));
    }
}
