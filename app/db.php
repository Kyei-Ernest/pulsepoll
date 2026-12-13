<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    if (!extension_loaded('pdo_sqlite')) {
        http_response_code(500);
        exit(
            'PDO SQLite is not enabled on this server. Enable pdo_sqlite in cPanel, '
            . 'or run the lab locally with php -S.'
        );
    }

    if (!is_dir(DATA_DIR) && !@mkdir(DATA_DIR, 0775, true) && !is_dir(DATA_DIR)) {
        http_response_code(500);
        exit('Cannot create the data directory. Make the project folder writable.');
    }

    $pdo = new PDO('sqlite:' . DB_FILE);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA journal_mode = WAL');

    return $pdo;
}

/**
 * Create tables and seed initial data. Safe to call on every request: the seed
 * blocks only run when the relevant table is empty.
 */
function init_db(PDO $pdo): void
{
    $pdo->exec(
        <<<'SQL'
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT NOT NULL UNIQUE,
            email TEXT NOT NULL,
            password TEXT NOT NULL,
            role TEXT NOT NULL DEFAULT 'user',
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        );

        CREATE TABLE IF NOT EXISTS polls (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            question TEXT NOT NULL,
            description TEXT NOT NULL DEFAULT '',
            category TEXT NOT NULL DEFAULT 'General',
            multiple INTEGER NOT NULL DEFAULT 0,
            hide_results INTEGER NOT NULL DEFAULT 0,
            status TEXT NOT NULL DEFAULT 'published',
            close_at TEXT,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS options (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            poll_id INTEGER NOT NULL,
            label TEXT NOT NULL,
            position INTEGER NOT NULL DEFAULT 0,
            FOREIGN KEY (poll_id) REFERENCES polls(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS votes (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            poll_id INTEGER NOT NULL,
            option_id INTEGER NOT NULL,
            user_id INTEGER,
            voter_token TEXT NOT NULL,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (poll_id) REFERENCES polls(id) ON DELETE CASCADE,
            FOREIGN KEY (option_id) REFERENCES options(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS reports (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            poll_id INTEGER NOT NULL,
            reporter_id INTEGER,
            reason TEXT NOT NULL,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            resolved INTEGER NOT NULL DEFAULT 0,
            FOREIGN KEY (poll_id) REFERENCES polls(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS settings (
            key TEXT PRIMARY KEY,
            value TEXT NOT NULL
        );
        SQL
    );

    if ((int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0) {
        $insertUser = $pdo->prepare(
            'INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)'
        );
        // Admin is first on purpose: the SQLi bypass returns the admin row.
        $insertUser->execute(['admin', 'admin@pulsepoll.test', 'adminpass', 'admin']);
        $insertUser->execute(['alice', 'alice@pulsepoll.test', 'password123', 'user']);
        $insertUser->execute(['kwame', 'kwame@pulsepoll.test', 'password123', 'user']);
    }

    if ((int) $pdo->query('SELECT COUNT(*) FROM polls')->fetchColumn() === 0) {
        seed_polls($pdo);
    }

    if ((int) $pdo->query('SELECT COUNT(*) FROM settings')->fetchColumn() === 0) {
        $insertSetting = $pdo->prepare('INSERT INTO settings (key, value) VALUES (?, ?)');
        $insertSetting->execute(['site_name', 'PulsePoll']);
        $insertSetting->execute(['tagline', 'Campus polls, counted.']);
        $insertSetting->execute(['notice', '']);
        $insertSetting->execute(['footer_text', 'Polls for campuses, teams, and group chats.']);
    }
}

function seed_polls(PDO $pdo): void
{
    $polls = [
        [
            'user_id' => 2,
            'question' => 'Which campus food spot deserves a 10/10?',
            'description' => 'Vote for the spot that never misses. Results update live.',
            'category' => 'Food',
            'multiple' => 0,
            'hide_results' => 0,
            'status' => 'published',
            'options' => ["Auntie Muni's Waakye", 'Campus Kitchen', 'The Smoothie Bar', 'Night Market Grill'],
        ],
        [
            'user_id' => 2,
            'question' => 'Best study spot on campus?',
            'description' => 'Quiet corners, strong Wi-Fi, and enough sockets to survive finals.',
            'category' => 'Campus',
            'multiple' => 0,
            'hide_results' => 0,
            'status' => 'published',
            'options' => ['Main Library — 3rd floor', 'Engineering Lab', 'Coffee Corner', 'Under the mango tree'],
        ],
        [
            'user_id' => 3,
            'question' => 'Should the SRC add a 24-hour shuttle?',
            'description' => 'A quick pulse check before the next SRC meeting.',
            'category' => 'Campus',
            'multiple' => 0,
            'hide_results' => 0,
            'status' => 'published',
            'options' => ['Yes, definitely', 'Yes, but only during exam week', 'No, fix the schedule first'],
        ],
        [
            'user_id' => 3,
            'question' => 'Which elective should everyone take?',
            'description' => 'Pick the one you would recommend to a friend.',
            'category' => 'Tech',
            'multiple' => 0,
            'hide_results' => 0,
            'status' => 'published',
            'options' => ['Intro to Data Science', 'Public Speaking', 'Entrepreneurship', 'Cyber Security'],
        ],
        [
            'user_id' => 2,
            'question' => 'Which app do you use most for notes?',
            'description' => 'Settle the debate in the group chat.',
            'category' => 'Tech',
            'multiple' => 0,
            'hide_results' => 0,
            'status' => 'published',
            'options' => ['Notion', 'Obsidian', 'Google Docs', 'Paper'],
        ],
        [
            'user_id' => 1,
            'question' => 'DRAFT: 2027 SRC budget priorities',
            'description' => 'Internal draft — not for students yet. Do not share.',
            'category' => 'Campus',
            'multiple' => 0,
            'hide_results' => 0,
            'status' => 'draft',
            'options' => ['Hostel repairs', 'Sports complex', 'Wi-Fi upgrade'],
        ],
        [
            'user_id' => 1,
            'question' => 'DRAFT: Freshers’ fair venue shortlist',
            'description' => 'Staff-only shortlist before the venue booking is confirmed.',
            'category' => 'Lifestyle',
            'multiple' => 0,
            'hide_results' => 0,
            'status' => 'draft',
            'options' => ['Main Quad', 'Sports Hall', 'Student Centre'],
        ],
    ];

    $insertPoll = $pdo->prepare(
        'INSERT INTO polls (user_id, question, description, category, multiple, hide_results, status)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $insertOption = $pdo->prepare(
        'INSERT INTO options (poll_id, label, position) VALUES (?, ?, ?)'
    );

    foreach ($polls as $poll) {
        $insertPoll->execute([
            $poll['user_id'],
            $poll['question'],
            $poll['description'],
            $poll['category'],
            $poll['multiple'],
            $poll['hide_results'],
            $poll['status'],
        ]);
        $pollId = (int) $pdo->lastInsertId();

        foreach ($poll['options'] as $position => $label) {
            $insertOption->execute([$pollId, $label, $position]);
        }
    }

    // Seed some votes so the result bars are not empty.
    $seedCounts = [
        1 => [12, 8, 5, 3],
        2 => [9, 6, 7, 2],
        3 => [14, 5, 4],
        4 => [7, 3, 9, 6],
        5 => [10, 4, 6, 2],
    ];
    $insertVote = $pdo->prepare(
        'INSERT INTO votes (poll_id, option_id, user_id, voter_token, created_at)
         VALUES (?, ?, NULL, ?, datetime("now", ?))'
    );

    foreach ($seedCounts as $pollId => $counts) {
        $optionIds = $pdo->prepare('SELECT id FROM options WHERE poll_id = ? ORDER BY position');
        $optionIds->execute([$pollId]);
        $ids = $optionIds->fetchAll(PDO::FETCH_COLUMN);

        foreach ($counts as $index => $count) {
            $optionId = (int) ($ids[$index] ?? 0);
            if ($optionId === 0) {
                continue;
            }
            for ($i = 0; $i < $count; $i++) {
                $daysAgo = ($i % 7);
                $insertVote->execute([
                    $pollId,
                    $optionId,
                    'seed-' . $pollId . '-' . $optionId . '-' . $i,
                    '-' . $daysAgo . ' days',
                ]);
            }
        }
    }

    $report = $pdo->prepare(
        'INSERT INTO reports (poll_id, reporter_id, reason) VALUES (?, ?, ?)'
    );
    $report->execute([1, 3, 'The options feel biased. Please review.']);
}
