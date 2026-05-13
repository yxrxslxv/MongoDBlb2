<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/vendor/autoload.php';

try {
    $client = new MongoDB\Client("mongodb://127.0.0.1:27017");
    $collection = $client->dbforlab->tasks;
} catch (Exception $e) {
    die("Помилка підключення: " . $e->getMessage());
}

$result_data = [];
$query_type = "";
$display_mode = "table";

if (isset($_GET['action'])) {
    $action = $_GET['action'];

    if ($action === 'tasks_by_date') {
        $project = $_GET['project'];
        $date = $_GET['date'];
        $query_type = "Проект: " . htmlspecialchars($project) . " (Дата: " . htmlspecialchars($date) . ")";
        
        $start_ts = strtotime($date);
        $end_ts = $start_ts + 86400;

        $result_data = $collection->find([
            'project' => $project,
            'start_time' => ['$lt' => $end_ts],
            'end_time' => ['$gte' => $start_ts]
        ])->toArray();
    } 
    elseif ($action === 'projects_count') {
        $chief = $_GET['chief'];
        $query_type = "Кількість проектів керівника: " . htmlspecialchars($chief);
        $projects = $collection->distinct('project', ['chief' => $chief]);
        $result_data = count($projects);
        $display_mode = "count";
    }
    elseif ($action === 'chief_employees') {
        $chief = $_GET['chief'];
        $query_type = "Список підлеглих: " . htmlspecialchars($chief);
        $employees = $collection->distinct('workers', ['chief' => $chief]);
        $result_data = $employees;
        $display_mode = "list";
    }
}
?>

<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Система управління проектами</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #fcfcfc;
            color: #222;
            margin: 0;
            padding: 20px;
            line-height: 1.5;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        h1 {
            font-size: 24px;
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
            margin-bottom: 30px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 40px;
        }

        .form-section {
            background: #fff;
            padding: 20px;
            border: 1px solid #ddd;
        }

        .form-section h2 {
            font-size: 16px;
            margin-top: 0;
            margin-bottom: 15px;
            text-transform: uppercase;
        }

        input[type="text"], 
        input[type="date"], 
        button {
            width: 100%;
            padding: 10px;
            margin-bottom: 10px;
            border: 1px solid #ccc;
            box-sizing: border-box;
            font-size: 14px;
        }

        button {
            background-color: #333;
            color: #fff;
            border: none;
            cursor: pointer;
            font-weight: bold;
        }

        button:hover {
            background-color: #555;
        }

        .history {
            background: #f0f0f0;
            padding: 10px;
            margin-bottom: 20px;
            font-size: 13px;
            border: 1px solid #ddd;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th, td {
            text-align: left;
            padding: 12px;
            border: 1px solid #ddd;
        }

        th {
            background-color: #f5f5f5;
        }

        .result-simple {
            background: #fff;
            padding: 20px;
            border: 1px solid #ddd;
            font-size: 18px;
        }

        .msg-empty {
            color: #666;
            padding: 20px;
            border: 1px dashed #ccc;
            text-align: center;
        }
    </style>
</head>
<body>

<div class="container">
    <h1>Облік проектів</h1>

    <div class="form-grid">
        <div class="form-section">
            <h2>Пошук завдань</h2>
            <form method="GET">
                <input type="hidden" name="action" value="tasks_by_date">
                <input type="text" name="project" placeholder="Назва проекту" required>
                <input type="date" name="date" required>
                <button type="submit">Знайти</button>
            </form>
        </div>

        <div class="form-section">
            <h2>Проекти керівника</h2>
            <form method="GET">
                <input type="hidden" name="action" value="projects_count">
                <input type="text" name="chief" placeholder="Прізвище керівника" required>
                <button type="submit">Порахувати</button>
            </form>
        </div>

        <div class="form-section">
            <h2>Команда</h2>
            <form method="GET">
                <input type="hidden" name="action" value="chief_employees">
                <input type="text" name="chief" placeholder="Прізвище керівника" required>
                <button type="submit">Показати список</button>
            </form>
        </div>
    </div>

    <div class="history">
        Останній запит: <span id="hist_val">відсутній</span>
    </div>

    <?php if (isset($_GET['action'])): ?>
        <h3>Результати: <?= $query_type ?></h3>
        
        <?php if (empty($result_data) && $result_data !== 0): ?>
            <div class="msg-empty">Записи не знайдено</div>
        <?php else: ?>
            
            <?php if ($display_mode === 'table'): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Назва завдання</th>
                            <th>Опис</th>
                            <th>Співробітники</th>
                            <th>Початок</th>
                            <th>Кінець</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($result_data as $row): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($row['task_name']) ?></strong></td>
                            <td><?= htmlspecialchars($row['description']) ?></td>
                            <td>
                                <?php 
                                    $w = $row['workers'];
                                    echo ($w instanceof MongoDB\Model\BSONArray || is_array($w)) 
                                        ? implode(", ", (array)$w) 
                                        : htmlspecialchars((string)$w);
                                ?>
                            </td>
                            <td><?= date("d.m.Y H:i", $row['start_time']) ?></td>
                            <td><?= date("d.m.Y H:i", $row['end_time']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

            <?php elseif ($display_mode === 'count'): ?>
                <div class="result-simple">Кількість унікальних проектів: <strong><?= $result_data ?></strong></div>

            <?php elseif ($display_mode === 'list'): ?>
                <div class="result-simple">
                    <ul style="list-style-type: none; padding: 0;">
                        <?php foreach ($result_data as $emp): ?>
                            <li>- <?= htmlspecialchars($emp) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <script>
                localStorage.setItem('mongo_app_history_ukr', '<?= addslashes($query_type) ?>');
            </script>
        <?php endif; ?>
    <?php endif; ?>
</div>

<script>
    window.onload = function() {
        const last = localStorage.getItem('mongo_app_history_ukr');
        if (last) document.getElementById('hist_val').innerText = last;
    }
</script>

</body>
</html>