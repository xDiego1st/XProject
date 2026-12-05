<?php

declare(strict_types=1);

namespace App\Extensions\DynamicForms\Models;

use App\Models\DinamisForm\Form;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FormSubmissionValue extends Model
{
    protected $table = 'form_submission_values';

    protected $fillable = [
        'submission_id',
        'form_id',
        'field_key',
        'value_string',
        'value_number',
        'value_date',
        'value_boolean',
    ];

    protected $casts = [
        'submission_id' => 'integer',
        'form_id' => 'integer',
        'value_number' => 'float',
        'value_date' => 'date',
        'value_boolean' => 'boolean',
    ];

    public function submission(): BelongsTo
    {
        return $this->belongsTo(FormSubmission::class, 'submission_id');
    }

    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class, 'form_id');
    }
}
