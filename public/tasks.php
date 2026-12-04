<?php
require_once __DIR__ . '/../app/includes/layout.php';
require_auth();

$uid = current_user()['id'];
$uni = current_user()['university_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $title = trim($_POST['title'] ?? '');

        if ($title !== '') {
            $due = $_POST['due_at'] ?? '';
            $categories = ['assignment', 'quiz', 'exam', 'project', 'personal', 'other'];
            $priorities = ['low', 'medium', 'high'];
            $category = in_array($_POST['category'] ?? '', $categories, true) ? $_POST['category'] : 'other';
            $priority = in_array($_POST['priority'] ?? '', $priorities, true) ? $_POST['priority'] : 'medium';

            $stmt = db()->prepare(
                'INSERT INTO tasks (user_id, university_id, title, description, category, due_at, priority)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $uid,
                $uni,
                $title,
                trim($_POST['description'] ?? ''),
                $category,
                $due ? date('Y-m-d H:i:s', strtotime($due)) : null,
                $priority
            ]);
            flash('success', 'Task created.');
        }

        redirect('tasks.php');
    }

    if ($action === 'edit') {
        $id = (int) ($_POST['id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $categories = ['assignment', 'quiz', 'exam', 'project', 'personal', 'other'];
        $priorities = ['low', 'medium', 'high'];
        $category = in_array($_POST['category'] ?? '', $categories, true) ? $_POST['category'] : 'other';
        $priority = in_array($_POST['priority'] ?? '', $priorities, true) ? $_POST['priority'] : 'medium';
        $due = trim($_POST['due_at'] ?? '');
        $dueAt = null;

        if ($due !== '') {
            $timestamp = strtotime($due);
            if ($timestamp !== false) {
                $dueAt = date('Y-m-d H:i:s', $timestamp);
            }
        }

        if ($id > 0 && $title !== '') {
            $stmt = db()->prepare(
                'UPDATE tasks
                 SET title = ?, description = ?, category = ?, due_at = ?, priority = ?
                 WHERE id = ? AND user_id = ?'
            );
            $stmt->execute([
                $title,
                trim($_POST['description'] ?? ''),
                $category,
                $dueAt,
                $priority,
                $id,
                $uid
            ]);
            flash('success', 'Task updated.');
        } else {
            flash('error', 'Please enter a task title.');
        }

        redirect('tasks.php');
    }

    if ($action === 'toggle') {
        $stmt = db()->prepare(
            "UPDATE tasks SET status = IF(status = 'pending', 'completed', 'pending')
             WHERE id = ? AND user_id = ?"
        );
        $stmt->execute([(int) ($_POST['id'] ?? 0), $uid]);
        redirect('tasks.php');
    }

    if ($action === 'delete') {
        $stmt = db()->prepare('DELETE FROM tasks WHERE id = ? AND user_id = ?');
        $stmt->execute([(int) ($_POST['id'] ?? 0), $uid]);
        redirect('tasks.php');
    }
}

$stmt = db()->prepare(
    'SELECT * FROM tasks
     WHERE user_id = ?
     ORDER BY (status = "pending") DESC, due_at IS NULL, due_at'
);
$stmt->execute([$uid]);
$rows = $stmt->fetchAll();
$pending = array_filter($rows, fn($row) => $row['status'] === 'pending');

page_header('My Tasks', 'tasks');
?>

<div class="page-heading">
    <div>
        <div class="eyebrow">STAY ON TOP OF IT</div>
        <h1>My Tasks</h1>
        <p>Assignments, deadlines and personal reminders in one place.</p>
    </div>
    <button class="btn btn-primary" data-modal-open="taskModal">
        <i data-lucide="plus"></i> Add task
    </button>
</div>

<div class="stats-grid compact-stats">
    <article class="stat-card">
        <div class="stat-top"><span>Pending</span><i data-lucide="circle-dot" class="muted-icon"></i></div>
        <strong><?= count($pending) ?></strong>
    </article>
    <article class="stat-card">
        <div class="stat-top"><span>Completed</span><i data-lucide="check-circle" class="muted-icon"></i></div>
        <strong><?= count($rows) - count($pending) ?></strong>
    </article>
    <article class="stat-card">
        <div class="stat-top"><span>Total tasks</span><i data-lucide="list-check" class="muted-icon"></i></div>
        <strong><?= count($rows) ?></strong>
    </article>
</div>

<section class="panel">
    <div class="panel-heading">
        <div>
            <h2>Your task list</h2>
            <p><?= count($pending) ?> items still need attention</p>
        </div>
    </div>

    <?php if (!$rows): ?>
        <div class="empty-state">
            <span class="empty-icon"><i data-lucide="list-todo"></i></span>
            <h3>No tasks yet</h3>
            <p>Add your first task or let Smart Mail identify deadlines from your emails.</p>
            <button class="btn btn-primary" data-modal-open="taskModal">Create a task</button>
        </div>
    <?php else: ?>
        <?php foreach ($rows as $task): ?>
            <?php
            $taskId = (int) $task['id'];
            $editModalId = 'editTaskModal-' . $taskId;
            $dueValue = !empty($task['due_at']) ? date('Y-m-d\TH:i', strtotime($task['due_at'])) : '';
            ?>
            <div class="task-row task-row-large <?= $task['status'] === 'completed' ? 'is-complete' : '' ?>">
                <form method="post">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="toggle">
                    <input type="hidden" name="id" value="<?= $taskId ?>">
                    <button class="round-check" title="Toggle completion" aria-label="Toggle task completion">
                        <i data-lucide="check"></i>
                    </button>
                </form>

                <div class="task-copy">
                    <strong><?= e($task['title']) ?></strong>
                    <small>
                        <?= e(ucfirst($task['category'])) ?> ·
                        <?= $task['due_at'] ? 'Due ' . date('D, j M Y · g:i A', strtotime($task['due_at'])) : 'No due date' ?> ·
                        <?= e(ucfirst($task['source'])) ?>
                    </small>
                </div>

                <span class="priority priority-<?= e($task['priority']) ?>">
                    <?= e(ucfirst($task['priority'])) ?>
                </span>

                <button
                    type="button"
                    class="icon-btn subtle-btn"
                    title="Edit task"
                    aria-label="Edit task"
                    data-modal-open="<?= e($editModalId) ?>"
                >
                    <i data-lucide="pencil"></i>
                </button>

                <form method="post" onsubmit="return confirm('Delete this task?');">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= $taskId ?>">
                    <button class="icon-btn subtle-btn" title="Delete task" aria-label="Delete task">
                        <i data-lucide="trash-2"></i>
                    </button>
                </form>
            </div>

            <div class="modal-backdrop" id="<?= e($editModalId) ?>">
                <div class="modal">
                    <div class="modal-heading">
                        <div>
                            <h2>Edit task</h2>
                            <p>Update the details of this task.</p>
                        </div>
                        <button type="button" class="icon-btn" data-modal-close aria-label="Close">
                            <i data-lucide="x"></i>
                        </button>
                    </div>

                    <form method="post" class="form-grid">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="id" value="<?= $taskId ?>">

                        <label class="span-2">
                            Task title
                            <input name="title" required value="<?= e($task['title']) ?>">
                        </label>

                        <label>
                            Category
                            <select name="category">
                                <?php foreach (['assignment' => 'Assignment', 'quiz' => 'Quiz', 'exam' => 'Exam', 'project' => 'Project', 'personal' => 'Personal', 'other' => 'Other'] as $value => $label): ?>
                                    <option value="<?= e($value) ?>" <?= $task['category'] === $value ? 'selected' : '' ?>>
                                        <?= e($label) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </label>

                        <label>
                            Priority
                            <select name="priority">
                                <?php foreach (['low' => 'Low', 'medium' => 'Medium', 'high' => 'High'] as $value => $label): ?>
                                    <option value="<?= e($value) ?>" <?= $task['priority'] === $value ? 'selected' : '' ?>>
                                        <?= e($label) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </label>

                        <label class="span-2">
                            Due date and time
                            <input type="datetime-local" name="due_at" value="<?= e($dueValue) ?>">
                        </label>

                        <label class="span-2">
                            Description
                            <textarea name="description" rows="3"><?= e($task['description'] ?? '') ?></textarea>
                        </label>

                        <div class="span-2 modal-actions">
                            <button type="button" class="btn btn-secondary" data-modal-close>Cancel</button>
                            <button class="btn btn-primary">Save changes</button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</section>

<div class="modal-backdrop" id="taskModal">
    <div class="modal">
        <div class="modal-heading">
            <div>
                <h2>Create a task</h2>
                <p>Add a deadline or reminder to your list.</p>
            </div>
            <button type="button" class="icon-btn" data-modal-close aria-label="Close">
                <i data-lucide="x"></i>
            </button>
        </div>

        <form method="post" class="form-grid">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="add">

            <label class="span-2">
                Task title
                <input name="title" required placeholder="Submit database assignment">
            </label>

            <label>
                Category
                <select name="category">
                    <option value="assignment">Assignment</option>
                    <option value="quiz">Quiz</option>
                    <option value="exam">Exam</option>
                    <option value="project">Project</option>
                    <option value="personal">Personal</option>
                    <option value="other">Other</option>
                </select>
            </label>

            <label>
                Priority
                <select name="priority">
                    <option value="medium">Medium</option>
                    <option value="high">High</option>
                    <option value="low">Low</option>
                </select>
            </label>

            <label class="span-2">
                Due date and time
                <input type="datetime-local" name="due_at">
            </label>

            <label class="span-2">
                Description
                <textarea name="description" rows="3" placeholder="Optional details"></textarea>
            </label>

            <div class="span-2 modal-actions">
                <button type="button" class="btn btn-secondary" data-modal-close>Cancel</button>
                <button class="btn btn-primary">Save task</button>
            </div>
        </form>
    </div>
</div>

<?php page_footer(); ?>
