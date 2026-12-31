<?php

namespace App\Services\Pdf;

use Symfony\Component\Process\Process;

class Ghostscript
{
    public function __construct(private string $binary, private int $timeout) {}

    /**
     * @param  list<string>  $arguments
     */
    public function run(array $arguments): void
    {
        $process = new Process([$this->binary, ...$arguments]);
        $process->setTimeout($this->timeout);
        $process->mustRun();
    }
}
