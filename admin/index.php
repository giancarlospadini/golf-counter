<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/GolfCourse.php';

$database = new Database();
$conn = $database->getConnection();
$course_model = new GolfCourse();

// Gestisci azioni
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'delete':
                $id = $_POST['id'];
                try {
                    // Elimina buche
                    $stmt = $conn->prepare("DELETE FROM course_holes WHERE course_id = ?");
                    $stmt->execute([$id]);

                    // Elimina campo
                    $stmt = $conn->prepare("DELETE FROM golf_courses WHERE id = ?");
                    $stmt->execute([$id]);

                    $message = "Campo eliminato con successo!";
                } catch (Exception $e) {
                    $error = "Errore eliminazione: " . $e->getMessage();
                }
                break;
        }
    }
}

// Ottieni statistiche
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM golf_courses");
$stmt->execute();
$total_courses = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $conn->prepare("SELECT state, COUNT(*) as count FROM golf_courses GROUP BY state ORDER BY count DESC");
$stmt->execute();
$by_region = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ottieni elenco campi
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;

$search = $_GET['search'] ?? '';
$filter_state = $_GET['filter_state'] ?? '';

$where = [];
$params = [];

if ($search) {
    $where[] = "(name LIKE ? OR city LIKE ? OR address LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($filter_state) {
    $where[] = "state = ?";
    $params[] = $filter_state;
}

$where_sql = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

$stmt = $conn->prepare("SELECT * FROM golf_courses $where_sql ORDER BY name LIMIT $per_page OFFSET $offset");
$stmt->execute($params);
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Conta totale per paginazione
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM golf_courses $where_sql");
$stmt->execute($params);
$total_filtered = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total_filtered / $per_page);
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Golf Counter</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
            padding: 20px;
        }
        .container { max-width: 1400px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #2c5530; margin-bottom: 30px; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: linear-gradient(135deg, #2c5530, #4a7c59); color: white; padding: 20px; border-radius: 10px; }
        .stat-card h3 { font-size: 2rem; margin-bottom: 5px; }
        .stat-card p { opacity: 0.9; }
        .filters { background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 20px; display: flex; gap: 15px; flex-wrap: wrap; align-items: center; }
        .filters input, .filters select { padding: 10px; border: 1px solid #ddd; border-radius: 5px; flex: 1; min-width: 200px; }
        .filters button { padding: 10px 20px; background: #2c5530; color: white; border: none; border-radius: 5px; cursor: pointer; }
        .filters button:hover { background: #4a7c59; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f8f9fa; font-weight: 600; color: #333; }
        tr:hover { background: #f8f9fa; }
        .btn { padding: 6px 12px; border: none; border-radius: 5px; cursor: pointer; text-decoration: none; display: inline-block; margin: 0 2px; }
        .btn-edit { background: #007bff; color: white; }
        .btn-delete { background: #dc3545; color: white; }
        .btn-view { background: #28a745; color: white; }
        .btn:hover { opacity: 0.8; }
        .pagination { display: flex; gap: 10px; justify-content: center; margin-top: 20px; }
        .pagination a, .pagination span { padding: 8px 12px; border: 1px solid #ddd; border-radius: 5px; text-decoration: none; color: #333; }
        .pagination .active { background: #2c5530; color: white; border-color: #2c5530; }
        .message { padding: 15px; border-radius: 5px; margin-bottom: 20px; }
        .message.success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .message.error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .actions { display: flex; gap: 10px; margin-bottom: 20px; }
        .actions a { padding: 10px 20px; background: #28a745; color: white; text-decoration: none; border-radius: 5px; }
        .actions a:hover { background: #218838; }
    </style>
</head>
<body>
    <div class="container">
        <h1>⛳ Golf Counter - Pannello Amministrazione</h1>

        <?php if ($message): ?>
            <div class="message success"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="message error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="stats-grid">
            <div class="stat-card">
                <h3><?php echo $total_courses; ?></h3>
                <p>Campi Totali</p>
            </div>
            <div class="stat-card">
                <h3><?php echo count($by_region); ?></h3>
                <p>Regioni Coperte</p>
            </div>
            <div class="stat-card">
                <h3><?php echo $total_filtered; ?></h3>
                <p>Risultati Filtrati</p>
            </div>
        </div>

        <div class="actions">
            <a href="add_course.php">➕ Aggiungi Nuovo Campo</a>
            <a href="../api/v1/index.php" target="_blank">📡 Documentazione API</a>
            <a href="../index.php">🏠 Torna alla Home</a>
        </div>

        <form method="GET" class="filters">
            <input type="text" name="search" placeholder="Cerca per nome, città, indirizzo..." value="<?php echo htmlspecialchars($search); ?>">
            <select name="filter_state">
                <option value="">Tutte le regioni</option>
                <?php foreach ($by_region as $region): ?>
                    <option value="<?php echo htmlspecialchars($region['state']); ?>" <?php echo $filter_state === $region['state'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($region['state']); ?> (<?php echo $region['count']; ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit">🔍 Filtra</button>
            <?php if ($search || $filter_state): ?>
                <a href="index.php" class="btn btn-view">✖ Reset</a>
            <?php endif; ?>
        </form>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nome</th>
                    <th>Città</th>
                    <th>Regione</th>
                    <th>Telefono</th>
                    <th>Buche</th>
                    <th>Azioni</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($courses as $course): ?>
                    <?php
                    $holes_count = $conn->prepare("SELECT COUNT(*) as count FROM course_holes WHERE course_id = ?");
                    $holes_count->execute([$course['id']]);
                    $holes = $holes_count->fetch(PDO::FETCH_ASSOC)['count'];
                    ?>
                    <tr>
                        <td><?php echo $course['id']; ?></td>
                        <td><strong><?php echo htmlspecialchars($course['name']); ?></strong></td>
                        <td><?php echo htmlspecialchars($course['city']); ?></td>
                        <td><?php echo htmlspecialchars($course['state']); ?></td>
                        <td><?php echo htmlspecialchars($course['phone']); ?></td>
                        <td><?php echo $holes; ?> buche</td>
                        <td>
                            <a href="edit_course.php?id=<?php echo $course['id']; ?>" class="btn btn-edit">✏️ Modifica</a>
                            <form method="POST" style="display: inline;" onsubmit="return confirm('Sei sicuro di voler eliminare questo campo?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?php echo $course['id']; ?>">
                                <button type="submit" class="btn btn-delete">🗑️ Elimina</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&filter_state=<?php echo urlencode($filter_state); ?>">‹ Precedente</a>
                <?php endif; ?>

                <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                    <?php if ($i == $page): ?>
                        <span class="active"><?php echo $i; ?></span>
                    <?php else: ?>
                        <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&filter_state=<?php echo urlencode($filter_state); ?>"><?php echo $i; ?></a>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&filter_state=<?php echo urlencode($filter_state); ?>">Successiva ›</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
