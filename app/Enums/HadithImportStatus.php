<?php
namespace App\Enums;

enum HadithImportStatus: string {
    /** Waits for the queue worker. */
    case QUEUED    = 'queued';
    case RUNNING   = 'running';
    case COMPLETED = 'completed';
    case PARTIAL   = 'partial';
    case FAILED    = 'failed';

    /** Never stored: a running import without any progress for a while (see HadithImportLog::displayStatus). */
    case STOPPED = 'stopped';

    public function label(): string
    {
        return match ($this) {
            self::QUEUED    => 'Waiting',
            self::RUNNING   => 'Running',
            self::COMPLETED => 'Completed',
            self::PARTIAL   => 'Partly done',
            self::FAILED    => 'Failed',
            self::STOPPED   => 'Stopped',
        };
    }

    /** Bootstrap colour name. */
    public function color(): string
    {
        return match ($this) {
            self::QUEUED                 => 'secondary',
            self::RUNNING                => 'primary',
            self::COMPLETED              => 'success',
            self::PARTIAL, self::STOPPED => 'warning',
            self::FAILED                 => 'danger',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::QUEUED    => 'ti-clock',
            self::RUNNING   => 'ti-loader',
            self::COMPLETED => 'ti-circle-check',
            self::PARTIAL   => 'ti-alert-triangle',
            self::FAILED    => 'ti-circle-x',
            self::STOPPED   => 'ti-player-pause',
        };
    }

    public function explanation(): string
    {
        return match ($this) {
            self::QUEUED    => 'The import starts as soon as the background worker is free.',
            self::RUNNING   => 'The import is still working. You can leave this page.',
            self::COMPLETED => 'Everything was imported.',
            self::PARTIAL   => 'Some of the data was imported and is already saved. The rest is still missing.',
            self::FAILED    => 'Nothing was imported.',
            self::STOPPED   => 'The import was cut off, for example because the server was restarted. What was imported until then is saved.',
        };
    }
}
