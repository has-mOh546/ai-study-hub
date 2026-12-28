<?php
session_start();
require_once "db.php";

if (!isset($_SESSION["user_id"])) {
    http_response_code(401);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit;
}

$lectureId = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);
if (!$lectureId || $lectureId <= 0) {
    http_response_code(400);
    exit;
}

$userId = $_SESSION["user_id"];

$stmt = $pdo->prepare("SELECT pdf_path FROM lectures WHERE id = ? AND user_id = ?");
$stmt->execute([$lectureId, $userId]);
$lecture = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$lecture) {
    http_response_code(404);
    exit;
}

$pdo->beginTransaction();
try {
    $delFlashcards = $pdo->prepare("DELETE FROM flashcards WHERE lecture_id = ?");
    $delFlashcards->execute([$lectureId]);

    $delQuizzes = $pdo->prepare("DELETE FROM quizzes WHERE lecture_id = ?");
    $delQuizzes->execute([$lectureId]);

    $delLecture = $pdo->prepare("DELETE FROM lectures WHERE id = ? AND user_id = ?");
    $delLecture->execute([$lectureId, $userId]);

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    http_response_code(500);
    exit;
}

if (!empty($lecture["pdf_path"])) {
    $uploadsDir = realpath(__DIR__ . "/../uploads");
    $filePath = realpath(__DIR__ . "/../" . $lecture["pdf_path"]);

    if (
        $uploadsDir !== false &&
        $filePath !== false &&
        str_starts_with($filePath, $uploadsDir . DIRECTORY_SEPARATOR) &&
        is_file($filePath)
    ) {
        @unlink($filePath);
    }
}

http_response_code(200);
