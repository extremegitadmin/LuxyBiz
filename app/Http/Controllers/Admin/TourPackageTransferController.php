<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TourPackage;
use App\Support\PackageTransfer;
use Illuminate\Http\Request;
use RuntimeException;

class TourPackageTransferController extends Controller
{
    /** Exports all packages, or only those matching the current search / category. */
    public function export(Request $request, PackageTransfer $transfer)
    {
        $search   = trim((string) $request->query('search'));
        $category = $request->integer('category');

        $packages = TourPackage::query()
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                ->where('title', 'like', "%{$search}%")
                ->orWhere('tour_code', 'like', "%{$search}%")
                ->orWhereHas('category', fn ($c) => $c->where('name', 'like', "%{$search}%"))))
            ->when($category, fn ($query) => $query->where('tour_category_id', $category))
            ->orderBy('id')
            ->get();

        return response()
            ->download($transfer->export($packages), 'tour-packages-' . now()->format('Y-m-d-His') . '.xlsx')
            ->deleteFileAfterSend();
    }

    public function template(PackageTransfer $transfer)
    {
        return response()
            ->download($transfer->export([]), 'tour-package-template.xlsx')
            ->deleteFileAfterSend();
    }

    public function import(Request $request, PackageTransfer $transfer)
    {
        $request->validate(['file' => 'required|file|mimes:xlsx|extensions:xlsx|max:10240']);

        try {
            $count = $transfer->import($request->file('file')->getRealPath());
        } catch (RuntimeException $e) {
            report($e);

            return back()->withErrors(['file' => 'Nothing was imported. ' . $e->getMessage()]);
        }

        return back()->with('success', "Import complete: {$count['created']} created, {$count['updated']} updated.");
    }
}
