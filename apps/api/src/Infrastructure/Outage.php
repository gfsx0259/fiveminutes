<?php

declare(strict_types=1);

namespace App\Infrastructure;

use App\Infrastructure\Kafka\KafkaException;
use Beeterty\ClickHouse\Exception\ConnectionException as ClickHouseConnectionException;
use Beeterty\ClickHouse\Exception\QueryException;
use Cycle\Database\Exception\StatementException;
use Cycle\Database\Exception\StatementException\ConnectionException;
use PDOException;
use RdKafka\Exception as RdKafkaException;
use RedisException;
use Throwable;

final readonly class Outage
{
    private const array CONNECTIONS = [
        ConnectionException::class,
        ClickHouseConnectionException::class,
        KafkaException::class,
        RdKafkaException::class,
        RedisException::class,
    ];

    private const array SQL_STATES = ['08', '53', '57', '58'];

    private const string CLICKHOUSE_BUSY = '/Code: (159|202|209|210|241|242|243|252|319|394|425|439|999)\b/';

    public function caused(Throwable $exception): bool
    {
        for ($cause = $exception; $cause !== null; $cause = $cause->getPrevious()) {
            foreach (self::CONNECTIONS as $class) {
                if ($cause instanceof $class) {
                    return true;
                }
            }
            if ($cause instanceof QueryException && preg_match(self::CLICKHOUSE_BUSY, $cause->getMessage()) === 1) {
                return true;
            }
            if (($cause instanceof PDOException || $cause instanceof StatementException) && in_array(substr($this->state($cause), 0, 2), self::SQL_STATES, true)) {
                return true;
            }
        }

        return false;
    }

    private function state(Throwable $cause): string
    {
        $info = $cause instanceof PDOException ? ($cause->errorInfo[0] ?? '') : '';
        if (is_string($info) && $info !== '') {
            return $info;
        }

        return preg_match('/SQLSTATE\[(\w{5})]/', $cause->getMessage(), $found) === 1 ? $found[1] : '';
    }
}
