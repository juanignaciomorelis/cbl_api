<!DOCTYPE html>
<html>
<head>
    <title>Stock Negativo Detectado</title>
</head>
<body>
<h1>Hola, {{ $socialReason ?? 'usuario' }}</h1>
<p>Se ha detectado un problema con el stock en el inventario. A continuación, se detallan los conceptos afectados: {{ implode(', ', $failingConcepts) }}</p>

<p>Por favor, tome las medidas necesarias para corregir este problema y asegurar un stock adecuado.</p>

<p>Atentamente,</p>
<p>El equipo de soporte</p>
</body>
</html>

