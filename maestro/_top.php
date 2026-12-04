<?php
require __DIR__ . '/../lib.php';

function cabecera(string $titulo, string $act): void {
    $ic = [
        'index'     => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
        'lecturas'  => '<path d="M2 4h6a4 4 0 0 1 4 4v13a3 3 0 0 0-3-3H2z"/><path d="M22 4h-6a4 4 0 0 0-4 4v13a3 3 0 0 1 3-3h7z"/>',
        'problemas' => '<circle cx="12" cy="12" r="10"/><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 3-3 3"/><path d="M12 17h.01"/>',
        'progreso'  => '<path d="M3 3v18h18"/><path d="M7 15l4-4 3 3 5-6"/>',
    ];
    $nav = ['index' => 'Alumnos', 'lecturas' => 'Lecturas', 'problemas' => 'Preguntas', 'progreso' => 'Progreso'];
    ?><!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="theme-color" content="#1f6b50">
<title><?= h($titulo) ?> · Panel del maestro</title>
<link rel="stylesheet" href="../assets/app.css"><link rel="stylesheet" href="../assets/maestro.css"></head>
<body class="maestro">
<a class="m-salto" href="#contenido">Saltar al contenido</a>
<header class="m-top">
  <span class="m-marca"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7l6-3 6 3 6-3v13l-6 3-6-3-6 3z"/><path d="M9 4v13M15 7v13"/></svg><b>Tierra del Saber</b><small>Panel del maestro</small></span>
  <a class="m-salir" href="salir.php"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg><span>Salir</span></a>
</header>
<nav class="m-nav" aria-label="Secciones">
<?php foreach ($nav as $k => $v): ?><a href="<?= $k ?>.php" <?= $k === $act ? 'aria-current="page"' : '' ?>><svg viewBox="0 0 24 24" aria-hidden="true"><?= $ic[$k] ?></svg><span><?= $v ?></span></a><?php endforeach; ?>
</nav>
<main class="cont" id="contenido">
<?php
    if (!empty($_SESSION['flash'])) { echo $_SESSION['flash']; unset($_SESSION['flash']); }
}

// Tablas apilables en pantallas pequeñas: cada celda toma su etiqueta del encabezado.
function pie(): void {
    echo '</main><script>document.querySelectorAll("table").forEach(t=>{const h=[...t.querySelectorAll("tr:first-child th")].map(x=>x.textContent.trim());t.querySelectorAll("tr").forEach(r=>[...r.children].forEach((c,i)=>{if(c.tagName==="TD"&&h[i])c.dataset.l=h[i]}))})</script></body></html>';
}

function aviso(string $html, bool $ok = true): string { return '<div class="' . ($ok ? 'aviso-ok' : 'aviso-mal') . '">' . $html . '</div>'; }

function csrf_campo(): string { return '<input type="hidden" name="csrf" value="' . h(csrf()) . '">'; }

// Toda acción POST pasa por aquí: valida el token y devuelve la acción pedida.
function accion(): ?string {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return null;
    if (!csrf_ok()) { http_response_code(400); exit('Sesión expirada. Recarga la página.'); }
    return (string)($_POST['accion'] ?? '');
}

function zona_select(string $name, string $sel = '', string $extra = ''): string {
    $o = '';
    foreach (ZONAS as $id => $z) $o .= '<option value="' . $id . '"' . ($id === $sel ? ' selected' : '') . '>' . h($z['nombre']) . '</option>';
    return '<select name="' . $name . '" ' . $extra . '>' . $o . '</select>';
}
