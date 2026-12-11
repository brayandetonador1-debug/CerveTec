<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once __DIR__ . '/../config/database.php';

function responder(array $contenido, int $codigo = 200): never {
    http_response_code($codigo);
    echo json_encode($contenido, JSON_UNESCAPED_UNICODE);
    exit;
}

function leerEntrada(): array {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ?: '', true);
    if (!is_array($data)) responder(['ok' => false, 'error' => 'JSON no válido.'], 400);
    return $data;
}

function idNumerico(mixed $id): int {
    if (!is_numeric($id) || (int)$id <= 0) {
        throw new InvalidArgumentException('El identificador del registro no es válido.');
    }
    return (int)$id;
}

function guardarRegistro(PDO $pdo, string $coleccion, array $r): void {
    $id = idNumerico($r['id'] ?? null);

    if ($coleccion === 'resurtido') {
        $sql = "INSERT INTO resurtido_semanal
            (id_resurtido, marca, venta, ganancia, monto_surtir, notas, surtido)
            VALUES (:id,:marca,:venta,:ganancia,:monto,:notas,:surtido)
            ON DUPLICATE KEY UPDATE marca=VALUES(marca), venta=VALUES(venta),
            ganancia=VALUES(ganancia), monto_surtir=VALUES(monto_surtir),
            notas=VALUES(notas), surtido=VALUES(surtido)";
        $st = $pdo->prepare($sql);
        $st->execute([
            ':id'=>$id, ':marca'=>trim((string)($r['marca'] ?? '')),
            ':venta'=>(float)($r['venta'] ?? 0), ':ganancia'=>(float)($r['ganancia'] ?? 0),
            ':monto'=>(float)($r['montoSurtir'] ?? 0), ':notas'=>$r['notas'] ?? null,
            ':surtido'=>!empty($r['surtido']) ? 1 : 0
        ]);
        return;
    }

    if ($coleccion === 'envases') {
        $st = $pdo->prepare("INSERT INTO inventario_envases
            (id_envase,tipo_casco,cantidad_tienda,cantidad_deuda,cantidad_llenos)
            VALUES (:id,:nombre,:bodega,:prestados,:llenos)
            ON DUPLICATE KEY UPDATE tipo_casco=VALUES(tipo_casco),
            cantidad_tienda=VALUES(cantidad_tienda), cantidad_deuda=VALUES(cantidad_deuda),
            cantidad_llenos=VALUES(cantidad_llenos)");
        $st->execute([
            ':id'=>$id, ':nombre'=>trim((string)($r['nombre'] ?? '')),
            ':bodega'=>max(0,(int)($r['bodega'] ?? 0)),
            ':prestados'=>max(0,(int)($r['prestados'] ?? 0)),
            ':llenos'=>max(0,(int)($r['llenos'] ?? 0))
        ]);
        return;
    }

    if ($coleccion === 'surtidores') {
        $st = $pdo->prepare("INSERT INTO surtidores_agenda
            (id_surtidor,empresa,contacto,dia_visita,dia_entrega,monto,estado)
            VALUES (:id,:empresa,:contacto,:visita,:entrega,:monto,:estado)
            ON DUPLICATE KEY UPDATE empresa=VALUES(empresa), contacto=VALUES(contacto),
            dia_visita=VALUES(dia_visita), dia_entrega=VALUES(dia_entrega),
            monto=VALUES(monto), estado=VALUES(estado)");
        $st->execute([
            ':id'=>$id, ':empresa'=>trim((string)($r['empresa'] ?? '')),
            ':contacto'=>$r['contacto'] ?? null, ':visita'=>$r['diaVisita'] ?? 'Lunes',
            ':entrega'=>$r['diaEntrega'] ?? 'Lunes', ':monto'=>(float)($r['monto'] ?? 0),
            ':estado'=>$r['estado'] ?? 'Pendiente'
        ]);
        return;
    }

    throw new InvalidArgumentException('Colección no permitida.');
}

function eliminarRegistro(PDO $pdo, string $coleccion, mixed $id): void {
    $id = idNumerico($id);
    $tablas = [
        'resurtido' => ['resurtido_semanal','id_resurtido'],
        'envases' => ['inventario_envases','id_envase'],
        'surtidores' => ['surtidores_agenda','id_surtidor']
    ];
    if (!isset($tablas[$coleccion])) throw new InvalidArgumentException('Colección no permitida.');
    [$tabla,$columna] = $tablas[$coleccion];
    $st = $pdo->prepare("DELETE FROM {$tabla} WHERE {$columna} = ?");
    $st->execute([$id]);
}

function obtenerTodo(PDO $pdo): array {
    $res = [];
    $res['resurtido'] = array_map(static fn($r) => [
        'id'=>(string)$r['id_resurtido'], 'marca'=>$r['marca'],
        'venta'=>(float)$r['venta'], 'ganancia'=>(float)$r['ganancia'],
        'montoSurtir'=>(float)$r['monto_surtir'], 'notas'=>$r['notas'] ?? '',
        'surtido'=>(bool)$r['surtido']
    ], $pdo->query("SELECT * FROM resurtido_semanal ORDER BY creado_en DESC")->fetchAll());

    $res['envases'] = array_map(static fn($r) => [
        'id'=>(string)$r['id_envase'], 'nombre'=>$r['tipo_casco'],
        'bodega'=>(int)$r['cantidad_tienda'], 'prestados'=>(int)$r['cantidad_deuda'],
        'llenos'=>(int)$r['cantidad_llenos']
    ], $pdo->query("SELECT * FROM inventario_envases ORDER BY tipo_casco")->fetchAll());

    $res['surtidores'] = array_map(static fn($r) => [
        'id'=>(string)$r['id_surtidor'], 'empresa'=>$r['empresa'],
        'contacto'=>$r['contacto'] ?? '', 'diaVisita'=>$r['dia_visita'],
        'diaEntrega'=>$r['dia_entrega'], 'monto'=>(float)$r['monto'],
        'estado'=>$r['estado']
    ], $pdo->query("SELECT * FROM surtidores_agenda ORDER BY empresa")->fetchAll());

    return $res;
}

$entrada = leerEntrada();
$accion = (string)($entrada['accion'] ?? '');
$coleccion = (string)($entrada['tabla'] ?? '');
$payload = $entrada['payload'] ?? [];

try {
    $pdo->beginTransaction();

    if ($accion === 'obtener_todo') {
        $pdo->commit();
        responder(['ok'=>true, 'datos'=>obtenerTodo($pdo)]);
    }

    if ($accion === 'crear') {
        if (!is_array($payload)) throw new InvalidArgumentException('Registro no válido.');
        guardarRegistro($pdo, $coleccion, $payload);
    } elseif ($accion === 'actualizar') {
        if (!is_array($payload)) throw new InvalidArgumentException('Registro no válido.');
        guardarRegistro($pdo, $coleccion, $payload);
    } elseif ($accion === 'eliminar') {
        if (!is_array($payload)) throw new InvalidArgumentException('Registro no válido.');
        eliminarRegistro($pdo, $coleccion, $payload['id'] ?? null);
    } elseif ($accion === 'reemplazar') {
        if (!is_array($payload) || !in_array($coleccion, ['resurtido','envases','surtidores'], true)) {
            throw new InvalidArgumentException('Colección o lista no válida.');
        }
        $mapa = [
            'resurtido'=>['resurtido_semanal','id_resurtido'],
            'envases'=>['inventario_envases','id_envase'],
            'surtidores'=>['surtidores_agenda','id_surtidor']
        ];
        [$tabla,$columna] = $mapa[$coleccion];
        $pdo->exec("DELETE FROM {$tabla}");
        foreach ($payload as $registro) {
            if (!is_array($registro)) throw new InvalidArgumentException('Registro no válido.');
            guardarRegistro($pdo, $coleccion, $registro);
        }
    } elseif ($accion === 'sincronizar_todo') {
        if (!is_array($payload)) throw new InvalidArgumentException('Datos de sincronización no válidos.');
        foreach (['resurtido','envases','surtidores'] as $c) {
            if (isset($payload[$c]) && is_array($payload[$c])) {
                foreach ($payload[$c] as $registro) {
                    if (is_array($registro)) guardarRegistro($pdo, $c, $registro);
                }
            }
        }
    } else {
        throw new InvalidArgumentException('Acción no reconocida.');
    }

    $pdo->commit();
    responder(['ok'=>true, 'mensaje'=>'Operación realizada correctamente.']);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    $codigo = $e instanceof InvalidArgumentException ? 400 : 500;
    responder([
        'ok'=>false,
        'error'=>$codigo === 400 ? $e->getMessage() : 'Error interno al procesar la operación. Revisa la configuración y los registros.'
    ], $codigo);
}
