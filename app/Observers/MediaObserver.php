<?php

namespace App\Observers;

use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;

class MediaObserver
{
    /**
     * Handle model deleting (soft delete & force delete)
     */
    public function deleting(Model $model): void
    {
        // Hanya untuk model yang pakai Spatie Media
        if (! $model instanceof HasMedia) {
            return;
        }

        // Jika model tidak pakai SoftDeletes, skip
        if (! method_exists($model, 'isForceDeleting')) {
            return;
        }

        // 🔹 SOFT DELETE
        if (! $model->isForceDeleting()) {

            // Media ikut soft delete (tidak hapus file)
            $model->media()
                ->get()
                ->each(fn ($media) => $media->delete());

            return;
        }

        // 🔥 FORCE DELETE
        // Hapus permanen semua media + file
        $model->media()
            ->withTrashed()
            ->get()
            ->each(fn ($media) => $media->forceDelete());
    }

    /**
     * Handle model restoring
     */
    public function restoring(Model $model): void
    {
        if (! $model instanceof HasMedia) {
            return;
        }

        // Restore media yang ikut ke-soft delete
        $model->media()
            ->onlyTrashed()
            ->get()
            ->each(fn ($media) => $media->restore());
    }
}
