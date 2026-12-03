<?php
interface Renderable {
    public function render(int $index): string; 
}

abstract class MediaItem implements Renderable {
    public string $title;
    public int $year;
    public bool $isBorrowed = false; 

    public function __construct(string $title, int $year) {
        $this->title = $title;
        $this->year  = $year;
    }

    abstract public function getType(): string;

    public function matches(string $query): bool {
        return $query === "" || mb_stripos($this->title, $query) !== false;
    }

    public function getAge(): int {
        return (int)date("Y") - $this->year;
    }

    public function toggleBorrow(): void {
        $this->isBorrowed = !$this->isBorrowed;
    }
}

class Book extends MediaItem {
    public string $author;

    public function __construct(string $title, int $year, string $author) {
        parent::__construct($title, $year);
        $this->author = $author;
    }

    public function getType(): string { return "Книга"; }

    public function matches(string $query): bool {
        return parent::matches($query) || mb_stripos($this->author, $query) !== false;
    }

    public function render(int $index): string {
        $t = htmlspecialchars($this->title);
        $a = htmlspecialchars($this->author);
        $borrowedClass = $this->isBorrowed ? "borrowed" : "";
        $borrowedText = $this->isBorrowed ? " <span class='status'>На руках</span>" : "";
        $actionText = $this->isBorrowed ? "Вернуть" : "Выдать";
        
        return "<div class='card-item {$borrowedClass}'>
            <b>📕 {$t}</b>{$borrowedText}<br>
            {$this->getType()} • {$a} • {$this->year} г.<br>
            <small>Возраст издания: {$this->getAge()} лет</small><br>
            <a href='?borrow={$index}' class='action-link'>{$actionText}</a>
        </div>";
    }
}

class Magazine extends MediaItem {
    public int $number;

    public function __construct(string $title, int $year, int $number) {
        parent::__construct($title, $year);
        $this->number = $number;
    }

    public function getType(): string { return "Журнал"; }

    public function render(int $index): string {
        $t = htmlspecialchars($this->title);
        $borrowedClass = $this->isBorrowed ? "borrowed" : "";
        $borrowedText = $this->isBorrowed ? " <span class='status'>На руках</span>" : "";
        $actionText = $this->isBorrowed ? "Вернуть" : "Выдать";

        return "<div class='card-item {$borrowedClass}'>
            <b>📰 {$t}</b>{$borrowedText}<br>
            {$this->getType()} • №{$this->number} • {$this->year} г.<br>
            <a href='?borrow={$index}' class='action-link'>{$actionText}</a>
        </div>";
    }
}

class Dvd extends MediaItem {
    public int $duration;

    public function __construct(string $title, int $year, int $duration) {
        parent::__construct($title, $year);
        $this->duration = $duration;
    }

    public function getType(): string { return "DVD"; }

    public function render(int $index): string {
        $t = htmlspecialchars($this->title);
        $borrowedClass = $this->isBorrowed ? "borrowed" : "";
        $borrowedText = $this->isBorrowed ? " <span class='status'>На руках</span>" : "";
        $actionText = $this->isBorrowed ? "Вернуть" : "Выдать";

        return "<div class='card-item {$borrowedClass}'>
            <b>🎬 {$t}</b>{$borrowedText}<br>
            {$this->getType()} • {$this->duration} мин. • {$this->year} г.<br>
            <a href='?borrow={$index}' class='action-link'>{$actionText}</a>
        </div>";
    }
}

class Library {
    private array $items = [];
    private string $file = "library.json";

    public function add(MediaItem $item): void {
        $this->items[] = $item;
    }

    public function getItems(): array {
        return $this->items;
    }

    public function toggleBorrowByIndex(int $index): void {
        if (isset($this->items[$index])) {
            $this->items[$index]->toggleBorrow();
        }
    }

    public function search(string $query): array {
        $result = [];
        foreach ($this->items as $item) {
            if ($item->matches(trim($query))) {
                $result[] = $item;
            }
        }
        return $result;
    }

    public function count(): int {
        return count($this->items);
    }

    public function stats(): array {
        $stats = ['book' => 0, 'magazine' => 0, 'dvd' => 0];
        foreach ($this->items as $item) {
            if ($item instanceof Book) $stats['book']++;
            elseif ($item instanceof Magazine) $stats['magazine']++;
            elseif ($item instanceof Dvd) $stats['dvd']++;
        }
        return $stats;
    }

    public function sortByYear(): void {
        usort($this->items, function(MediaItem $a, MediaItem $b) {
            return $a->year <=> $b->year; 
        });
    }

    public function save(): void {
        $data = [];
        foreach ($this->items as $item) {
            $data[] = $this->itemToArray($item);
        }
        file_put_contents($this->file, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    }

    public function load(): void {
        if (!file_exists($this->file)) return;
        $data = json_decode(file_get_contents($this->file), true);
        foreach ($data ?? [] as $a) {
            if ($a["type"] === "book") {
                $this->items[] = new Book($a["title"], $a["year"], $a["author"]);
            } elseif ($a["type"] === "magazine") {
                $this->items[] = new Magazine($a["title"], $a["year"], $a["number"]);
            } elseif ($a["type"] === "dvd") { 
                $this->items[] = new Dvd($a["title"], $a["year"], $a["duration"]);
            }
        }
    }

    private function itemToArray(MediaItem $item): array {
        $base = [
            "title" => $item->title,
            "year" => $item->year,
            "isBorrowed" => $item->isBorrowed 
        ];

        if ($item instanceof Book) {
            return array_merge($base, ["type" => "book", "author" => $item->author]);
        } elseif ($item instanceof Magazine) {
            return array_merge($base, ["type" => "magazine", "number" => $item->number]);
        } elseif ($item instanceof Dvd) {
            return array_merge($base, ["type" => "dvd", "duration" => $item->duration]);
        }
        return $base;
    }
}

$lib = new Library();
$lib->load();

if (isset($_GET["sort"]) && $_GET["sort"] === "year") {
    $lib->sortByYear();
}

if (isset($_GET["borrow"])) {
    $lib->toggleBorrowByIndex((int)$_GET["borrow"]);
    $lib->save();
    header("Location: index.php");
    exit;
}

if (isset($_POST["title"], $_POST["year"], $_POST["kind"])) {
    $title = trim($_POST["title"]);
    $year  = (int)$_POST["year"];

    if ($title !== "" && $year > 1400 && $year <= (int)date("Y")) {
        if ($_POST["kind"] === "book") {
            $lib->add(new Book($title, $year, trim($_POST["author"] ?? "")));
        } elseif ($_POST["kind"] === "magazine") {
            $lib->add(new Magazine($title, $year, (int)($_POST["number"] ?? 0)));
        } elseif ($_POST["kind"] === "dvd") { // Обработка DVD
            $lib->add(new Dvd($title, $year, (int)($_POST["duration"] ?? 0)));
        }
        $lib->save();
        header("Location: index.php");
        exit;
    }
}

$query = $_GET["q"] ?? "";
$found = $lib->search($query);
$stats = $lib->stats();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8"><title>Электронная библиотека</title>
  <style>
    body { font-family: sans-serif; max-width: 700px; margin: 30px auto; }
    .card-item { border: 1px solid #ccc; border-radius: 8px;
                 padding: 10px 14px; margin: 8px 0; }
    form { margin: 14px 0; padding: 12px; background: #eef2fb; border-radius: 8px; }
  </style>
</head>
<body>
  <h1>Электронная библиотека</h1>

  <!-- САМОСТОЯТЕЛЬНАЯ РАБОТА: Статистика -->
  <div class="stats">
    Статистика: Книг: <b><?= $stats['book'] ?></b> | 
    Журналов: <b><?= $stats['magazine'] ?></b> | 
    DVD: <b><?= $stats['dvd'] ?></b> 
    (Всего: <?= $lib->count() ?>)
    <a href="?sort=year" class="sort-link">↕ Сортировать по году</a>
  </div>

  <form method="get">
    <input type="text" name="q" placeholder="Поиск по названию или автору..." value="<?= htmlspecialchars($query) ?>" style="width: 60%;">
    <button>Найти</button>
    <?php if ($query !== ""): ?>
        <a href="index.php" style="margin-left: 10px; color: #dc2626;">Сбросить</a>
    <?php endif; ?>
  </form>

  <form method="post">
    <b>Добавить издание:</b><br>
    <select name="kind" id="kindSelect" onchange="toggleFields()">
      <option value="book">Книга</option>
      <option value="magazine">Журнал</option>
      <option value="dvd">DVD-диск</option> 
    </select>
    <input type="text" name="title" placeholder="Название" required>
    <input type="number" name="year" placeholder="Год" required min="1400" max="<?= date('Y') ?>">
    
    <span id="bookField">
        <input type="text" name="author" placeholder="Автор">
    </span>
    <span id="magazineField" style="display:none;">
        <input type="number" name="number" placeholder="Номер выпуска">
    </span>
    <span id="dvdField" style="display:none;">
        <input type="number" name="duration" placeholder="Продолжительность (мин)">
    </span>
    
    <button type="submit">Добавить</button>
  </form>

  <p>Найдено изданий: <b><?= count($found) ?></b></p>

  <?php foreach ($found as $item): ?>
    <?= $item->render(array_search($item, $lib->getItems(), true)) ?>
  <?php endforeach; ?>

  <?php if (count($found) === 0): ?>
    <p style="color: gray; text-align: center;">Ничего не найдено. Попробуйте другой запрос или добавьте новое издание.</p>
  <?php endif; ?>

  <script>
    function toggleFields() {
        const kind = document.getElementById('kindSelect').value;
        document.getElementById('bookField').style.display = kind === 'book' ? 'inline' : 'none';
        document.getElementById('magazineField').style.display = kind === 'magazine' ? 'inline' : 'none';
        document.getElementById('dvdField').style.display = kind === 'dvd' ? 'inline' : 'none';
    }
  </script>
</body>
</html>