<?php

namespace Tests\Unit;

use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

class DeploymentWebhookTest extends TestCase
{
    public function test_only_fresh_valid_requests_run_and_report_the_deploy_result(): void
    {
        $dir = sys_get_temp_dir().'/ledger-hook-'.bin2hex(random_bytes(8));
        mkdir("$dir/scripts", 0700, true);
        file_put_contents("$dir/scripts/deploy.sh", <<<'SH'
            #!/bin/sh
            echo "$1" >> calls
            echo "private log"
            test "$1" = v1.2.3
            SH);
        chmod("$dir/scripts/deploy.sh", 0700);

        $deploy = static function (string $tag, int $timestamp) use ($dir): Process {
            $process = new Process(
                [PHP_BINARY, __DIR__.'/../../scripts/webhook/deploy.php', $tag, (string) $timestamp],
                $dir, ['STATE_DIRECTORY' => $dir]
            );
            $process->run();

            return $process;
        };

        try {
            $now = time();
            $this->assertFalse($deploy('v1.2.3;id', $now)->isSuccessful());
            $this->assertFalse($deploy('v1.2.3', $now - 600)->isSuccessful());
            $this->assertFalse($deploy('v1.2.3', $now + 600)->isSuccessful());
            $this->assertSame("Deployed v1.2.3\n", $deploy('v1.2.3', $now)->getOutput());
            $this->assertFalse($deploy('v1.2.3', $now)->isSuccessful());
            $this->assertFalse($deploy('v1.2.4', $now + 1)->isSuccessful());
            $this->assertSame("v1.2.3\nv1.2.4\n", file_get_contents("$dir/calls"));
        } finally {
            (new Filesystem)->deleteDirectory($dir);
        }
    }
}
