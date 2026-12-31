<?php

namespace App\Models;

use App\Traits\ModelTrait;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Translatable\HasTranslations;

class Faq extends Model
{
    use HasFactory;
    use ModelTrait;
    use HasTranslations;

    protected $fillable = [
        'question',
        'answer',
        'icon',
        'sort_order',
        'is_active',
    ];

    public $translatable = ['question', 'answer'];

    protected $casts = [
        'question' => 'array',
        'answer' => 'array',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    protected array $filters = [
        'question',
        'is_active',
    ];

    public function scopeOfQuestion(Builder $query, string $question): Builder
    {
        return $query->where(function (Builder $q) use ($question) {
            $q->where('question->en', 'LIKE', "%{$question}%")
                ->orWhere('question->ar', 'LIKE', "%{$question}%")
                ->orWhere('answer->en', 'LIKE', "%{$question}%")
                ->orWhere('answer->ar', 'LIKE', "%{$question}%");
        });
    }

    public function scopeOfIs_active(Builder $query, mixed $isActive): Builder
    {
        return $query->where('is_active', filter_var($isActive, FILTER_VALIDATE_BOOLEAN));
    }

    public function feedbacks(): HasMany
    {
        return $this->hasMany(FaqFeedback::class, 'faq_id');
    }
}
