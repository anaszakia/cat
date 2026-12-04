<?php

namespace App\Models;

use App\Traits\HasAuditTrails;
use Database\Factories\ExamFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $question_package_id
 * @property string $title
 * @property string|null $instructions
 * @property Carbon $starts_at
 * @property Carbon $ends_at
 * @property int $duration_minutes
 * @property int $max_attempts
 * @property bool $shuffle_questions
 * @property bool $shuffle_options
 * @property bool $results_visible
 * @property string $status
 * @property int|null $participant_attempts_count
 * @property-read QuestionPackage|null $questionPackage
 */
class Exam extends Model
{
    /** @use HasFactory<ExamFactory> */
    use HasAuditTrails, HasFactory;

    /**
     * @return BelongsTo<QuestionPackage, $this>
     */
    public function questionPackage(): BelongsTo
    {
        return $this->belongsTo(QuestionPackage::class);
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'exam_participants')->withPivot('assigned_at');
    }

    /**
     * @return HasMany<ExamAttempt, $this>
     */
    public function attempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class);
    }

    /**
     * @var list<string>
     */
    protected $fillable = [
        'question_package_id',
        'title',
        'instructions',
        'starts_at',
        'ends_at',
        'duration_minutes',
        'max_attempts',
        'shuffle_questions',
        'shuffle_options',
        'results_visible',
        'status',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'duration_minutes' => 'integer',
            'max_attempts' => 'integer',
            'shuffle_questions' => 'boolean',
            'shuffle_options' => 'boolean',
            'results_visible' => 'boolean',
        ];
    }
}
