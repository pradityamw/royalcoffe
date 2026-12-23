<?php

namespace App\Events;

use App\Models\CafeTable;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TableUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public array $table;
    public string $action;

    public function __construct(CafeTable $table, string $action = 'updated')
    {
        $this->table = $table->toArray();
        $this->action = $action;
    }

    public function broadcastOn(): array
    {
        return [
            new Channel('tables'),
            new Channel('table.' . $this->table['id']),
        ];
    }

    public function broadcastAs(): string
    {
        return 'TableUpdated';
    }
}
