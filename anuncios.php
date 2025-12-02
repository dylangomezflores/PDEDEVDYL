<?php
session_start();
require_once 'conexion.php';

// Verificar token
if (!isset($_GET['tk']) || $_GET['tk'] !== 'cmllecTas69') {
    header('Location: login.php');
    exit;
}

// Ejecutar el SP para obtener los anuncios
$sql = "EXEC SP_ANUNCIOS @BANDERA = :bandera";
$bandera = 1;
$stmt = $pdo->prepare($sql);
$stmt->bindParam(':bandera', $bandera, PDO::PARAM_INT);
$stmt->execute();
$anuncios = $stmt->fetchAll(PDO::FETCH_NUM); // Solo una columna por fila
$stmt->closeCursor();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Anuncios</title>
    <!-- Swiper CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />
    <style>
        html, body {
            height: 100%;
            margin: 0;
            padding: 0;
            background: #000;
        }
        body {
            width: 100vw;
            height: 100vh;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .swiper {
            width: 90vw;
            height: 90vh;
            background: #111;
            border-radius: 20px;
            box-shadow: 0 4px 32px rgba(0,0,0,0.2);
        }
        .swiper-slide {
            display: flex;
            justify-content: center;
            align-items: center;
            background: #111;
            width: 100%;
            height: 100%;
        }
        .swiper-slide img {
            width: 100%;
            height: 100%;
            border-radius: 10px;
            object-fit: contain;
        }
        .swiper-pagination, .swiper-button-next, .swiper-button-prev {
            filter: invert(1);
        }
    </style>
</head>
<body>
    <div class="swiper">
        <div class="swiper-wrapper">
            <?php if (count($anuncios) === 0): ?>
                <div class="swiper-slide" style="color: #fff; font-size: 2rem; display: flex; align-items: center; justify-content: center;">
                    No hay anuncios actualmente.
                </div>
            <?php else: ?>
                <?php foreach ($anuncios as $idx => $row): ?>
                    <div class="swiper-slide">
                        <img src="data:image/png;base64,<?= htmlspecialchars($row[0]) ?>" alt="Anuncio <?= $idx+1 ?>" />
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <div class="swiper-pagination"></div>
        <div class="swiper-button-next"></div>
        <div class="swiper-button-prev"></div>
    </div>
    <script>
        // Recargar la página cada 5 minutos (300000 ms)
        setInterval(function() {
            window.location.reload();
        }, 300000);
    </script>
    <!-- Swiper JS -->
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
    <script>
        const swiper = new Swiper('.swiper', {
            loop: true,
            autoplay: {
                delay: 30000, // 30 segundos
                disableOnInteraction: false,
            },
            pagination: {
                el: '.swiper-pagination',
                clickable: true,
            },
            navigation: {
                nextEl: '.swiper-button-next',
                prevEl: '.swiper-button-prev',
            },
        });
    </script>
</body>
</html>
