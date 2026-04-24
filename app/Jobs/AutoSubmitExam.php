<?php

namespace App\Jobs;

use App\Events\ParticipantStatusUpdated;
use App\Http\Controllers\Exam\SubmitController;
use App\Models\Participant;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class AutoSubmitExam implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries   = 3;
    public int $timeout = 30;

    public function __construct(public readonly int $participantId) {}

    public function handle(): void
    {
        $participant = Participant::with('exam')->find($this->participantId);

        if (!$participant) return;
        if ($participant->status !== 'ongoing') return;

        // Proses submit
        app(SubmitController::class)->autoSubmit($participant, 'time_up');

        $participant->refresh();

        // Broadcast status ke admin monitor
        event(new ParticipantStatusUpdated($participant));
    }

    public function failed(\Throwable $exception): void
    {
        \Illuminate\Support\Facades\Log::error('AutoSubmitExam failed', [
            'participant_id' => $this->participantId,
            'error'          => $exception->getMessage(),
        ]);
    }
}