<?php
function iniciarTransaccionSerializable(PDO $pdo): void
{
    $pdo->exec('SET TRANSACTION ISOLATION LEVEL SERIALIZABLE');
    $pdo->beginTransaction();
}

function finalizarTransaccion(PDO $pdo, bool $confirmar): void
{
    if (!$pdo->inTransaction()) {
        return;
    }

    if ($confirmar) {
        $pdo->commit();
    } else {
        $pdo->rollBack();
    }
}
