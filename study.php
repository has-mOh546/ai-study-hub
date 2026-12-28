<?php
session_start();
if (!isset($_SESSION["user_id"])) {
    header("Location: login.html");
    exit;
}

$lectureId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
if (!$lectureId || $lectureId <= 0) {
    header("Location: index.php");
    exit;
}

require_once "php/db.php";

$stmt = $pdo->prepare("SELECT * FROM lectures WHERE id = ? AND user_id = ?");
$stmt->execute([$lectureId, $_SESSION["user_id"]]);
$lecture = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$lecture) {
    header("Location: index.php");
    exit;
}

$fcStmt = $pdo->prepare("SELECT question, answer FROM flashcards WHERE lecture_id = ?");
$fcStmt->execute([$lecture["id"]]);
$flashcards = $fcStmt->fetchAll(PDO::FETCH_ASSOC);

$qStmt = $pdo->prepare("SELECT * FROM quizzes WHERE lecture_id = ?");
$qStmt->execute([$lecture["id"]]);
$quizzes = $qStmt->fetchAll(PDO::FETCH_ASSOC);

$needsReanalyze = empty(trim($lecture["summary"] ?? ""))
    || in_array($lecture["status"] ?? "", ["فشل التحليل", "فشل حفظ التحليل"], true);
?>
<!doctype html>
<html lang="ar" dir="rtl">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>المذاكرة - AI Study Hub</title>
    <link rel="stylesheet" href="css/style.css?v=2" />
  </head>
  <body>
    <header>
      <nav>
        <a href="index.php">AI Study Hub</a>
        <ul>
          <li><a href="index.php">موادي الدراسية</a></li>
          <li>
            <span id="user-greeting">
              مرحباً، <?= htmlspecialchars($_SESSION["full_name"] ?? "") ?>
            </span>
          </li>
          <li><a href="php/logout.php" id="logout-btn">تسجيل الخروج</a></li>
        </ul>
      </nav>
    </header>
    <main>
      <?php if (!empty($_SESSION["upload_error"])): ?>
        <div class="alert-error">
          <?= htmlspecialchars($_SESSION["upload_error"]) ?>
        </div>
        <?php unset($_SESSION["upload_error"]); ?>
      <?php endif; ?>

      <?php if ($needsReanalyze): ?>
        <div class="reanalyze-box">
          <p>لم يكتمل تحليل هذه المحاضرة بعد (الحالة: <?= htmlspecialchars($lecture["status"] ?? "غير معروفة") ?>).</p>
          <form id="reanalyze-form" action="php/reanalyze.php" method="POST">
            <input type="hidden" name="id" value="<?= (int) $lecture["id"] ?>" />
            <button type="submit" id="reanalyze-btn" class="btn-reanalyze">إعادة التحليل بالذكاء الاصطناعي</button>
          </form>
          <p id="reanalyze-status"></p>
        </div>
      <?php endif; ?>

      <a href="index.php">العودة إلى المواد الدراسية</a>
      <header>
        <h1 id="lecture-title-heading">
          <?= htmlspecialchars($lecture["lecture_title"]) ?>
        </h1>
        <p id="course-name-label">
          <?= htmlspecialchars($lecture["course_name"]) ?>
        </p>
        <a href="<?= htmlspecialchars($lecture["pdf_path"]) ?>" target="_blank" rel="noopener noreferrer">
          عرض ملف PDF الأصلي
        </a>
      </header>
      <div id="study-tabs">
        <button type="button" class="tab-btn active" id="tab-summary">
          ملخص المحاضرة
        </button>
        <button type="button" class="tab-btn" id="tab-flashcards">
          بطاقات المراجعة
        </button>
        <button type="button" class="tab-btn" id="tab-quiz">اختبر نفسك</button>
      </div>
      <section id="summary-section" class="study-panel">
        <h2>ملخص المحاضرة</h2>
        <article id="summary-content">
          <?php if (empty(trim($lecture["summary"] ?? ""))): ?>
            <p class="empty-state">لم يتم تحليل هذه المحاضرة بالذكاء الاصطناعي بعد.</p>
          <?php else: ?>
            <h3>الفكرة الرئيسية</h3>
            <p><?= nl2br(htmlspecialchars($lecture["summary"])) ?></p>
          <?php endif; ?>
        </article>
      </section>
      <section id="flashcards-section" class="study-panel hidden">
        <h2>بطاقات المراجعة</h2>
        <?php if (empty($flashcards)): ?>
          <p class="empty-state">لم يتم توليد بطاقات مراجعة لهذه المحاضرة بعد.</p>
        <?php else: ?>
          <p id="flashcard-counter"></p>
          <article id="flashcard" class="flashcard">
            <div class="flashcard-front">
              <span>السؤال</span>
              <p id="flashcard-question"></p>
            </div>
            <div class="flashcard-back hidden">
              <span>الإجابة</span>
              <p id="flashcard-answer"></p>
            </div>
          </article>
          <div id="flashcard-controls">
            <button type="button" id="prev-card-btn">البطاقة السابقة</button>
            <button type="button" id="flip-card-btn">اقلب البطاقة</button>
            <button type="button" id="next-card-btn">البطاقة التالية</button>
          </div>
        <?php endif; ?>
      </section>
      <section id="quiz-section" class="study-panel hidden">
        <h2>اختبر نفسك</h2>
        <?php if (empty($quizzes)): ?>
          <p class="empty-state">لم يتم توليد اختبار لهذه المحاضرة بعد.</p>
        <?php else: ?>
          <form action="php/submit_quiz.php" id="quiz-form" method="post">
            <?php foreach ($quizzes as $index => $quiz): ?>
              <fieldset class="quiz-question" data-correct="<?= htmlspecialchars(strtolower(trim($quiz["correct_option"]))) ?>">
                <legend><?= htmlspecialchars($quiz["question"]) ?></legend>
                <?php foreach (["a", "b", "c", "d"] as $opt): ?>
                  <div class="quiz-option">
                    <input
                      type="radio"
                      name="q<?= $index ?>"
                      value="<?= $opt ?>"
                      id="q<?= $index ?>-<?= $opt ?>"
                      <?= $opt === "a" ? "required" : "" ?>
                    />
                    <label for="q<?= $index ?>-<?= $opt ?>">
                      <?= htmlspecialchars($quiz["option_" . $opt]) ?>
                    </label>
                  </div>
                <?php endforeach; ?>
              </fieldset>
            <?php endforeach; ?>
            <button type="submit" id="submit-quiz-btn">تصحيح الاختبار</button>
          </form>
          <div id="quiz-result">
            <p id="quiz-score"></p>
            <button type="button" id="retry-quiz-btn">إعادة الاختبار</button>
          </div>
        <?php endif; ?>
      </section>
    </main>
    <footer>
      <p>
        &copy; 2026 <bdi>AI Study Hub</bdi> — مشروع مادة تطوير الويب. جميع
        الحقوق محفوظة.
      </p>
    </footer>
    <script>
      const flashcardsData = <?= json_encode($flashcards, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    </script>
    <script src="js/study.js?v=2"></script>
  </body>
</html>
