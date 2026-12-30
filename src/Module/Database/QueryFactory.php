<?php

namespace App\Module\Database;

use Cake\Database\Connection;
use Cake\Database\Query;
use Cake\Database\Query\DeleteQuery;
use Cake\Database\Query\InsertQuery;
use Cake\Database\Query\SelectQuery;
use Cake\Database\Query\UpdateQuery;
use Cake\Database\StatementInterface;
use Psr\Log\LoggerInterface;

use App\Module\Exception\GenericException;

final readonly class QueryFactory
{
    public function __construct (
        private readonly Connection $connection,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function selectQuery(): SelectQuery {
        return $this->connection->selectQuery();
    }

    public function updateQuery(): UpdateQuery {
        return $this->connection->updateQuery();
    }

    public function insertQuery(): InsertQuery {
        return $this->connection->insertQuery();
    }

    public function deleteQuery(): DeleteQuery {
        return $this->connection->deleteQuery();
    }

    public function execute(Query $query): StatementInterface {
        try {
            return $query->execute();
        } catch (QueryException $ex) {
            $this->logger->info(
                __("SQL Exection: query: %s | Message: %s", $ex->getQueryString(), $ex->getMessage()),
            );
            throw new GenericException(
                __("A Database error orccured. Check with your admin."),
            );
        }
    }
}
