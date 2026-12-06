<?php declare(strict_types=1);

namespace Danilovl\SchedulerUiBundle\Util;

final class ProcessChecker
{
    private const string PROC_DIR = '/proc';

    public static function isAlive(int $pid): ?bool
    {
        if ($pid <= 0) {
            return false;
        }

        $hasPosix = function_exists('posix_kill');
        if ($hasPosix) {
            return posix_kill($pid, 0) || posix_get_last_error() === 1;
        }

        $hasProc = is_dir(self::PROC_DIR);
        if ($hasProc) {
            $processDir = self::PROC_DIR . '/' . $pid;

            return is_dir($processDir);
        }

        return null;
    }
}
