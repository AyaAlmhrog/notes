<!-- تحتوي علي إضافة وحذف وبحث وعرض -->
<?php
session_start();
require_once "conn.php";
// إنشاء رمز حماية للنماذج
if (empty($_SESSION['token'])) { #مجموعة اوامر لحماية النماذج
    $_SESSION['token'] = bin2hex(random_bytes(32));
}
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // التأكد من صحة رمز الحماية #انشاء رمز الحماية
    if ( !isset($_POST['token']) || !hash_equals($_SESSION['token'], $_POST['token'])
    ) {
        die("Invalid request");
    }
    // إضافة ملاحظة
    if (isset($_POST['add'])) {
        $title = trim($_POST['title']);
        $content = trim($_POST['content']);
        if (!empty($title) && !empty($content)) {
            $sql = "INSERT INTO notes (title, content)  VALUES (:title, :content)";
            $stmt = $conn->prepare($sql);
            $stmt->execute([ ':title' => $title,  ':content' => $content ]);
            header("Location: index.php");
            exit();
        }
    }
    // حذف ملاحظة
    if (isset($_POST['delete'])) {
        $id = $_POST['id'];
        $sql = "DELETE FROM notes WHERE id = :id";
        $stmt = $conn->prepare($sql);
        $stmt->execute([':id' => $id ]);
        header("Location: index.php");
        exit();
    }
}
// البحث عن الملاحظات
$search = "";
if (isset($_GET['search'])) {
    $search = trim($_GET['search']);
}
$sql = "SELECT * FROM notes  WHERE title LIKE :search  ORDER BY id DESC";
$stmt = $conn->prepare($sql);
$stmt->execute([
    ':search' => "%" . $search . "%"
]);
$notes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>دفتر ملاحظاتي</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <header>
        <h1>دفتر ملاحظاتي</h1>
        <p>نظّم  يظم أفكارك وملاحظاتك في مكان واحد</p>
    </header>
    <!-- نموذج إضافة ملاحظة -->
    <section class="form-section">
        <h2>إضافة ملاحظة جديدة</h2>
        <form method="POST" action="index.php">
            <input type="hidden" name="token" value="<?php echo $_SESSION['token']; ?>">
            <label>عنوان الملاحظة</label>
            <input type="text"  name="title" placeholder="اكتب عنوان الملاحظة" required>
            <label>نص الملاحظة</label>
            <textarea name="content"  placeholder="اكتب ملاحظتك هنا..."  rows="5" required></textarea>
            <button type="submit" name="add"> إضافة الملاحظة </button>
            <button typye="submit" name="rest">rest</button>
        </form>
    </section>
    <!-- البحث -->
    <section class="search-section">
        <h2>ملاحظاتي</h2>
        <form method="GET" action="index.php" class="search-form">
            <input type="text" name="search"  placeholder="ابحث بعنوان الملاحظة..." value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit">بحث</button>
            <a href="index.php" class="reset-button">عرض الكل</a>
        </form>
    </section>
    <!-- عرض الملاحظات -->
    <section class="notes-section">
        <?php if (count($notes) > 0): ?>
            <div class="notes-grid">
                <?php foreach ($notes as $note): ?>
                    <div class="note-card">
                        <h3>
                            <?php echo htmlspecialchars($note['title']); ?>
                        </h3>
                        <p>
                            <?php
                            echo nl2br(htmlspecialchars($note['content']));
                            ?>
                        </p>
                        <div class="note-actions">
                            <a href="edit.php?id=<?php echo $note['id']; ?>"class="edit-button"> تعديل </a>
                            <form method="POST"action="index.php"onsubmit="return confirm('هل أنت متأكد من حذف هذه الملاحظة؟');">
                                <input type="hidden" name="token" value="<?php echo $_SESSION['token']; ?>">
                                <input type="hidden" name="id" value="<?php echo $note['id']; ?>">
                                <button type="submit"  name="delete" class="delete-button">حذف </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="no-notes">لا توجد ملاحظات لعرضها.</p>
        <?php endif; ?>
    </section>
</div>
</body>
</html>