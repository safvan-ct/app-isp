<?php
namespace App\Enums;

enum HadithImportStatus: string {
    case RUNNING   = 'running';
    case COMPLETED = 'completed';
    case PARTIAL   = 'partial';
    case FAILED    = 'failed';

    /** Never stored: a running import without any progress for a while (see HadithImportLog::displayStatus). */
    case STOPPED = 'stopped';

    public function label(): string
    {
        return match ($this) {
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
            self::RUNNING                => 'primary',
            self::COMPLETED              => 'success',
            self::PARTIAL, self::STOPPED => 'warning',
            self::FAILED                 => 'danger',
        };
    }

    public function icon(): string
    {
        return match ($this) {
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
            self::RUNNING   => 'The import is still working. Refresh this page to see its progress.',
            self::COMPLETED => 'Everything was imported.',
            self::PARTIAL   => 'Some of the data was imported and is already saved. The rest is still missing.',
            self::FAILED    => 'Nothing was imported.',
            self::STOPPED   => 'The import was cut off, for example because the server was restarted. What was imported until then is saved.',
        };
    }
}
