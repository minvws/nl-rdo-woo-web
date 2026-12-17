<?php

declare(strict_types=1);

namespace Shared\Service\Security;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Query;
use Doctrine\ORM\Query\Expr\Orx;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use SensitiveParameter;
use Shared\Domain\Organisation\Organisation;
use Shared\Service\EnumHelper;
use Shared\Service\Security\LoginActivity\LoginActivity;
use SortDirection;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;

use function count;
use function implode;
use function mb_strtolower;
use function sprintf;

/**
 * @extends ServiceEntityRepository<User>
 */
class UserRepository extends ServiceEntityRepository implements PasswordUpgraderInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    public function save(User $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(User $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Used to upgrade (rehash) the user's password automatically over time.
     */
    public function upgradePassword(
        PasswordAuthenticatedUserInterface $user,
        #[SensitiveParameter] string $newHashedPassword,
    ): void {
        if (! $user instanceof User) {
            throw new UnsupportedUserException(sprintf('Instances of "%s" are not supported.', $user::class));
        }

        $user->setPassword($newHashedPassword);

        $this->save($user, true);
    }

    public function findByFilterQuery(UserFilter $filter): Query
    {
        $qb = $this->createQueryBuilder('u');
        $qb->orderBy('u.name', SortDirection::Ascending);
        $this->addSortColumns($qb);

        if ($filter->search !== null && $filter->search !== '') {
            $qb->andWhere('LOWER(u.name) LIKE :search OR LOWER(u.email) LIKE :search')
                ->setParameter('search', '%' . mb_strtolower($filter->search) . '%');
        }

        if ($filter->organisation instanceof Organisation) {
            $qb->andWhere('u.organisation = :organisation')
                ->andWhere($this->oneOfGivenRolesExpression($qb, EnumHelper::getStringValues(Role::organisationRoles())))
                ->setParameter('organisation', $filter->organisation->getId());
        }

        if ($filter->onlySitewideRoles) {
            $qb->andWhere(sprintf('NOT (%s)', $this->oneOfGivenRolesExpression($qb, EnumHelper::getStringValues(Role::organisationRoles()))));
        }

        if ($filter->role !== null) {
            $qb->andWhere($this->oneOfGivenRolesExpression($qb, [$filter->role]));
        }

        if ($filter->isEnabled !== null) {
            $qb->andWhere('u.enabled = :enabled')
                ->setParameter('enabled', $filter->isEnabled);
        }

        return $qb->getQuery();
    }

    private function addSortColumns(QueryBuilder $qb): void
    {
        $qb->leftJoin('u.organisation', 'o');

        // Sitewide-only users have no visible organisation, so they sort as if it is empty.
        $qb->addSelect(sprintf(
            'CASE WHEN %s THEN o.name ELSE \'\' END AS HIDDEN organisation_sort',
            $this->oneOfGivenRolesExpression($qb, EnumHelper::getStringValues(Role::organisationRoles())),
        ));

        // Sort by the most privileged role of the user.
        $roleRanks = [];
        foreach ([...Role::sitewideRoles(), ...Role::organisationRoles()] as $rank => $role) {
            $roleRanks[] = sprintf('WHEN CONTAINS(u.roles, \'"%s"\') = true THEN %d', $role->value, $rank);
        }
        $qb->addSelect(sprintf('CASE %s ELSE %d END AS HIDDEN role_sort', implode(' ', $roleRanks), count($roleRanks)));

        $qb->addSelect('(SELECT MAX(la.loginAt) FROM ' . LoginActivity::class . ' la WHERE la.account = u) AS HIDDEN last_login_sort');
    }

    /**
     * @param array<array-key, string> $roles
     */
    private function oneOfGivenRolesExpression(QueryBuilder $queryBuilder, array $roles): Orx
    {
        $conditions = [];
        foreach ($roles as $role) {
            $conditions[] = sprintf('CONTAINS(u.roles, \'"%s"\') = true', $role);
        }

        return $queryBuilder->expr()->orX(...$conditions);
    }
}
