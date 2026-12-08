<?php
require_once __DIR__ . "/functions.php";

// Відповідь сервера буде повертатися у форматі JSON
header("Content-Type: application/json; charset=UTF-8");

function sendJson($success, $message, $statusCode = 200) {
    http_response_code($statusCode);
    echo json_encode([
        "success" => $success,
        "message" => $message
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Приймаємо тільки POST-запити
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    sendJson(false, "Неправильний тип запиту.", 405);
}

try {
    // Завантажуємо запитання з JSON-файлу
    $data = loadSurveyData();

    // Отримуємо ім'я, пошту та відповіді форми
    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $submittedAnswers = $_POST["answers"] ?? [];

    // Перевіряємо введені дані
    if ($name === "" || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        sendJson(false, "Перевірте правильність імені та електронної пошти.", 422);
    }

    if (!is_array($submittedAnswers)) {
        sendJson(false, "Некоректний формат відповідей.", 422);
    }

    // Перевіряємо, чи відповіли на всі запитання та чи є відповіді допустимими
    $answers = [];
    foreach ($data["questions"] as $question) {
        $id = $question["id"];
        $answer = $submittedAnswers[$id] ?? "";

        if (!in_array($answer, $question["options"], true)) {
            sendJson(false, "Будь ласка, дайте відповідь на всі запитання.", 422);
        }

        $answers[$question["question"]] = $answer;
    }

    // Формуємо дату та час надсилання
    date_default_timezone_set("Europe/Kyiv");
    $submittedAt = date("Y-m-d H:i:s");

    // Готуємо дані та зберігаємо їх у базі MySQL
    $response = [
        "name" => $name,
        "email" => $email,
        "submitted_at" => $submittedAt,
        "answers" => $answers
    ];

    saveResponse($response);

    // Повертаємо повідомлення JavaScript без переходу на іншу сторінку
    sendJson(true, "Дякуємо, " . $name . "! Вашу анкету успішно збережено.");

} catch (Throwable $e) {
    error_log($e->getMessage());
    sendJson(false, "Не вдалося зберегти анкету. Спробуйте пізніше.", 500);
}
