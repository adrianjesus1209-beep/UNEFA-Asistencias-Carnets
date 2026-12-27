<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeacherSubject extends Model
{
    protected $table = 'teacher_subject';

    public $timestamps = false;

    protected $fillable = [
        'teacher_id',
        'subject_id',
        'assigned_by_id',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(UserAccount::class, 'teacher_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(UserAccount::class, 'assigned_by_id');
    }
}