<?php

namespace App\Events;

use App\Models\ClinicalAlert;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ClinicalAlertTriggered implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $alert;

    /**
     * Create a new event instance.
     */
    public function __construct(ClinicalAlert $alert)
    {
        $this->alert = $alert->load('patient', 'rule', 'decisionRule');
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('clinical-alerts'),
            new PrivateChannel('App.User.' . $this->alert->patient_id),
        ];
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'clinical.alert.triggered';
    }

    /**
     * Minimal, PHI-safe broadcast payload (never serialize full Patient model).
     */
    public function broadcastWith(): array
    {
        return [
            'id' => $this->alert->id,
            'patient_id' => $this->alert->patient_id,
            'severity' => $this->alert->severity ?? null,
            'status' => $this->alert->status ?? null,
            'rule_id' => $this->alert->rule_id ?? null,
            'decision_rule_id' => $this->alert->decision_rule_id ?? null,
            'title' => $this->alert->title ?? ($this->alert->rule?->name ?? 'Clinical Alert'),
            'message' => $this->alert->message ?? null,
            'triggered_at' => $this->alert->triggered_at?->toISOString() ?? $this->alert->created_at?->toISOString() ?? now()->toISOString(),
        ];
    }
}
