<?php

/**
 * Copyright(c)2026 Boolts (https://boolts.com)
 *
 * Ce fichier fait partie d’un projet développé par Auxioma Web Agency pour l’entreprise Pastelit Co.
 * Tous droits réservés.
 *
 * Ce code source est la propriété exclusive de Auxioma Web Agency et Pastelit Co.
 * Toute reproduction, modification, distribution ou utilisation sans autorisation préalable est interdite.
 */

namespace App\Repository;

use App\Entity\HomeSlide;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<HomeSlide>
 */
class HomeSlideRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, HomeSlide::class);
    }

    /**
     * Cartes d'un pays, regroupées par rangée et dans l'ordre d'affichage.
     *
     * @return array{top: list<HomeSlide>, bottom: list<HomeSlide>}
     */
    public function findByCountryGroupedByRow(string $country, bool $onlyActive = false): array
    {
        $criteria = ['country' => $country] + ($onlyActive ? ['active' => true] : []);
        $rows = [HomeSlide::ROW_TOP => [], HomeSlide::ROW_BOTTOM => []];

        foreach ($this->findBy($criteria, ['position' => 'ASC', 'id' => 'ASC']) as $slide) {
            $rows[$slide->getRow()][] = $slide;
        }

        return $rows;
    }

    public function nextPosition(string $country, string $row): int
    {
        return 1 + (int) $this->createQueryBuilder('s')
            ->select('MAX(s.position)')
            ->where('s.country = :country AND s.row = :row')
            ->setParameter('country', $country)
            ->setParameter('row', $row)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
