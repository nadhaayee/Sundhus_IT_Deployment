<?php

require_once __DIR__ . '/Database.php';

class Numbering
{
    // Atomically returns the next formatted document number for the given counter
    // (invoice|quotation|purchase|expense), resetting the sequence each calendar year.
    public static function next(string $counterName, string $prefix): string
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $year = (int) date('Y');
            $stmt = $pdo->prepare('SELECT year, next_value FROM counters WHERE name = ? FOR UPDATE');
            $stmt->execute([$counterName]);
            $row = $stmt->fetch();

            if (!$row) {
                $pdo->prepare('INSERT INTO counters (name, year, next_value) VALUES (?, ?, 1)')
                    ->execute([$counterName, $year]);
                $sequence = 1;
            } elseif ((int) $row['year'] !== $year) {
                $pdo->prepare('UPDATE counters SET year = ?, next_value = 2 WHERE name = ?')
                    ->execute([$year, $counterName]);
                $sequence = 1;
            } else {
                $sequence = (int) $row['next_value'];
                $pdo->prepare('UPDATE counters SET next_value = next_value + 1 WHERE name = ?')
                    ->execute([$counterName]);
            }

            $pdo->commit();
            return sprintf('%s-%d-%06d', $prefix, $year, $sequence);
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
