<?php

namespace App\Events;

use App\Models\Participant;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ParticipantStatusUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public readonly Participant $participant) {}

    public function broadcastOn(): array
    {
        return [
            new Channel("exam.{$this->participant->exam_id}.monitor"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'participant.status';
    }

    public function broadcastWith(): array
    {
        return [
            'participant_id' => $this->participant->id,
            'name'           => $this->participant->name,
            'status'         => $this->participant->status,
            'score'          => $this->participant->score,
            'is_blocked'     => $this->participant->is_blocked,
            'submitted_at'   => $this->participant->submitted_at?->format('H:i:s'),
        ];
    }
}