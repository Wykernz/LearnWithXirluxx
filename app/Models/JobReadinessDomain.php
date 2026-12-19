<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobReadinessDomain extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'slug',
        'name',
        'description',
        'weight',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'weight' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return HasMany<InterviewQuestion, $this>
     */
    public function interviewQuestions(): HasMany
    {
        return $this->hasMany(InterviewQuestion::class)->orderBy('sort_order');
    }
}
