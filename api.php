<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

// Database connection
$host = getenv('DB_HOST');          // Use the environment variable name
$user = getenv('DB_USER');          // Use the environment variable name
$password = getenv('DB_PASSWORD');   // Use the environment variable name
$database = getenv('DB_NAME');      // Use the environment variable name

$conn = new mysqli($host, $user, $password, $database);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle GET request for categories
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'categories') {
    $result = $conn->query("SELECT * FROM categories ORDER BY CategoryName");
    $categories = [];
    while ($row = $result->fetch_assoc()) {
        $categories[] = $row;
    }
    echo json_encode($categories);
}

// Handle GET request for next ticket ID
elseif ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'next-id') {
    $type = $_GET['type'];
    $result = $conn->query("SELECT TicketID FROM tickets WHERE TicketID LIKE '$type%' ORDER BY TicketID DESC LIMIT 1");
    $nextNumber = 1;
    if ($result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $numericPart = intval(substr($row['TicketID'], 3));
        $nextNumber = $numericPart + 1;
    }
    $nextId = $type . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
    echo json_encode(['nextId' => $nextId]);
}

// Handle POST request for adding a ticket
elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action']) && $_GET['action'] === 'add-ticket') {
    $data = json_decode(file_get_contents('php://input'), true);
    $TicketID = $data['TicketID'];
    $nameUser = $data['nameUser'];
    $Description = $data['Description'];
    $Priority = $data['Priority'];
    $team = $data['team'];
    $CategoryName = $data['CategoryName'];

    $stmt = $conn->prepare("INSERT INTO tickets (TicketID, nameUser, Description, Priority, team, CategoryName, Status, CreatedAt) VALUES (?, ?, ?, ?, ?, ?, 'Ouvert', NOW())");
    $stmt->bind_param("ssssss", $TicketID, $nameUser, $Description, $Priority, $team, $CategoryName);
    $stmt->execute();

    echo json_encode(['message' => 'Ticket ajouté', 'ticketID' => $TicketID]);
}

$conn->close();
?>
