<?php

namespace App\Console\Commands;

use App\Models\Task;
use Illuminate\Console\Command;

class RemindUpcomingTasks extends Command
{
    protected $signature = 'tasks:remind {--hours=24 : Cik stundas uz priekšu pārbaudīt}';

    protected $description = 'Parāda uzdevumus, kuru termiņš tuvojas';

    public function handle(): int
    {
        $hours = max(1, (int) $this->option('hours'));
        $from = now();
        $until = now()->addHours($hours);

        $tasks = Task::query()
            ->with('user:id,name,email')
            ->whereIn('status', ['not_started', 'in_progress'])
            ->whereBetween('deadline', [$from, $until])
            ->orderBy('deadline')
            ->get();

        if ($tasks->isEmpty()) {
            $this->info("Tuvāko {$hours} stundu laikā nav neatrisinātu termiņu.");
            return self::SUCCESS;
        }

        $this->warn("Atrasti {$tasks->count()} uzdevumi ar tuvojošos termiņu:");
        $this->table(
            ['Uzdevums', 'Lietotājs', 'Termiņš', 'Statuss'],
            $tasks->map(fn (Task $task) => [
                $task->title,
                $task->user?->email ?? '—',
                $task->deadline->format('d.m.Y H:i'),
                $task->status,
            ])->all()
        );

        return self::SUCCESS;
    }
}
