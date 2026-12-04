<?php

namespace App\Models;

use App\Traits\HasAuditTrails;
use Database\Factories\QuestionPackageFactory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string|null $description
 * @property-read Collection<int, Question> $questions
 */
class QuestionPackage extends Model
{
    /** @use HasFactory<QuestionPackageFactory> */
    use HasAuditTrails, HasFactory;

    /**
     * @return HasMany<Question, $this>
     */
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class)->orderBy('position')->orderBy('id');
    }

    /**
     * @return HasMany<Exam, $this>
     */
    public function exams(): HasMany
    {
        return $this->hasMany(Exam::class);
    }

    /**
     * @return LengthAwarePaginator<int, static>
     */
    public static function paginateForManagement(): LengthAwarePaginator
    {
        return static::query()
            ->withCount(['questions', 'exams'])
            ->orderByDesc('id')
            ->paginate(10);
    }

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'description',
        'created_by',
        'updated_by',
        'deleted_by',
    ];
}
