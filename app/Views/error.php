<!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Lapor RT - Kesalahan</title><link rel="stylesheet" href="lap.css"></head>
<body><main class="wrap"><div class="kartu"><h1><?= (int) $status ?></h1><p><?= htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p><a href="index.php">Kembali ke login</a></div></main></body></html>
