<?php

namespace App\Providers;

use App\Contracts\TicketAiService;
use App\Services\Ai\AnthropicTicketAiService;
use App\Services\Ai\FakeTicketAiService;
use App\Services\Ai\FallbackTicketAiService;
use App\Services\Ai\OpenAiTicketAiService;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(TicketAiService::class, function ($app) {
            $driver = config('ai.driver', 'fake');

            return match ($driver) {
                'fake' => $app->make(FakeTicketAiService::class),
                'openai' => $app->make(OpenAiTicketAiService::class),
                'anthropic' => $app->make(AnthropicTicketAiService::class),
                'fallback' => new FallbackTicketAiService(
                    $app->make(OpenAiTicketAiService::class),
                    $app->make(AnthropicTicketAiService::class),
                ),
                default => throw new InvalidArgumentException("Unsupported AI driver [{$driver}]."),
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
