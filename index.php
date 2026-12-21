<?php
$database = 'railway';
$username = 'root';
$password = 'gfZTZkGMdfnIrVmLFaOIADfwJzaxamAy';

$problem = filter_input(INPUT_GET, 'problem', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 105]
]);

$columns = [];
$rows = [];
$message = '';

try {
    $connection = new PDO(
        "mysql:host=switchyard.proxy.rlwy.net;port=35674;dbname=$database;charset=utf8mb4",
        $username,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    if (is_int($problem)) {
        $viewName = sprintf('answer_%03d', $problem);
        $views = $connection->query("SHOW FULL TABLES WHERE Table_type = 'VIEW'");
        $viewNames = $views->fetchAll(PDO::FETCH_COLUMN);

        if (in_array($viewName, $viewNames, true)) {
            $result = $connection->query("SELECT * FROM $viewName");
            $rows = $result->fetchAll(PDO::FETCH_ASSOC);

            if ($rows) {
                $columns = array_keys($rows[0]);
            } else {
                $message = "no rows returned $viewName.";
            }
        } else {
            $message = "no views that are named $viewName in pos_db.";
        }
    }
} catch (PDOException $error) {
    error_log($error->getMessage());
    $message = 'there is an error loading the report. look for PHP error log.';
}

function escapeHtml($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>POS Reports</title>
</head>
<body>
    <h1>POS Reports</h1>

    <form method="get">
        <label for="problem">select problem</label>
        <select id="problem" name="problem" onchange="this.form.submit()">
            <option value="" disabled <?= !is_int($problem) ? 'selected' : '' ?>>
                Select a problem
            </option>
            <?php for ($number = 1; $number <= 105; $number++): ?>
                <option value="<?= $number ?>" <?= $problem === $number ? 'selected' : '' ?>>
                    Problem <?= $number ?>
                </option>
            <?php endfor; ?>
        </select>
    </form>

    <?php if ($message !== ''): ?>
        <p><?= escapeHtml($message) ?></p>
    <?php endif; ?>

    <?php if ($columns): ?>
        <h2>Problem <?= $problem ?> Result</h2>
        <table border="1" cellpadding="8">
            <thead>
                <tr>
                    <?php foreach ($columns as $column): ?>
                        <th><?= escapeHtml($column) ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <?php foreach ($row as $value): ?>
                            <td><?= escapeHtml($value ?? 'NULL') ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</body>
</html>
