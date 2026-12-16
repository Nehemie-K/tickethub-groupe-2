<?php

use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
| Les tests de fonctionnalité utilisent la base MySQL « billetterie_testing »
| (voir phpunit.xml), remise à zéro à chaque test.
|
| La suite Integration utilise DatabaseTruncation au lieu de RefreshDatabase :
| InnoDB ne met à jour un index FULLTEXT qu'au commit, or RefreshDatabase
| enveloppe chaque test dans une transaction qui n'est jamais validée.
*/
pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(TestCase::class)
    ->use(DatabaseTruncation::class)
    ->in('Integration');
