<?php

namespace App\Services\Reports;

use App\Models\User;
use Illuminate\Support\Collection;

class ReportRegistry
{
    public const AREAS = ['sales' => 'Sales', 'finance' => 'Finance', 'operations' => 'Operations', 'customers' => 'Customers'];

    private const REPORTS = [
        SalesRegisterReport::class, SalesSummaryReport::class, PackagePerformanceReport::class, PromoCodeReport::class,
        CollectionsReport::class, OutstandingReport::class, GstReport::class, CancellationReport::class,
        SupplierConfirmationReport::class,
        CustomerReport::class, EnquiryReport::class,
    ];

    /** @return Collection<int, Report> only the reports this user may open */
    public function for(User $user): Collection
    {
        return collect(self::REPORTS)->map(fn ($class) => new $class)->filter(fn (Report $r) => $user->can($r->permission()))->values();
    }

    public function find(string $key): ?Report
    {
        return collect(self::REPORTS)->map(fn ($class) => new $class)->first(fn (Report $r) => $r->key() === $key);
    }
}
