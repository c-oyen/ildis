<?php

namespace common\components;

/**
 * Runs a program from the console only (php-fpm has proc_open disabled on the servers). No shell: the arguments go
 * to the program as they are, so nothing in a file name is ever interpreted.
 */
class Proses
{
    /**
     * @param string[] $command program and arguments
     * @return array{0: int, 1: string, 2: string} exit code, stdout, stderr
     * @throws \RuntimeException when the program cannot start or runs longer than $detik
     */
    public static function jalankan(array $command, int $detik, int $maksKeluaran = 20 * 1024 * 1024): array
    {
        if (!function_exists('proc_open')) {
            throw new \RuntimeException('Program pendukung hanya dapat dijalankan dari konsol server.');
        }
        $process = proc_open($command, [0 => ['file', '/dev/null', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (!is_resource($process)) {
            throw new \RuntimeException(basename($command[0]) . ' tidak dapat dijalankan.');
        }
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);
        $out = $err = '';
        $started = time();
        do {
            $out .= (string) stream_get_contents($pipes[1]);
            $err .= (string) stream_get_contents($pipes[2]);
            $status = proc_get_status($process);
            if ($status['running'] && (time() - $started > $detik || strlen($out) > $maksKeluaran)) {
                proc_terminate($process, 9);
                fclose($pipes[1]);
                fclose($pipes[2]);
                proc_close($process);
                throw new \RuntimeException(basename($command[0]) . ' melebihi batas waktu atau ukuran keluaran.');
            }
            if ($status['running']) {
                usleep(50000);
            }
        } while ($status['running']);
        $out .= (string) stream_get_contents($pipes[1]);
        $err .= (string) stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        proc_close($process);

        return [(int) $status['exitcode'], $out, $err];
    }
}
