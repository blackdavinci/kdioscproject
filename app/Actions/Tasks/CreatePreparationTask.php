<?php

declare(strict_types=1);

namespace App\Actions\Tasks;

use App\Enums\TaskPriority;
use App\Models\CalendarEvent;
use App\Models\Task;
use Illuminate\Support\Facades\Auth;

/**
 * Tâche de préparation d'un événement du calendrier institutionnel (CDC v2.5 §6.1).
 * Rattachée à l'organisation (RM-04 : ni projet ni activité), liée à son événement,
 * avec une échéance placée N jours avant la date de l'événement.
 */
class CreatePreparationTask
{
    public function handle(CalendarEvent $event, string $title, int $daysBefore, ?string $assigneeUserId = null): Task
    {
        $due = $event->starts_on->copy()->subDays(max(0, $daysBefore));
        if ($due->lt(now()->startOfDay())) {
            $due = now()->startOfDay();
        }

        $task = Task::create([
            'calendar_event_id' => $event->id,
            'title' => $title,
            'due_date' => $due,
            'priority' => TaskPriority::Haute,
            'assignee_user_id' => $assigneeUserId,
            'created_by' => Auth::id(),
        ]);

        NotifyTaskAssignment::notify($task);

        return $task;
    }
}
