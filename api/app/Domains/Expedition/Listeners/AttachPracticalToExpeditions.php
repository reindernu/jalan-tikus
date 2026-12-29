<?php

declare(strict_types=1);

namespace App\Domains\Expedition\Listeners;

use App\Domains\Expedition\Actions\AttachPracticalToAllExpeditionsAction;
use App\Domains\Info\Events\PracticalSwitchedOn;

class AttachPracticalToExpeditions
{
    public function __construct(private readonly AttachPracticalToAllExpeditionsAction $action) {}

    public function handle(PracticalSwitchedOn $event): void
    {
        $this->action->handle($event->practical);
    }
}
