<?php

namespace App\Console\Commands;

use App\Support\Readiness\CmsReadinessReport;
use Illuminate\Console\Command;

class CheckCmsReadiness extends Command
{
    protected $signature = 'cms:system:check';

    protected $description = 'Check production CMS configuration without exposing credentials';

    public function handle(CmsReadinessReport $report): int
    {
        $failed = false;

        foreach ($report->checks() as $check) {
            $ready = $check['ready'];
            $failed = $failed || ! $ready;
            $this->line(sprintf(
                '%s %s: %s',
                $ready ? '<info>READY</info>' : '<error>SETUP REQUIRED</error>',
                $check['label'],
                $check['detail'],
            ));
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
