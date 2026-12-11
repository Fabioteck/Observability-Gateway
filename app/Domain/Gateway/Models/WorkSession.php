<?php

declare(strict_types=1);

namespace App\Domain\Gateway\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkSession extends Model
{
    protected $table = 'work_sessions';

    protected $fillable = [
        'domain_id',
        'title',
        'italian_label',
        'markdown_filename',
        'category',
        'done_summary',
        'todo_summary',
        'architectural_notes',
        'git_pushed',
        'git_commit_hash',
        'ai_assisted',
        'human_visits_snapshot',
        'human_today_snapshot',
        'bot_visits_snapshot',
        'active_domains_snapshot',
        'disk_usage_snapshot',
        'metrics_payload',
    ];

    protected $casts = [
        'git_pushed' => 'boolean',
        'ai_assisted' => 'boolean',
        'metrics_payload' => 'array',
    ];

    public function domain(): BelongsTo
    {
        return $this->belongsTo(Domain::class, 'domain_id');
    }
}
