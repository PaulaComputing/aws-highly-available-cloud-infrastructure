<?php
$db_host = 'rds-db-pl.cnm6yek2grmw.us-east-1.rds.amazonaws.com';
$db_user = 'admin';
$db_pass = 'Admin12345!';
$db_name = 'cloud_db';
$s3_img  = 'https://s3-estaticos-pl-2026.s3.us-east-1.amazonaws.com/aws.png';

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
if ($conn->connect_error) {
    die("Error de conexión RDS: " . $conn->connect_error);
}

$conn->query("CREATE TABLE IF NOT EXISTS registros (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100),
    fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

if ($_SERVER["REQUEST_METHOD"] == "POST" && !empty($_POST["nombre"])) {
    $stmt = $conn->prepare("INSERT INTO registros (nombre) VALUES (?)");
    $stmt->bind_param("s", $_POST["nombre"]);
    $stmt->execute();
}

// Obtener metadatos de la instancia EC2 usando IMDSv2
$token = file_get_contents(
    "http://169.254.169.254/latest/api/token",
    false,
    stream_context_create(['http' => ['method' => 'PUT', 'header' => 'X-aws-ec2-metadata-token-ttl-seconds: 21600']])
);
$instance_id = file_get_contents(
    "http://169.254.169.254/latest/meta-data/instance-id",
    false,
    stream_context_create(['http' => ['header' => "X-aws-ec2-metadata-token: $token"]])
);
$az = file_get_contents(
    "http://169.254.169.254/latest/meta-data/placement/availability-zone",
    false,
    stream_context_create(['http' => ['header' => "X-aws-ec2-metadata-token: $token"]])
);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Arquitectura 3 Capas AWS - PL</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 700px; margin: 40px auto; background: #f4f6f9; color: #333; }
        .card { background: white; padding: 25px; border-radius: 8px; box-shadow: 0 2px 6px rgba(0,0,0,0.1); }
        .badge { background: #232f3e; color: #ff9900; padding: 5px 10px; border-radius: 4px; font-weight: bold; }
        input[type="text"] { padding: 8px; width: 70%; border: 1px solid #ccc; border-radius: 4px; }
        button { padding: 8px 15px; background: #ff9900; border: none; color: #232f3e; font-weight: bold; border-radius: 4px; cursor: pointer; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border-bottom: 1px solid #ddd; padding: 8px; text-align: left; }
    </style>
</head>
<body>
<div class="card">
    <img src="<?= htmlspecialchars($s3_img) ?>" alt="Logo S3" style="max-height: 70px;"><br><br>
    <h2>Proyecto Soluciones Cloud - Arquitectura 3 Capas (PL)</h2>
    <p>
        <strong>Instancia EC2 atendiendo:</strong> <span class="badge"><?= htmlspecialchars($instance_id) ?></span> |
        <strong>AZ:</strong> <span class="badge"><?= htmlspecialchars($az) ?></span>
    </p>
    <hr>
    <form method="POST">
        <input type="text" name="nombre" placeholder="Ingresa un registro para guardar en RDS..." required>
        <button type="submit">Guardar en RDS</button>
    </form>
    <table>
        <tr><th>ID</th><th>Registro almacenado en RDS Multi-AZ</th><th>Fecha</th></tr>
        <?php
        $res = $conn->query("SELECT * FROM registros ORDER BY id DESC LIMIT 10");
        while ($row = $res->fetch_assoc()) {
            echo "<tr><td>{$row['id']}</td><td>" . htmlspecialchars($row['nombre']) . "</td><td>{$row['fecha']}</td></tr>";
        }
        ?>
    </table>
</div>
</body>
</html>