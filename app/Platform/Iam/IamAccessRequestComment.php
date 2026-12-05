<?php

declare(strict_types=1);

namespace App\Platform\Iam;

use App\Models\Iam\IamAccessRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IamAccessRequestComment extends Model
{
    protected $table = 'iam_access_request_comments';

    protected $fillable = [
        'access_request_id',
        'user_id',
        'comment',
        'is_internal',
    ];

    protected $casts = [
        'is_internal' => 'boolean',
    ];

    public function request(): BelongsTo
    {
        return $this->belongsTo(IamAccessRequest::class, 'access_request_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
