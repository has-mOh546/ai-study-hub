<?php
session_start();
if (!isset($_SESSION["user_id"])) {
    header("Location: login.html");
    exit;
}
    require_once "php/db.php";

$stmt = $pdo->prepare("SELECT * FROM lectures WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$_SESSION["user_id"]]);
$lectures = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!doctype html>
<html lang="ar" dir="rtl">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>لوحة المواد الدراسية - AI Study Hub</title>
    <link rel="stylesheet" href="css/style.css">
  </head>
  <body>
    <header>
      <nav>
        <a href="index.php">AI Study Hub</a>
        <ul>
          <li><a href="index.php">موادي الدراسية</a></li>
          <li><span id="user-greeting">
            مرحباً، <?= htmlspecialchars($_SESSION["full_name"]) ?>
          </span></li>
          <li><a href="php/logout.php" id="logout-btn">تسجيل الخروج</a></li>
        </ul>
      </nav>
    </header>
    <main>
      <h1>لوحة المواد الدراسية</h1>
      <section id="upload-section">
        <h2>إضافة مادة ورفع ملف <bdi>PDF</bdi></h2>
        <form
          action="php/upload.php"
          id="upload-form"
          method="post"
          enctype="multipart/form-data"
        >
          <label for="course-name">اسم المادة الدراسية</label>
          <input
            type="text"
            id="course-name"
            name="course_name"
            placeholder="مثل: تطوير تطبيقات الويب"
            required
          />

          <label for="lecture-title">عنوان المحاضرة</label>
          <input
            type="text"
            id="lecture-title"
            name="lecture_title"
            placeholder="مثل: المحاضرة الأولى - مقدمة في PHP"
            required
          />

          <label for="pdf-file">اختر ملف المحاضرة (<bdi>PDF</bdi>)</label>
          <input
            type="file"
            id="pdf-file"
            name="pdf_file"
            accept=".pdf"
            required
          />

          <button type="submit" id="upload-btn">
            رفع وتحليل بالذكاء الاصطناعي
          </button>
        </form>
        <p id="upload-status"></p>
      </section>

      <section id="courses-section">
        <h2>موادي الدراسية</h2>

        <label for="search-courses">ابحث في موادك</label>
        <input
          type="search"
          id="search-courses"
          placeholder="ابحث باسم المادة أو المحاضرة..."
        />

        <div id="courses-grid">
          <?php if (empty($lectures)): ?>
  <p>لم ترفع أي محاضرات بعد. ابدأ برفع أول ملف PDF بالأعلى.</p>
<?php else: ?>
  <?php foreach ($lectures as $lecture): ?>
    <article class="course-card">
      <h3><?= htmlspecialchars($lecture["course_name"]) ?></h3>
      <p class="lecture-title"><?= htmlspecialchars($lecture["lecture_title"]) ?></p>
      <time datetime="<?= $lecture["created_at"] ?>">
        <?= date("Y-m-d", strtotime($lecture["created_at"])) ?>
      </time>
      <p class="lecture-status"><?= htmlspecialchars($lecture["status"]) ?></p>
      <a href="study.php?id=<?= $lecture["id"] ?>" class="btn-study">ابدأ المذاكرة</a>
      <button type="button" class="btn-delete" data-id="<?= $lecture["id"] ?>">حذف</button>
    </article>
  <?php endforeach; ?>
<?php endif; ?>

        </div>
        <p id="empty-courses-msg"></p>
      </section>
    </main>
    <footer>
      <p>
        &copy; 2026 <bdi>AI Study Hub</bdi> — مشروع مادة تطوير الويب. جميع
        الحقوق محفوظة.
      </p>
    </footer>
    <script src="js/index.js"></script>
  </body>
</html>
