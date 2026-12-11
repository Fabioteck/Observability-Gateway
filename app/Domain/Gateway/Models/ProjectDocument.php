<?php

declare(strict_types=1);

namespace App\Domain\Gateway\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectDocument extends Model
{
    protected $table = 'project_documents';

    protected $fillable = [
        'domain_id',
        'language',
        'title',
        'summary_pitch',
        'logo_path',
        'md_path',
        'pdf_path',
        'file_size',
        'version_hash',
        'generated_at',
    ];

    protected $casts = [
        'file_size' => 'integer',
        'generated_at' => 'datetime',
    ];

    public function domain(): BelongsTo
    {
        return $this->belongsTo(Domain::class);
    }
}
