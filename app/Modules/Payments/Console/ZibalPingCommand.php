<?php

declare(strict_types=1);

namespace App\Modules\Payments\Console;

use App\Modules\Payments\Exceptions\ZibalRequestFailed;
use App\Modules\Payments\Gateways\Zibal\ZibalClient;
use App\Modules\Payments\Gateways\Zibal\ZibalResult;
use Illuminate\Console\Command;

/**
 * Checks the Zibal merchant and the server's IP by asking about a trackId that does not exist: «invalid trackId» means
 * Zibal accepted the merchant. Opens no payment and takes no money.
 */
final class ZibalPingCommand extends Command
{
    protected $signature = 'zibal:ping';

    protected $description = 'Check the Zibal merchant and connection';

    public function handle(ZibalClient $client): int
    {
        $mode = $client->isTest() ? 'آزمایشی (zibal)' : 'اصلی';

        try {
            $client->inquiry('1');
        } catch (ZibalRequestFailed $failed) {
            if ($failed->zibalResult !== ZibalResult::TrackIdInvalid->value) {
                $this->components->error("زیبال ({$mode}): {$failed->getMessage()}");

                return self::FAILURE;
            }
        }

        $this->components->info("زیبال ({$mode}) پاسخ داد و کد پذیرنده را پذیرفت.");

        return self::SUCCESS;
    }
}
