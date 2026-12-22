<?php

namespace App\Support;

use Closure;
use Exception;
use Illuminate\Database\PostgresConnection as LaravelConnection;
use Illuminate\Support\Str;
use PDOException;
use ReflectionProperty;

/**
 * PostgreSQL explains an error with the data in it: "DETAIL: Failing row contains (Zoe, 1990-05-01, …)", or
 * "field value out of range: "1990-15-01"". That part is taken off here, where every query passes, so
 * that no log, error report or failed job can hold it.
 */
final class PostgresConnection extends LaravelConnection
{
    /**
     * Run a SQL statement.
     *
     * @param  string  $query
     * @param  array<array-key, mixed>  $bindings
     */
    protected function runQueryCallback($query, $bindings, Closure $callback)
    {
        return parent::runQueryCallback($query, $bindings, function ($query, $bindings) use ($callback) {
            try {
                return $callback($query, $bindings);
            } catch (PDOException $e) {
                $message = Str::before(Str::before($e->getMessage(), "\nDETAIL:"), ': "');

                new ReflectionProperty(Exception::class, 'message')->setValue($e, $message);
                $e->errorInfo[2] = $message;

                throw $e;
            }
        });
    }
}
