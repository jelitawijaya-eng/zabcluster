&lt;?php
// Database connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "test"; // Change this to your database name

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Function to get table columns
function getTableColumns($conn, $table) {
    $columns = [];
    $result = $conn->query("DESCRIBE $table");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $columns[] = $row['Field'];
        }
    }
    return $columns;
}

// Function to get primary key
function getPrimaryKey($conn, $table) {
    $result = $conn->query("DESCRIBE $table");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            if ($row['Key'] == 'PRI') {
                return $row['Field'];
            }
        }
    }
    return null;
}

// Handle actions
$action = isset($_GET['action']) ? $_GET['action'] : '';
$table = isset($_GET['table']) ? $_GET['table'] : (isset($_POST['table']) ? $_POST['table'] : '');
$id = isset($_GET['id']) ? $_GET['id'] : '';

if ($action == 'delete' && $table && $id) {
    $primaryKey = getPrimaryKey($conn, $table);
    if ($primaryKey) {
        $stmt = $conn->prepare("DELETE FROM $table WHERE $primaryKey = ?");
        $stmt->bind_param("s", $id);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: index.php?table=$table");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit'])) {
    $primaryKey = getPrimaryKey($conn, $table);
    $columns = getTableColumns($conn, $table);
    $setParts = [];
    $types = '';
    $values = [];
    foreach ($columns as $col) {
        if ($col != $primaryKey) {
            $setParts[] = "$col = ?";
            $types .= 's';
            $values[] = $_POST[$col];
        }
    }
    $setClause = implode(', ', $setParts);
    $stmt = $conn->prepare("UPDATE $table SET $setClause WHERE $primaryKey = ?");
    $types .= 's';
    $values[] = $_POST[$primaryKey];
    $stmt->bind_param($types, ...$values);
    $stmt->execute();
    $stmt->close();
    header("Location: index.php?table=$table");
    exit();
}
?&gt;

&lt;!DOCTYPE html&gt;
&lt;html lang="en"&gt;
&lt;head&gt;
    &lt;meta charset="UTF-8"&gt;
    &lt;title&gt;Database Table Manager&lt;/title&gt;
    &lt;style&gt;
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .button { padding: 5px 10px; margin: 2px; }
    &lt;/style&gt;
&lt;/head&gt;
&lt;body&gt;

&lt;?php if (!$table): ?&gt;
    &lt;h1&gt;Enter Table Name&lt;/h1&gt;
    &lt;form method="get"&gt;
        &lt;label for="table"&gt;Table Name:&lt;/label&gt;
        &lt;input type="text" id="table" name="table" required&gt;
        &lt;button type="submit"&gt;SUBMIT&lt;/button&gt;
    &lt;/form&gt;
&lt;?php elseif ($action == 'view' && $id): ?&gt;
    &lt;h1&gt;View Record&lt;/h1&gt;
    &lt;?php
    $primaryKey = getPrimaryKey($conn, $table);
    $stmt = $conn->prepare("SELECT * FROM $table WHERE $primaryKey = ?");
    $stmt->bind_param("s", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        foreach ($row as $key => $value) {
            echo "&lt;p&gt;&lt;strong&gt;$key:&lt;/strong&gt; $value&lt;/p&gt;";
        }
    }
    $stmt->close();
    ?&gt;
    &lt;a href="index.php?table=&lt;?php echo $table; ?&gt;"&gt;Back to Table&lt;/a&gt;
&lt;?php elseif ($action == 'edit' && $id): ?&gt;
    &lt;h1&gt;Edit Record&lt;/h1&gt;
    &lt;?php
    $primaryKey = getPrimaryKey($conn, $table);
    $stmt = $conn->prepare("SELECT * FROM $table WHERE $primaryKey = ?");
    $stmt->bind_param("s", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        echo "&lt;form method='post'&gt;";
        echo "&lt;input type='hidden' name='table' value='$table'&gt;";
        echo "&lt;input type='hidden' name='edit' value='1'&gt;";
        foreach ($row as $key => $value) {
            echo "&lt;label for='$key'&gt;$key:&lt;/label&gt;";
            echo "&lt;input type='text' id='$key' name='$key' value='" . htmlspecialchars($value) . "'&gt;&lt;br&gt;";
        }
        echo "&lt;button type='submit'&gt;Save&lt;/button&gt;";
        echo "&lt;/form&gt;";
    }
    $stmt->close();
    ?&gt;
    &lt;a href="index.php?table=&lt;?php echo $table; ?&gt;"&gt;Back to Table&lt;/a&gt;
&lt;?php else: ?&gt;
    &lt;h1&gt;Table: &lt;?php echo htmlspecialchars($table); ?&gt;&lt;/h1&gt;
    &lt;a href="index.php"&gt;Change Table&lt;/a&gt;
    &lt;table&gt;
        &lt;thead&gt;
            &lt;tr&gt;
                &lt;?php
                $columns = getTableColumns($conn, $table);
                foreach ($columns as $col) {
                    echo "&lt;th&gt;$col&lt;/th&gt;";
                }
                echo "&lt;th&gt;Actions&lt;/th&gt;";
                ?&gt;
            &lt;/tr&gt;
        &lt;/thead&gt;
        &lt;tbody&gt;
            &lt;?php
            $result = $conn->query("SELECT * FROM $table");
            $primaryKey = getPrimaryKey($conn, $table);
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    echo "&lt;tr&gt;";
                    foreach ($columns as $col) {
                        echo "&lt;td&gt;" . htmlspecialchars($row[$col]) . "&lt;/td&gt;";
                    }
                    $idValue = $row[$primaryKey];
                    echo "&lt;td&gt;";
                    echo "&lt;a href='index.php?table=$table&amp;action=view&amp;id=$idValue' class='button'&gt;VIEW&lt;/a&gt;";
                    echo "&lt;a href='index.php?table=$table&amp;action=edit&amp;id=$idValue' class='button'&gt;EDIT&lt;/a&gt;";
                    echo "&lt;a href='index.php?table=$table&amp;action=delete&amp;id=$idValue' class='button' onclick='return confirm(\"Confirm to Delete?\")'&gt;DELETE&lt;/a&gt;";
                    echo "&lt;/td&gt;";
                    echo "&lt;/tr&gt;";
                }
            }
            ?&gt;
        &lt;/tbody&gt;
    &lt;/table&gt;
&lt;?php endif; ?&gt;

&lt;/body&gt;
&lt;/html&gt;

&lt;?php $conn->close(); ?&gt;