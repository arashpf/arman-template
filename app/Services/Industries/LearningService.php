<?php
namespace App\Services\Industries;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\User;
use App\Support\Modules;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Assignments (v7): one submission per student, graded rows are locked. */
class LearningService
{
    public static function submit(Assignment $assignment, User $user, ?string $body, ?string $filePath = null): AssignmentSubmission
    {
        if (!$assignment->isOpen()) throw new RuntimeException('این تکلیف بسته شده است.');
        if (($body === null || trim($body) === '') && !$filePath) {
            throw new RuntimeException('متن پاسخ یا فایل لازم است.');
        }
        return DB::transaction(function () use ($assignment, $user, $body, $filePath): AssignmentSubmission {
            $existing = AssignmentSubmission::withoutGlobalScopes()
                ->where('assignment_id', $assignment->id)->where('user_id', $user->id)
                ->lockForUpdate()->first();
            if ($existing && $existing->status === 'graded') {
                throw new RuntimeException('پاسخ نمره‌خورده قابل ویرایش نیست.');
            }
            $values = [
                'site_id' => $assignment->site_id,
                'body' => $body ? mb_substr($body, 0, 20000) : null,
                'file_path' => $filePath,
                'status' => 'submitted',
                'submitted_at' => now(),
            ];
            $submission = $existing
                ? tap($existing)->update($values)
                : AssignmentSubmission::create($values + [
                    'assignment_id' => $assignment->id, 'user_id' => $user->id,
                ]);
            Modules::hook('learning.submission_received', $submission);
            return $submission->refresh();
        });
    }

    public static function grade(AssignmentSubmission $submission, float $score, ?string $feedback, User $grader): AssignmentSubmission
    {
        $max = (int) ($submission->assignment?->max_score ?? 20);
        if ($score < 0 || $score > $max) {
            throw new RuntimeException("نمره باید بین ۰ و {$max} باشد.");
        }
        $submission->update([
            'score' => $score, 'feedback' => $feedback, 'status' => 'graded',
            'graded_at' => now(), 'graded_by' => $grader->id,
        ]);
        Modules::hook('learning.submission_graded', $submission);
        return $submission->refresh();
    }
}
