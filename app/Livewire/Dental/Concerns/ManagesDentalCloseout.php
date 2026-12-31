<?php

namespace App\Livewire\Dental\Concerns;

use App\Services\Dental\DentalAnalyticsService;
use App\Support\DentalClinicContext;
use Carbon\Carbon;

trait ManagesDentalCloseout
{
    public string $closeoutDate = '';

    /**
     * @return array<string, mixed>|null
     */
    protected function buildCloseoutReport(DentalClinicContext $ctx): ?array
    {
        if ($this->activeTab !== 'closeout') {
            return null;
        }

        try {
            $date = Carbon::parse($this->closeoutDate ?: today()->toDateString());
        } catch (\Throwable) {
            $date = today();
        }

        return app(DentalAnalyticsService::class)->dailyCloseout($ctx->clinic, $date);
    }
}
