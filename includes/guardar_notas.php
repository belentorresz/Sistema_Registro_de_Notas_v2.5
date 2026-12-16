<?php
// Guarda las notas enviadas desde includes/tabla_notas.php.
// $tabla: 'notas' o 'notas_examen'; $columna: 'codigo_sesion' o 'codigo_examen'.
// Una nota vacía sin observación elimina el registro existente.

function guardar_notas(PDO $pdo, $tabla, $columna, $codigo, array $estudiantes)
{
    $permitidas = ['notas' => 'codigo_sesion', 'notas_examen' => 'codigo_examen'];
    if (($permitidas[$tabla] ?? null) !== $columna) {
        throw new InvalidArgumentException('Tabla de notas no válida');
    }

    $notas = is_array($_POST['notas'] ?? null) ? $_POST['notas'] : [];
    $observaciones = is_array($_POST['observaciones'] ?? null) ? $_POST['observaciones'] : [];

    $insertar = $pdo->prepare("INSERT INTO $tabla (DNIestudiante, $columna, nota_final, observaciones)
                               VALUES (?, ?, ?, ?)
                               ON DUPLICATE KEY UPDATE nota_final = VALUES(nota_final), observaciones = VALUES(observaciones)");
    $eliminar = $pdo->prepare("DELETE FROM $tabla WHERE DNIestudiante = ? AND $columna = ?");

    $guardadas = 0;
    $pdo->beginTransaction();
    try {
        foreach ($estudiantes as $est) {
            $dni = $est['DNIestudiante'];
            if (!array_key_exists($dni, $notas)) {
                continue;
            }
            $nota = (string) $notas[$dni];
            if ($nota !== '' && !in_array($nota, NOTAS_VALIDAS, true)) {
                continue;
            }
            $obs = trim((string) ($observaciones[$dni] ?? ''));
            $obs = mb_substr($obs, 0, 200, 'UTF-8');

            if (in_array($nota, NOTAS_VALIDAS, true)) {
                $insertar->execute([$dni, $codigo, $nota, $obs]);
                $guardadas++;
            } elseif ($obs !== '') {
                // Se conserva la observación aunque todavía no tenga nota
                $insertar->execute([$dni, $codigo, null, $obs]);
            } else {
                $eliminar->execute([$dni, $codigo]);
            }
        }
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        throw $e;
    }
    return $guardadas;
}
