<?php
header('Content-Type: application/json');

// Include the database connection file
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Handle GET request for categories
    $categories = [];
    try {
        $sql = "SELECT string_techniczna FROM Kategorie_problemow";
        $result = $conn->query($sql);

        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $categories[] = $row['string_techniczna'];
            }
            $result->free();
        } else {
            error_log("Błąd zapytania do bazy danych (GET): " . $conn->error);
            http_response_code(500);
            echo json_encode(['error' => 'Błąd serwera podczas pobierania kategorii.']);
            exit();
        }
    } catch (Exception $e) {
        error_log("Wyjątek podczas pobierania kategorii (GET): " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['error' => 'Wystąpił nieoczekiwany błąd.']);
        exit();
    } finally {
        $conn->close();
    }
    echo json_encode($categories);

} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle POST request for form submission
    $categoryName = $_POST['category'] ?? '';
    $email = $_POST['email'] ?? '';
    $description = $_POST['description'] ?? '';

    if (empty($categoryName) || empty($email) || empty($description)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Wszystkie pola są wymagane.']);
        exit();
    }

    try {
        // Start transaction (optional, but good practice for multiple related queries)
        // $conn->begin_transaction(); // Not using explicit transactions as per instructions

        // 1. Get category ID from Kategorie_problemow
        $stmt = $conn->prepare("SELECT id FROM Kategorie_problemow WHERE string_techniczna = ?");
        if (!$stmt) {
            throw new Exception("Błąd przygotowania zapytania (SELECT category ID): " . $conn->error);
        }
        $stmt->bind_param("s", $categoryName);
        $stmt->execute();
        $result = $stmt->get_result();
        $categoryRow = $result->fetch_assoc();
        $stmt->close();

        if (!$categoryRow) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Wybrana kategoria nie istnieje.']);
            exit();
        }
        $categoryId = $categoryRow['id'];

        // 2. Insert data into Zgloszenia table
        $stmt = $conn->prepare("INSERT INTO Zgloszenia (kat_problemu, email, opis, data_zgloszenia) VALUES (?, ?, ?, NOW())");
        if (!$stmt) {
            throw new Exception("Błąd przygotowania zapytania (INSERT Zgloszenia): " . $conn->error);
        }
        $stmt->bind_param("iss", $categoryId, $email, $description);

        if ($stmt->execute()) {
            // $conn->commit(); // Not using explicit transactions as per instructions
            echo json_encode(['success' => true, 'message' => 'Zgłoszenie zostało wysłane pomyślnie.']);
        } else {
            // $conn->rollback(); // Not using explicit transactions as per instructions
            throw new Exception("Błąd wykonania zapytania (INSERT Zgloszenia): " . $stmt->error);
        }
        $stmt->close();

    } catch (Exception $e) {
        error_log("Wyjątek podczas przetwarzania zgłoszenia (POST): " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Wystąpił błąd serwera podczas wysyłania zgłoszenia.']);
    } finally {
        $conn->close();
    }
} else {
    http_response_code(405); // Method Not Allowed
    echo json_encode(['error' => 'Metoda niedozwolona.']);
}
?>
