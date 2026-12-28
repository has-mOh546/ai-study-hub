<?php
session_start();
if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.html");
    exit;
}

require_once "db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../index.php");
    exit;
}

set_time_limit(180);

$userId = $_SESSION["user_id"];
$courseName = trim($_POST["course_name"] ?? "");
$lectureTitle = trim($_POST["lecture_title"] ?? "");

if ($courseName === "" || $lectureTitle === "") {
    die("يرجى إدخال اسم المادة وعنوان المحاضرة.");
}

if (!isset($_FILES["pdf_file"]) || $_FILES["pdf_file"]["error"] !== 0) {
    die("حدث خطأ أثناء رفع الملف.");
}

$ext = strtolower(pathinfo($_FILES["pdf_file"]["name"], PATHINFO_EXTENSION));
if ($ext !== "pdf") {
    die("يُسمح برفع ملفات PDF فقط.");
}

$newName = uniqid("lec_") . ".pdf";
$targetPath = "../uploads/" . $newName;

if (!move_uploaded_file($_FILES["pdf_file"]["tmp_name"], $targetPath)) {
    die("فشل حفظ الملف على الخادم.");
}

$dbPath = "uploads/" . $newName;

// المرحلة 1: حفظ بيانات المحاضرة الأساسية في قاعدة البيانات
$stmt = $pdo->prepare(
    "INSERT INTO lectures (user_id, course_name, lecture_title, pdf_path, status) VALUES (?, ?, ?, ?, ?)"
);
$stmt->execute([$userId, $courseName, $lectureTitle, $dbPath, "جاري التحليل"]);
$lectureId = $pdo->lastInsertId();

// المرحلة 2: تشغيل سكربت analyze.py واستلام نتيجة JSON
$pythonPath = 'C:\\Users\\JC\\AppData\\Local\\Programs\\Python\\Python315\\python.exe';
$scriptPath = realpath(__DIR__ . "/../python/analyze.py");
$fullPdfPath = realpath($targetPath);

$output = "";
$stderr = "";
$exitCode = -1;

if ($scriptPath && $fullPdfPath) {
    $stderrFile = tempnam(sys_get_temp_dir(), "pyerr_");
    $descriptors = [
        0 => ["pipe", "r"],
        1 => ["pipe", "w"],
        2 => ($stderrFile !== false) ? ["file", $stderrFile, "w"] : ["file", "NUL", "w"],
    ];

    $process = proc_open(
        [$pythonPath, $scriptPath, $fullPdfPath],
        $descriptors,
        $pipes,
        dirname(__DIR__)
    );

    if (is_resource($process)) {
        fclose($pipes[0]);
        $output = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        $exitCode = proc_close($process);
    } else {
        $stderr = "تعذّر تشغيل Python من PHP.";
    }

    if ($stderrFile !== false && file_exists($stderrFile)) {
        $stderr = trim((string) file_get_contents($stderrFile));
        @unlink($stderrFile);
    }
} else {
    $stderr = "لم يتم العثور على python/analyze.py أو ملف PDF.";
}

$data = json_decode($output, true);

// المرحلة 3: حفظ الملخص والبطاقات والاختبار في MySQL
if ($exitCode === 0 && is_array($data) && empty($data["error"]) && !empty($data["summary"])) {
    $pdo->beginTransaction();
    try {
        $updStmt = $pdo->prepare(
            "UPDATE lectures SET summary = ?, status = ? WHERE id = ? AND user_id = ?"
        );
        $updStmt->execute([$data["summary"], "الملخص والاختبار جاهزان", $lectureId, $userId]);

        $fcStmt = $pdo->prepare(
            "INSERT INTO flashcards (lecture_id, question, answer) VALUES (?, ?, ?)"
        );
        foreach ($data["flashcards"] ?? [] as $card) {
            if (!empty($card["question"]) && !empty($card["answer"])) {
                $fcStmt->execute([$lectureId, $card["question"], $card["answer"]]);
            }
        }

        $qStmt = $pdo->prepare(
            "INSERT INTO quizzes (lecture_id, question, option_a, option_b, option_c, option_d, correct_option)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        foreach ($data["quizzes"] ?? [] as $quiz) {
            $correct = strtolower(trim($quiz["correct_option"] ?? ""));
            if (!empty($quiz["question"]) && in_array($correct, ["a", "b", "c", "d"], true)) {
                $qStmt->execute([
                    $lectureId,
                    $quiz["question"],
                    $quiz["option_a"] ?? "",
                    $quiz["option_b"] ?? "",
                    $quiz["option_c"] ?? "",
                    $quiz["option_d"] ?? "",
                    $correct,
                ]);
            }
        }

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        $errStmt = $pdo->prepare("UPDATE lectures SET status = ? WHERE id = ? AND user_id = ?");
        $errStmt->execute(["فشل حفظ التحليل", $lectureId, $userId]);
        $_SESSION["upload_error"] = "فشل حفظ النتائج في قاعدة البيانات.";
    }
} else {
    $errMsg = $data["error"] ?? ($stderr !== "" ? $stderr : "تعذّر تحليل المحاضرة.");
    $errStmt = $pdo->prepare("UPDATE lectures SET status = ? WHERE id = ? AND user_id = ?");
    $errStmt->execute(["فشل التحليل", $lectureId, $userId]);
    $_SESSION["upload_error"] = $errMsg;
}

header("Location: ../study.php?id=" . $lectureId);
exit;
