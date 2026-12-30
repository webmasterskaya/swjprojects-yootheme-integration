<?php

declare(strict_types=1);

namespace Tests\Support;

use PHPUnit\Framework\Assert;

/** Keep Joomla and YOOtheme test doubles out of Codeception's process. */
final class ScenarioRunner
{
    public static function run(string $name): void
    {
        $file = __DIR__.'/Scenarios/'.$name.'.php';
        Assert::assertFileExists($file);
        $process = proc_open(
            [PHP_BINARY, $file],
            [1 => ['pipe', 'w'], 2 => ['redirect', 1]],
            $pipes,
            dirname(__DIR__, 2),
        );
        Assert::assertIsResource($process);
        $output = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        Assert::assertSame(0, proc_close($process), $output);
        Assert::assertStringEndsWith('OK', trim($output), $output);
    }
}
