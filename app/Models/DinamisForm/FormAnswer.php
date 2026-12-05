<?php

declare(strict_types=1);

namespace App\Models\DinamisForm;

use App\Models\User;
use App\Traits\Auditable;
use App\Traits\HasPolymorphicMedia;
use App\Traits\HasRowLevelSecurity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\MediaLibrary\HasMedia;

class FormAnswer extends Model implements HasMedia
{
    use Auditable;
    use HasFactory;
    use HasPolymorphicMedia;
    use HasRowLevelSecurity;
    use SoftDeletes;

    protected $fillable = [
        'form_id',
        'created_by',
        'answers',
        'logs',
    ];

    protected $table = 'form_answers';

    /** @var array<int, string> */
    protected array $auditOnly = ['answers'];

    /**
     * Slug formulir yang memakai authoritative repeatable (opsional oleh aplikasi turunan).
     *
     * @var array<int, string>
     */
    public const AUTHORITATIVE_SURVEYS = [];

    /**
     * Key identity yang bersifat authoritative (opsional oleh aplikasi turunan).
     *
     * @var array<int, string>
     */
    public const AUTHORITATIVE_KEYS = [];

    public function usesAuthoritativeRepeatable(): bool
    {
        return in_array(
            optional($this->form)->slug,
            self::AUTHORITATIVE_SURVEYS,
            true
        );
    }

    public function registerMediaCollections(): void
    {
        $this
            ->addMediaCollection('form_uploads')
            ->useDisk('private');
    }

    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class, 'form_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
