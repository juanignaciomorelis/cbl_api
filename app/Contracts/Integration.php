<?php
namespace App\Contracts;

Interface Integration{
    public function queueIntegrationSimple($idConcept, $withCombo, $idUser);
    public function toRedis($item, $idConcept, $withCombo);
}