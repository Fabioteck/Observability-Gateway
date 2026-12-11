<?php

declare(strict_types=1);

namespace App\Domain\Gateway\Models;

use Illuminate\Database\Eloquent\Model;

class Domain extends Model
{
    protected $table = 'domains';

    protected $fillable = [
        'slug',
        'name',
        'folder_path',
        'redirect_url',
        'is_active',
        'operational_status',
        'auto_git_enabled',
        'git_remote_url',
        'git_branch',
        'last_synced_at',
        'last_commit_hash',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'auto_git_enabled' => 'boolean',
        'last_synced_at' => 'datetime',
    ];

    public function clicks()
    {
        return $this->hasMany(GatewayClick::class, 'slug', 'slug');
    }

    public function documents()
    {
        return $this->hasMany(ProjectDocument::class);
    }
}
