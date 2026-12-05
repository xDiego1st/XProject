<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\SoftDeletes;

trait InteractsWithMediaSoftDelete
{
    protected static function bootInteractsWithMediaSoftDelete()
    {
        static::deleting(function ($model) {

            // hanya kalau pakai SoftDeletes
            if (! in_array(SoftDeletes::class, class_uses_recursive($model))) {
                return;
            }

            // hanya saat soft delete (bukan force delete)
            if (! $model->isForceDeleting()) {

                $model->media()
                    ->get()
                    ->each(function ($media) {
                        $media->delete(); // ini akan isi deleted_at
                    });
            }
        });

        static::restoring(function ($model) {

            $model->media()
                ->onlyTrashed()
                ->get()
                ->each(function ($media) {
                    $media->restore();
                });
        });
    }
}
