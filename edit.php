<!-- تحتوي علي التعديل -->
<?php
session_start();
require_once "conn.php";
// إنشاء رمز الحماية إذا لم يكن موجوداً
if (empty($_SESSION['token'])) {
    $_SESSION['token'] = bin2hex(random_bytes(32));
}
// التأكد من وجود رقم الملاحظة
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: index.php");
    exit();
}
$id = (int) $_GET['id'];
// جلب بيانات الملاحظة
$sql = "SELECT * FROM notes WHERE id = :id";
$stmt = $conn->prepare($sql);
$stmt->execute([ ':id' => $id]);
$note = $stmt->fetch(PDO::FETCH_ASSOC);
// إذا لم يتم العثور على الملاحظة
if (!$note) {
    header("Location: index.php");
    exit();
}
$error = "";
// تحديث الملاحظة
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // التأكد من رمز الحماية
    if (  !isset($_POST['token']) || !hash_equals($_SESSION['token'], $_POST['token'])) {
        die("Invalid request");
    }
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    if (!empty($title) && !empty($content)) {
        $sql = "UPDATE notes  SET title = :title, content = :content  WHERE id = :id";
        $stmt = $conn->prepare($sql);
        $stmt->execute([ ':title' => $title,':content' => $content, ':id' => $id ]);
        header("Location: index.php");
        exit();
    } else {
        $error = "يرجى تعبئة جميع الحقول.";
        // الاحتفاظ بالقيم المكتوبة
        $note['title'] = $title;
        $note['content'] = $content;
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>تعديل الملاحظة</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <header>
        <h1>تعديل الملاحظة</h1>
        <p>يمكنك تغيير عنوان الملاحظة أو محتواها</p>
    </header>
    <section class="form-section">
        <h2>بيانات الملاحظة</h2>
        <?php if (!empty($error)): ?>
            <p class="error-message"><?php echo htmlspecialchars($error); ?> </p>
        <?php endif; ?>
        <form method="POST" action="edit.php?id=<?php echo $id; ?>">
            <input type="hidden" name="token"  value="<?php echo $_SESSION['token']; ?>">
            <label>عنوان الملاحظة</label>
            <input type="text"  name="title"  value="<?php echo htmlspecialchars($note['title']); ?>" required>
            <label>نص الملاحظة</label>
            <textarea name="content" rows="6"  required><?php echo htmlspecialchars($note['content']); ?></textarea>
            <button type="submit" name="update"> حفظ التعديلات </button>
            <a href="index.php" class="cancel-button">  الرجوع</a>
         </form>
    </section>
</div>
</body>
</html>