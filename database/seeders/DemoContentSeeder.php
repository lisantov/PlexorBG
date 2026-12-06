<?php

namespace Database\Seeders;

use App\Enums\NewsStatus;
use App\Enums\SolutionSessionStatus;
use App\Enums\TaskStatus;
use App\Models\News;
use App\Models\Role;
use App\Models\Solution;
use App\Models\SolutionSession;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoContentSeeder extends Seeder
{
    /**
     * Наполняет базу демонстрационными новостями, тренажёрами и социальной активностью.
     */
    public function run(): void
    {
        if (News::query()->exists()) {
            $this->command?->info('Демо-данные уже есть — пропуск.');

            return;
        }

        $userRole = Role::query()->where('name', 'User')->firstOrFail();
        $adminRole = Role::query()->where('name', 'Admin')->firstOrFail();

        $admin = User::query()->where('login', 'admin')->firstOrFail();
        $demoUser = User::query()->where('login', 'user')->firstOrFail();

        $maria = User::query()->firstOrCreate(
            ['login' => 'maria'],
            [
                'role_id' => $userRole->id,
                'email' => 'maria@example.com',
                'password_hash' => 'password',
            ],
        );

        $ivan = User::query()->firstOrCreate(
            ['login' => 'ivan'],
            [
                'role_id' => $userRole->id,
                'email' => 'ivan@example.com',
                'password_hash' => 'password',
            ],
        );

        $this->seedNews($admin, $demoUser, $maria, $ivan);
        $this->seedApprovedTrainers($admin, $demoUser, $maria, $ivan);
        $this->seedUserApplicationHistory($demoUser);
        $this->seedPendingApplicationsForAdmin($maria, $ivan);
    }

    /**
     * Создаёт новости с лайками и ветками комментариев.
     */
    private function seedNews(User $admin, User $demoUser, User $maria, User $ivan): void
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
            $author = $index === 0 ? $admin : $maria;

            $news = News::query()->create([
                'author_id' => $author->id,
                'title' => $data['title'],
                'content' => $data['content'],
                'image_path' => null,
                'status' => NewsStatus::PUBLISHED,
            ]);

            foreach ([$demoUser, $ivan, $maria] as $liker) {
                if ($liker->id !== $author->id) {
                    $news->likes()->create(['user_id' => $liker->id]);
                }
            }

            $root = $news->comments()->create([
                'user_id' => $demoUser->id,
                'content' => 'Полезная новость, спасибо!',
                'parent_id' => null,
            ]);

            $news->comments()->create([
                'user_id' => $ivan->id,
                'content' => 'Согласен, жду новых тренажёров.',
                'parent_id' => $root->id,
            ]);

            if ($index === 1) {
                $news->comments()->create([
                    'user_id' => $maria->id,
                    'content' => 'Уже прошла первую задачу — всё понятно объяснено.',
                    'parent_id' => null,
                ]);
            }
        }
    }

    /**
     * Публикует тренажёры с лайками, комментариями и решениями.
     */
    private function seedApprovedTrainers(User $admin, User $demoUser, User $maria, User $ivan): void
    {
        $trainers = [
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

        foreach ($trainers as $index => $data) {
            $task = Task::query()->create([
                'user_id' => $admin->id,
                'title' => $data['title'],
                'description' => $data['description'],
                'content' => $data['content'],
                'reference_code' => $data['reference_code'],
                'answer' => $data['answer'],
                'status' => TaskStatus::APPROVED,
            ]);

            foreach ([$demoUser, $maria, $ivan] as $liker) {
                $task->likes()->create(['user_id' => $liker->id]);
            }

            $task->comments()->create([
                'user_id' => $maria->id,
                'content' => 'Отличная разминка перед сложными задачами.',
                'parent_id' => null,
            ]);

            $solutions = [
                [$demoUser, "a=int(input())\nb=int(input())\nprint(a+b)"],
                [$ivan, $data['reference_code']],
            ];

            if ($index === 0) {
                $solutions[] = [$maria, "print(sum(map(int, open(0))))"];
            }

            foreach ($solutions as [$author, $code]) {
                $this->seedSolution($author, $task, $code, $demoUser, $ivan);
            }
        }
    }

    /**
     * Создаёт решение с завершённой сессией, лайками и комментарием.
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
     * История заявок основного демо-пользователя user.
     */
    private function seedUserApplicationHistory(User $demoUser): void
    {
        Task::query()->create([
            'user_id' => $demoUser->id,
            'title' => 'Факториал числа',
            'description' => 'Циклы и рекурсия',
            'content' => 'Считайте n и выведите n!.',
            'reference_code' => "import math\nprint(math.factorial(int(input())))",
            'answer' => '120',
            'status' => TaskStatus::CREATED,
        ]);

        Task::query()->create([
            'user_id' => $demoUser->id,
            'title' => 'Подсчёт гласных',
            'description' => 'Строки',
            'content' => 'Посчитайте количество гласных в строке.',
            'reference_code' => '',
            'answer' => '5',
            'status' => TaskStatus::APPROVED,
        ]);

        Task::query()->create([
            'user_id' => $demoUser->id,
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
    private function seedPendingApplicationsForAdmin(User $maria, User $ivan): void
    {
        Task::query()->create([
            'user_id' => $maria->id,
            'title' => 'Бинарный поиск',
            'description' => 'Поиск в отсортированном массиве',
            'content' => 'Реализуйте бинарный поиск индекса элемента x.',
            'reference_code' => "def bisect(a, x):\n    lo, hi = 0, len(a)\n    ...",
            'answer' => '3',
            'status' => TaskStatus::CREATED,
        ]);

        Task::query()->create([
            'user_id' => $ivan->id,
            'title' => 'Обход графа в ширину',
            'description' => 'Графы',
            'content' => 'По списку смежности выведите порядок обхода BFS.',
            'reference_code' => '',
            'answer' => '0 1 2',
            'status' => TaskStatus::CREATED,
        ]);
    }
}