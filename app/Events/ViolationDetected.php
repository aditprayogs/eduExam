<?php

namespace App\Events;

use App\Models\Participant;
use App\Models\ViolationLog;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ViolationDetected implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly Participant  $participant,
        public readonly ViolationLog $violationLog
    ) {}

    /**
     * Channel: admin monitoring ujian tertentu
     * Format: exam.{exam_id}.monitor
     */
    public function broadcastOn(): array
    {
        return [
            new Channel("exam.{$this->participant->exam_id}.monitor"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'violation.detected';
    }

    public function broadcastWith(): array
    {
        return [
            'participant_id'   => $this->participant->id,
            'participant_name' => $this->participant->name,
            'violation_type'   => $this->violationLog->violation_type,
            'violation_label'  => $this->violationLog->label,
            'score_added'      => $this->violationLog->score_added,
            'total_score'      => $this->participant->violation_score,
            'is_blocked'       => $this->participant->is_blocked,
            'occurred_at'      => $this->violationLog->occurred_at->format('H:i:s'),
        ];
    }
}