<?php
class Task {
    public $id;
    public $title;
    public $done = false;
    public $priority = 'normal'; 
    public $createdAt;

    public function __construct($id, $title, $priority = 'normal') {
        $this->id = $id;
        $this->title = $title;
        $this->priority = $priority;
        $this->createdAt = date("d.m.Y H:i"); 
    }

    public function toggle() {
        $this->done = !$this->done;
    }

    public function toArray() {
        return [
            "id"        => $this->id,
            "title"     => $this->title,
            "done"      => $this->done,
            "priority"  => $this->priority,
            "createdAt" => $this->createdAt,
        ];
    }

    public static function fromArray($a) {
        $task = new Task($a["id"], $a["title"], $a["priority"] ?? 'normal');
        $task->done = $a["done"];
        $task->createdAt = $a["createdAt"] ?? date("d.m.Y H:i");
        return $task;
    }
}
class TaskList {
    private $tasks = [];
    private $file = "tasks.json";

    public function add(Task $t) {
        $this->tasks[] = $t;
        $this->sort(); 
    }

    public function all() {
        return $this->tasks;
    }

    public function nextId() {
        $max = 0;
        foreach ($this->tasks as $t) {
            if ($t->id > $max) $max = $t->id;
        }
        return $max + 1;
    }

    public function find($id) {
        foreach ($this->tasks as $t) {
            if ($t->id === $id) return $t;
        }
        return null;
    }

    public function remove($id) {
        $this->tasks = array_values(array_filter(
            $this->tasks,
            fn($t) => $t->id !== $id
        ));
    }

    public function save() {
        $data = [];
        foreach ($this->tasks as $t) {
            $data[] = $t->toArray();
        }
        file_put_contents(
            $this->file,
            json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
        );
    }

    public function load() {
        if (!file_exists($this->file)) return;
        $data = json_decode(file_get_contents($this->file), true);
        foreach ($data ?? [] as $a) {
            $this->tasks[] = Task::fromArray($a);
        }
        $this->sort(); 
    }

    public function countDone() {
        $count = 0;
        foreach ($this->tasks as $t) {
            if ($t->done) $count++;
        }
        return $count;
    }

    public function filter($mode) {
        if ($mode === 'active') {
            return array_values(array_filter($this->tasks, fn($t) => !$t->done));
        } elseif ($mode === 'done') {
            return array_values(array_filter($this->tasks, fn($t) => $t->done));
        }
        return $this->tasks; // 'all'
    }

    private function sort() {
        usort($this->tasks, function($a, $b) {
            if ($a->done !== $b->done) {
                return $a->done ? 1 : -1; 
            }
            if (!$a->done && !$b->done) {
                if ($a->priority === 'high' && $b->priority !== 'high') return -1;
                if ($a->priority !== 'high' && $b->priority === 'high') return 1;
            }
            return 0;
        });
    }
}

$list = new TaskList();
$list->load();

if (isset($_POST["title"]) && trim($_POST["title"]) !== "") {
    $priority = isset($_POST["priority"]) ? $_POST["priority"] : 'normal';
    $list->add(new Task($list->nextId(), trim($_POST["title"]), $priority));
    $list->save();
    header("Location: index.php"); 
    exit;
}

if (isset($_GET["toggle"])) {
    $task = $list->find((int)$_GET["toggle"]);
    if ($task) {
        $task->toggle();
        $list->save();
    }
    header("Location: index.php");
    exit;
}

if (isset($_GET["delete"])) {
    $list->remove((int)$_GET["delete"]);
    $list->save();
    header("Location: index.php");
    exit;
}

$filter = $_GET["filter"] ?? "all";
$displayTasks = $list->filter($filter);

?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <title>Мой список задач</title>
  <style>
    body { font-family: sans-serif; max-width: 600px; margin: 30px auto; }
    .done { text-decoration: line-through; color: gray; }
    li { margin: 6px 0; }
    a { color: #047857; text-decoration: none; margin-left: 8px; }
  </style>
</head>
<body>
  <h1>Мой список задач</h1>
  <?php 
    $total = count($list->all());
    $done = $list->countDone();
    $remaining = $total - $done;
  ?>
  <p>Всего задач: <strong><?= $total ?></strong>, выполнено: <strong><?= $done ?></strong>, осталось: <strong><?= $remaining ?></strong></p>

  <div class="filters">
    <a href="?filter=all" class="<?= $filter === 'all' ? 'active' : '' ?>">Все</a>
    <a href="?filter=active" class="<?= $filter === 'active' ? 'active' : '' ?>">Активные</a>
    <a href="?filter=done" class="<?= $filter === 'done' ? 'active' : '' ?>">Выполненные</a>
  </div>

  <form method="post">
    <input type="text" name="title" placeholder="Новая задача..." required style="width: 50%;">
    <select name="priority">
      <option value="normal">Обычная</option>
      <option value="high">🔥 Важная</option>
    </select>
    <button type="submit">Добавить</button>
  </form>

  <ul>
  <?php foreach ($displayTasks as $t): ?>
    <li class="<?= $t->done ? "done" : "" ?>">
      <?= $t->priority === 'high' ? '🔥 ' : '' ?>
      <?= htmlspecialchars($t->title) ?>
      <span class="meta">Создано: <?= htmlspecialchars($t->createdAt) ?></span>
      <a href="?toggle=<?= $t->id ?>" title="Выполнить">✓</a>
      <a href="?delete=<?= $t->id ?>" class="delete" title="Удалить">✖</a>
    </li>
  <?php endforeach; ?>
  </ul>

  <?php if (count($displayTasks) === 0): ?>
    <p style="color: gray; text-align: center;">Пока задач нет. Добавьте первую</p>
  <?php endif; ?>
</body>
</html>