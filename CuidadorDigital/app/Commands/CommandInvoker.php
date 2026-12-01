<?php

namespace App\Commands;

use App\Commands\Contracts\Command;
use App\Commands\Contracts\DescribesAdminAction;
use App\Models\Admin;
use App\Services\AdminActionLogger;
use Illuminate\Support\Facades\DB;

class CommandInvoker
{
    public function __construct(
        private AdminActionLogger $logger,
    ) {}

    public function run(Command $command, ?Admin $actor = null): mixed
    {
        return DB::transaction(function () use ($command, $actor) {
            $result = $command->execute();

            if ($actor !== null && $command instanceof DescribesAdminAction) {
                $this->logger->log($actor, $command->adminDescription());
            }

            return $result;
        });
    }
}
