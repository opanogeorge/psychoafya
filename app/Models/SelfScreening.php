<?php

namespace App\Models;

use App\Support\ScreeningTools;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SelfScreening extends Model
{
    protected $fillable = [
        'user_id', 'tool', 'answers', 'score', 'band', 'reflection', 'summary',
        'ai_summary', 'risk_flag', 'shared_at', 'help_requested_at',
    ];

    protected function casts(): array
    {
        return [
            'answers' => 'array',
            'risk_flag' => 'boolean',
            'shared_at' => 'datetime',
            'help_requested_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function definition(): array
    {
        return ScreeningTools::get($this->tool) ?? ['name' => strtoupper($this->tool), 'short' => strtoupper($this->tool), 'max' => 0];
    }

    public function getToolNameAttribute(): string
    {
        return $this->definition()['short'];
    }

    public function getBandLabelAttribute(): string
    {
        return ScreeningTools::bandFor($this->tool, $this->score)['label'] ?? ucfirst($this->band);
    }

    public function getBandToneAttribute(): string
    {
        return ScreeningTools::bandFor($this->tool, $this->score)['tone'] ?? 'slate';
    }
}
