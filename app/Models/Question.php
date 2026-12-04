<?php

namespace App\Models;

use App\Traits\HasAuditTrails;
use Database\Factories\QuestionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $question_package_id
 * @property int|null $no_soal
 * @property string|null $kode_bab
 * @property string|null $level_kognitif
 * @property string $content
 * @property numeric-string $points
 * @property string|null $pembahasan
 * @property int $position
 */
class Question extends Model
{
    /** @use HasFactory<QuestionFactory> */
    use HasAuditTrails, HasFactory;

    /**
     * @return BelongsTo<QuestionPackage, $this>
     */
    public function questionPackage(): BelongsTo
    {
        return $this->belongsTo(QuestionPackage::class);
    }

    /**
     * @return HasMany<QuestionOption, $this>
     */
    public function options(): HasMany
    {
        return $this->hasMany(QuestionOption::class)->orderBy('position')->orderBy('id');
    }

    /**
     * @var list<string>
     */
    protected $fillable = [
        'question_package_id',
        'no_soal',
        'kode_bab',
        'level_kognitif',
        'content',
        'points',
        'pembahasan',
        'position',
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
            'points' => 'decimal:2',
            'position' => 'integer',
        ];
    }
}
