<?php
session_start();
require_once '../includes/db.php';
 
if (!isset($_SESSION['user_id'])) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'errors' => ['You must be logged in.']]);
        exit;
    }
    header('Location: ../login.php');
    exit;
}
 
$userId = (int)$_SESSION['user_id'];
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
 
function fmt($d) {
    return $d ? date('F j, Y \a\t g:i A', strtotime($d)) : '';
}
 
function getContact($conn, $id) {
    $stmt = $conn->prepare(
        "SELECT c.*,
                CONCAT(a.firstname, ' ', a.lastname)  AS assigned_name,
                CONCAT(cb.firstname, ' ', cb.lastname) AS creator_name
         FROM Contacts c
         LEFT JOIN Users a  ON c.assigned_to = a.id
         JOIN Users cb      ON c.created_by  = cb.id
         WHERE c.id = ?"
    );
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}
 
function getNotes($conn, $id) {
    $stmt = $conn->prepare(
        "SELECT n.comment, n.created_at,
                CONCAT(u.firstname, ' ', u.lastname) AS author
         FROM Notes n
         JOIN Users u ON n.created_by = u.id
         WHERE n.contact_id = ?
         ORDER BY n.created_at DESC, n.id DESC"
    );
    $stmt->execute([$id]);
    $notes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($notes as &$n) { $n['created_at'] = fmt($n['created_at']); }
    return $notes;
}
 
// ---------- AJAX actions ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
 
    $contact = getContact($conn, $id);
    if (!$contact) {
        echo json_encode(['success' => false, 'errors' => ['Contact not found.']]);
        exit;
    }
 
    $action = $_POST['action'] ?? '';
 
    if ($action === 'assign') {
        $conn->prepare('UPDATE Contacts SET assigned_to = ?, updated_at = NOW() WHERE id = ?')
             ->execute([$userId, $id]);
        $message = 'Contact assigned to you.';
 
    } elseif ($action === 'switch') {
        $newType = ($contact['type'] === 'Sales Lead') ? 'Support' : 'Sales Lead';
        $conn->prepare('UPDATE Contacts SET type = ?, updated_at = NOW() WHERE id = ?')
             ->execute([$newType, $id]);
        $message = "Contact type changed to $newType.";
 
    } elseif ($action === 'add_note') {
        $comment = trim($_POST['comment'] ?? '');
        if ($comment === '' || strlen($comment) > 1000) {
            echo json_encode(['success' => false, 'errors' => ['Note must be between 1 and 1000 characters.']]);
            exit;
        }
        $conn->prepare('INSERT INTO Notes (contact_id, comment, created_by, created_at) VALUES (?, ?, ?, NOW())')
             ->execute([$id, $comment, $userId]);
        $conn->prepare('UPDATE Contacts SET updated_at = NOW() WHERE id = ?')->execute([$id]);
        $message = 'Note added.';
 
    } else {
        echo json_encode(['success' => false, 'errors' => ['Unknown action.']]);
        exit;
    }
 
    $contact = getContact($conn, $id);
    echo json_encode([
        'success'       => true,
        'message'       => $message,
        'type'          => $contact['type'],
        'assigned_name' => $contact['assigned_name'],
        'updated_at'    => fmt($contact['updated_at']),
        'notes'         => getNotes($conn, $id)
    ]);
    exit;
}
 
// ---------- Page load ----------
$contact = getContact($conn, $id);
if (!$contact) {
    http_response_code(404);
    echo 'Contact not found.';
    exit;
}
$notes = getNotes($conn, $id);
$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Contact Details - Dolphin CRM</title>
    <link rel="stylesheet" href="../style.css">
    <script src="/info2180-finalproject/ajax.js" defer></script>
</head>
<body>
<?php include '../includes/nav.php'; ?>
    <main class="main-content">
        <div class="contact-header">
            <div class="contact-name">
                <div class="avatar"><?= $h(substr($contact['firstname'], 0, 1) . substr($contact['lastname'], 0, 1)) ?></div>
                <div>
                    <h1><?= $h($contact['title'] . '. ' . $contact['firstname'] . ' ' . $contact['lastname']) ?></h1>
                    <p class="meta">Created on <?= $h(fmt($contact['created_at'])) ?> by <?= $h($contact['creator_name']) ?></p>
                    <p class="meta">Updated on <span id="updated-at"><?= $h(fmt($contact['updated_at'])) ?></span></p>
                </div>
            </div>
            <div class="actions">
                <button id="assign-btn">Assign to me</button>
                <button id="switch-btn"></button>
            </div>
        </div>
 
        <div id="message"></div>
 
        <div class="card details">
            <div><span class="label">Email</span><?= $h($contact['email']) ?></div>
            <div><span class="label">Telephone</span><?= $h($contact['telephone']) ?></div>
            <div><span class="label">Company</span><?= $h($contact['company']) ?></div>
            <div><span class="label">Assigned To</span><span id="assigned-name"><?= $h($contact['assigned_name'] ?? 'Unassigned') ?></span></div>
            <div><span class="label">Type</span><span id="type"><?= $h($contact['type']) ?></span></div>
        </div>
 
        <div class="card">
            <h2>Notes</h2>
            <ul id="notes"></ul>
            <form id="note-form">
                <label for="comment">Add a note about <?= $h($contact['firstname']) ?></label>
                <textarea id="comment" name="comment" rows="4" placeholder="Enter details here" required></textarea>
                <button type="submit">Add Note</button>
            </form>
        </div>
    </main>
</div>
 
    <script>
    const contactId = <?= (int)$contact['id'] ?>;
    const msg = document.getElementById('message');
 
    function renderNotes(notes) {
        const list = document.getElementById('notes');
        list.innerHTML = '';
        if (notes.length === 0) {
            const li = document.createElement('li');
            li.textContent = 'No notes yet.';
            list.appendChild(li);
            return;
        }
        notes.forEach(n => {
            const li = document.createElement('li');
            const who = document.createElement('strong');
            who.textContent = n.author;
            const when = document.createElement('em');
            when.textContent = n.created_at;
            const text = document.createElement('p');
            text.textContent = n.comment;   // textContent keeps it safe from XSS
            li.append(who, when, text);
            list.appendChild(li);
        });
    }
 
    function updateSwitchLabel(type) {
        document.getElementById('switch-btn').textContent =
            type === 'Sales Lead' ? 'Switch to Support' : 'Switch to Sales Lead';
    }
 
    async function send(action, extra = {}) {
        const body = new FormData();
        body.append('id', contactId);
        body.append('action', action);
        for (const k in extra) body.append(k, extra[k]);
 
        msg.textContent = '';
        try {
            const res  = await fetch('show.php', { method: 'POST', body });
            const data = await res.json();
            if (!data.success) {
                msg.style.color = 'red';
                msg.textContent = data.errors.join(' ');
                return false;
            }
            document.getElementById('type').textContent = data.type;
            document.getElementById('assigned-name').textContent = data.assigned_name ?? 'Unassigned';
            document.getElementById('updated-at').textContent = data.updated_at;
            updateSwitchLabel(data.type);
            renderNotes(data.notes);
            msg.style.color = 'green';
            msg.textContent = data.message;
            return true;
        } catch (e) {
            msg.style.color = 'red';
            msg.textContent = 'Something went wrong. Please try again.';
            return false;
        }
    }
 
    document.getElementById('assign-btn').addEventListener('click', () => send('assign'));
    document.getElementById('switch-btn').addEventListener('click', () => send('switch'));
 
    document.getElementById('note-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        const form = e.target;
        if (await send('add_note', { comment: form.comment.value })) form.reset();
    });
 
    // Initial render
    renderNotes(<?= json_encode($notes) ?>);
    updateSwitchLabel(<?= json_encode($contact['type']) ?>);
    </script>
</body>
</html>
 