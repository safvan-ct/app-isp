<?php
namespace App\Models;

use App\Enums\HadithCollectionType;
use App\Enums\HadithImportStatus;
use App\Enums\HadithImportType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One run of any hadith import. Written only by HadithImportLogService. */
class HadithImportLog extends Model
{
    /** A running import that shows no progress for this long was cut off. */
    public const STALE_AFTER_MINUTES = 15;

    protected $fillable = [
        'type',
        'source',
        'title',
        'hadith_collection_id',
        'hadith_book_id',
        'hadith_chapter_id',
        'status',
        'total_parts',
        'done_parts',
        'failed_parts',
        'new_count',
        'updated_count',
        'skipped_count',
        'message',
        'results',
        'issues',
        'created_by',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'type'         => HadithImportType::class,
        'source'       => HadithCollectionType::class,
        'status'       => HadithImportStatus::class,
        'done_parts'   => 'array',
        'failed_parts' => 'array',
        'results'      => 'array',
        'issues'       => 'array',
        'started_at'   => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function book(): BelongsTo
    {
        return $this->belongsTo(HadithBook::class, 'hadith_book_id');
    }

    public function chapter(): BelongsTo
    {
        return $this->belongsTo(HadithChapter::class, 'hadith_chapter_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isCompleted(): bool
    {
        return $this->status === HadithImportStatus::COMPLETED;
    }

    public function displayStatus(): HadithImportStatus
    {
        $stale = $this->status === HadithImportStatus::RUNNING
            && $this->updated_at->lt(now()->subMinutes(self::STALE_AFTER_MINUTES));

        return $stale ? HadithImportStatus::STOPPED : $this->status;
    }

    public function progressPercent(): int
    {
        return $this->total_parts ? (int) round(count($this->done_parts ?? []) / $this->total_parts * 100) : 0;
    }

    /** How many single problems the grouped issues stand for. */
    public function issueCount(): int
    {
        return array_sum(array_column($this->issues ?? [], 'count'));
    }
}
