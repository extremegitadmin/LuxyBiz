<?php

namespace App\Console\Commands;

use App\Models\TourCategory;
use App\Models\TourPackage;
use App\Models\TourPackageImage;
use App\Models\TourSubcategory;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/** One time: copies images saved earlier into uploads/ and updates the database paths. */
class MoveUploads extends Command
{
    protected $signature = 'uploads:move';

    protected $description = 'Copy old tour images into the public uploads folder';

    public function handle(): int
    {
        $targets = [
            [TourCategory::class, 'image', 'uploads/tour-categories'],
            [TourSubcategory::class, 'image', 'uploads/tour-subcategories'],
            [TourPackage::class, 'cover_image', 'uploads/tour-packages/covers'],
            [TourPackageImage::class, 'image_path', 'uploads/tour-packages/gallery'],
        ];
        $roots = array_filter([config('uploads.old_root'), storage_path('app/public'), public_path('storage'), public_path()]);

        foreach ($targets as [$model, $column, $folder]) {
            foreach ($model::whereNotNull($column)->where($column, 'not like', 'uploads/%')->get() as $row) {
                $old = $row->{$column};
                $source = collect($roots)->map(fn ($root) => rtrim($root, '/\\') . '/' . $old)
                    ->first(fn ($file) => is_file($file));

                if (! $source) {
                    $this->warn("Missing, upload again: {$old}");
                    continue;
                }

                $new = $folder . '/' . $row->getKey() . '-' . basename($old);
                File::ensureDirectoryExists(public_path($folder));
                File::copy($source, public_path($new));
                $row->update([$column => $new]);
                $this->line("{$old} -> {$new}");
            }
        }

        return self::SUCCESS;
    }
}
