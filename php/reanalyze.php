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

$lectureId = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);
if (!$lectureId || $lectureId <= 0) {
    header("Location: ../index.php");
    exit;
}

set_time_limit(180);

$userId = $_SESSION["user_id"];
$stmt = $pdo->prepare("SELECT id, pdf_path FROM lectures WHERE id = ? AND user_id = ?");
$stmt->execute([$lectureId, $userId]);
$lecture = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$lecture) {
    header("Location: ../index.php");
    exit;
}

$uploadsDir = realpath(__DIR__ . "/../uploads");
$fullPdfPath = !empty($lecture["pdf_path"]) ? realpath(__DIR__ . "/../" . $lecture["pdf_path"]) : false;

if (
    $uploadsDir === false ||
    $fullPdfPath === false ||
    !str_starts_with($fullPdfPath, $uploadsDir . DIRECTORY_SEPARATOR) ||
    !is_file($fullPdfPath)
) {
    $updErr = $pdo->prepare("UPDATE lectures SET status = ? WHERE id = ? AND user_id = ?");
    $updErr->execute(["فشل التحليل", $lectureId, $userId]);
    $_SESSION["upload_error"] = "ملف PDF غير موجود داخل مجلد uploads.";
    header("Location: ../study.php?id=" . $lectureId);
    exit;
}

$updStart = $pdo->prepare("UPDATE lectures SET status = ? WHERE id = ? AND user_id = ?");
$updStart->execute(["جاري التحليل", $lectureId, $userId]);

$pythonPath = 'C:\\Users\\JC\\AppData\\Local\\Programs\\Python\\Python315\\python.exe';
$scriptPath = realpath(__DIR__ . "/../python/analyze.py");

$output = "";
$stderr = "";
$exitCode = -1;

if ($scriptPath) {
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
    $stderr = "لم يتم العثور على python/analyze.py.";
}

$data = json_decode($output, true);

if ($exitCode === 0 && is_array($data) && empty($data["error"]) && !empty($data["summary"])) {
    $pdo->beginTransaction();
    try {
        $pdo->prepare("DELETE FROM flashcards WHERE lecture_id = ?")->execute([$lectureId]);
        $pdo->prepare("DELETE FROM quizzes WHERE lecture_id = ?")->execute([$lectureId]);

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
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $updErr = $pdo->prepare("UPDATE lectures SET status = ? WHERE id = ? AND user_id = ?");
        $updErr->execute(["فشل حفظ التحليل", $lectureId, $userId]);
        $_SESSION["upload_error"] = "فشل حفظ النتائج في قاعدة البيانات.";
    }
} else {
    $errMsg = $data["error"] ?? ($stderr !== "" ? $stderr : "تعذّر تحليل المحاضرة.");
    $updErr = $pdo->prepare("UPDATE lectures SET status = ? WHERE id = ? AND user_id = ?");
    $updErr->execute(["فشل التحليل", $lectureId, $userId]);
    $_SESSION["upload_error"] = $errMsg;
}

header("Location: ../study.php?id=" . $lectureId);
exit;
