<?php

namespace Database\Seeders;

use App\Enums\NewsStatus;
use App\Enums\SolutionSessionStatus;
use App\Enums\TaskStatus;
use App\Enums\TaskTestGenerationStatus;
use App\Models\News;
use App\Models\Role;
use App\Models\Solution;
use App\Models\SolutionSession;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Создаёт роли, учётные записи и демонстрационное наполнение.
     */
    public function run(): void
    {
        $userRole = Role::query()->firstOrCreate(['name' => 'User']);
        $adminRole = Role::query()->firstOrCreate(['name' => 'Admin']);
        $moderatorRole = Role::query()->firstOrCreate(['name' => 'Moderator']);

        $user = User::query()->updateOrCreate(
            ['login' => 'user'],
            [
                'role_id' => $userRole->id,
                'email' => 'user@example.com',
                'password_hash' => 'user',
            ],
        );

        $admin = User::query()->updateOrCreate(
            ['login' => 'admin'],
            [
                'role_id' => $adminRole->id,
                'email' => 'admin@example.com',
                'password_hash' => 'admin',
            ],
        );

        $moderator = User::query()->firstOrCreate(
            ['login' => 'maria'],
            [
                'role_id' => $moderatorRole->id,
                'email' => 'moderator@example.com',
                'password_hash' => 'moderator',
            ],
        );

        if (News::query()->exists()) {
            $this->command?->info('Новости уже есть — пропуск демо-новостей.');
        } else {
            $this->seedNews($admin, $user, $moderator);
        }

        if (Task::query()->exists()) {
            $this->command?->info('Тренажёры уже есть — пропуск демо-тренажёров.');
        } else {
            $this->seedApprovedTasks($admin, $user, $moderator);
            $this->seedUserApplicationHistory($user);
            $this->seedPendingApplicationsForAdmin($moderator, $user);
        }
    }

    /**
     * Создаёт новости с лайками и комментариями.
     */
    private function seedNews(User $admin, User $user, User $moderator): void
    {
        $items = [
            [
                'title' => 'Запуск платформы PlexorBG',
                'content' => 'Мы открыли бета-версию: новости, тренажёры по программированию и обсуждения решений в одном месте.',
            ],
            [
                'title' => 'Новые задачи по Python',
                'content' => 'Добавлены тренажёры на строки, списки и работу с файлами. Заходите в раздел «Тренажёры» и пробуйте решения.',
            ],
            [
                'title' => 'Как проходят заявки на тренажёры',
                'content' => 'Любой пользователь может предложить задачу. Администратор проверяет формулировку и публикует тренажёр после одобрения.',
            ],
        ];

        foreach ($items as $index => $data) {
            $author = $index === 0 ? $admin : $moderator;

            $news = News::query()->create([
                'author_id' => $author->id,
                'title' => $data['title'],
                'content' => $data['content'],
                'image_path' => null,
                'status' => NewsStatus::PUBLISHED,
            ]);

            foreach ([$user, $moderator] as $liker) {
                if ($liker->id !== $author->id) {
                    $news->likes()->create(['user_id' => $liker->id]);
                }
            }

            $root = $news->comments()->create([
                'user_id' => $user->id,
                'content' => 'Полезная новость, спасибо!',
                'parent_id' => null,
            ]);

            $news->comments()->create([
                'user_id' => $moderator->id,
                'content' => 'Согласен, жду новых тренажёров.',
                'parent_id' => $root->id,
            ]);

            if ($index === 1) {
                $news->comments()->create([
                    'user_id' => $moderator->id,
                    'content' => 'Уже прошла первую задачу — всё понятно объяснено.',
                    'parent_id' => null,
                ]);
            }
        }
    }

    /**
     * Создаёт тренажёры с лайками, комментариями и решениями.
     */
    private function seedApprovedTasks(User $admin, User $user, User $moderator): void
    {
        $tasks = [
            [
                'title' => 'Сумма двух чисел',
                'description' => 'Базовый ввод и вывод',
                'content' => "Считайте два целых числа a и b.\nВыведите их сумму.",
                'reference_code' => "a = int(input())\nb = int(input())\nprint(a + b)",
                'answer' => '42',
            ],
            [
                'title' => 'Палиндром в строке',
                'description' => 'Строки и циклы',
                'content' => "Дана строка s.\nОпределите, является ли она палиндромом (игнорируя регистр).",
                'reference_code' => "s = input().lower()\nprint(s == s[::-1])",
                'answer' => 'True',
            ],
            [
                'title' => 'Максимум в списке',
                'description' => 'Списки',
                'content' => "Считайте n и n целых чисел.\nНайдите максимальный элемент.",
                'reference_code' => "n = int(input())\nnums = [int(input()) for _ in range(n)]\nprint(max(nums))",
                'answer' => '100',
            ],
        ];

        foreach ($tasks as $index => $data) {
            $task = Task::query()->create([
                'user_id' => $admin->id,
                'title' => $data['title'],
                'description' => $data['description'],
                'content' => $data['content'],
                'reference_code' => $data['reference_code'],
                'answer' => $data['answer'],
                'status' => TaskStatus::APPROVED,
                'automated_test_code' => null,
                'test_generation_status' => TaskTestGenerationStatus::Succeeded,
                'tests_generated_at' => now(),
            ]);

            foreach ([$user, $moderator] as $liker) {
                $task->likes()->create(['user_id' => $liker->id]);
            }

            $task->comments()->create([
                'user_id' => $moderator->id,
                'content' => 'Отличная разминка перед сложными задачами.',
                'parent_id' => null,
            ]);

            $solutions = [
                [$user, "a=int(input())\nb=int(input())\nprint(a+b)"],
                [$admin, $data['reference_code']],
            ];

            if ($index === 0) {
                $solutions[] = [$moderator, "print(sum(map(int, open(0))))"];
            }

            foreach ($solutions as [$author, $code]) {
                $this->seedSolution($author, $task, $code, $user, $moderator);
            }
        }
    }

    /**
     * Создаёт решения к тренажёрам с лайками и комментарием.
     */
    private function seedSolution(User $author, Task $task, string $code, User $liker, User $commenter): void
    {
        $session = SolutionSession::query()->create([
            'user_id' => $author->id,
            'task_id' => $task->id,
            'status' => SolutionSessionStatus::FINISHED,
            'payload' => $code,
        ]);

        $solution = Solution::query()->create([
            'user_id' => $author->id,
            'task_id' => $task->id,
            'session_id' => $session->id,
            'code' => $code,
        ]);

        if ($liker->id !== $author->id) {
            $solution->likes()->create(['user_id' => $liker->id]);
        }

        if ($commenter->id !== $author->id) {
            $solution->comments()->create([
                'user_id' => $commenter->id,
                'content' => 'Чистое решение, молодец!',
                'parent_id' => null,
            ]);
        }
    }

    /**
     * История заявок пользователя user.
     */
    private function seedUserApplicationHistory(User $user): void
    {
        Task::query()->create([
            'user_id' => $user->id,
            'title' => 'Подсчёт гласных',
            'description' => 'Строки',
            'content' => 'Посчитайте количество гласных в строке.',
            'reference_code' => '',
            'answer' => '5',
            'status' => TaskStatus::APPROVED,
        ]);

        Task::query()->create([
            'user_id' => $user->id,
            'title' => 'Сортировка пузырьком',
            'description' => 'Алгоритмы',
            'content' => 'Реализуйте сортировку массива методом пузырька.',
            'reference_code' => '',
            'answer' => 'sorted',
            'status' => TaskStatus::REJECTED,
        ]);
    }

    /**
     * Ожидающие заявки от других пользователей для вкладки админки.
     */
    private function seedPendingApplicationsForAdmin(User $moderator, User $user): void
    {
        Task::query()->create([
            'user_id' => $moderator->id,
            'title' => 'Бинарный поиск',
            'description' => 'Поиск в отсортированном массиве',
            'content' => 'Реализуйте бинарный поиск индекса элемента x.',
            'reference_code' => "def bisect(a, x):\n    lo, hi = 0, len(a)\n    ...",
            'answer' => '3',
            'status' => TaskStatus::CREATED,
        ]);

        Task::query()->create([
            'user_id' => $user->id,
            'title' => 'Обход графа в ширину',
            'description' => 'Графы',
            'content' => 'По списку смежности выведите порядок обхода BFS.',
            'reference_code' => '',
            'answer' => '0 1 2',
            'status' => TaskStatus::CREATED,
        ]);
    }
}
