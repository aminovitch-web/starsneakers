<?php require __DIR__ . '/../layouts/header.php'; ?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>catalog</title>
</head>
<body>
    
<h1>Catalog</h1>

<?php
if (empty($sneakers)) {
    echo "<p>No sneakers found.</p>";
} else {
    echo "<ul>";
    foreach ($sneakers as $sneaker) {
        echo "<li>";
        echo "<h2>" . htmlspecialchars($sneaker['name']) . "</h2>";
        echo "<p>Price: $" . htmlspecialchars($sneaker['price']) . "</p>";
        echo "<p>Description: " . htmlspecialchars($sneaker['description']) . "</p>";
        echo "<img src='" . htmlspecialchars($sneaker['image']) . "' alt='" . htmlspecialchars($sneaker['name']) . "'>";
        echo "</li>";
    }
    echo "</ul>";
}

?>

</body>
</html>