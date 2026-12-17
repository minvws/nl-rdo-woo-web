<?php

declare(strict_types=1);

namespace Shared\Service\Security;

use Carbon\CarbonImmutable;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use MinVWS\AuditLogger\Contracts\LoggableUser;
use Scheb\TwoFactorBundle\Model\BackupCodeInterface;
use Scheb\TwoFactorBundle\Model\Totp\TotpConfiguration;
use Scheb\TwoFactorBundle\Model\Totp\TotpConfigurationInterface;
use Scheb\TwoFactorBundle\Model\Totp\TwoFactorInterface;
use SensitiveParameter;
use Shared\Doctrine\TimestampableTrait;
use Shared\Domain\Organisation\Organisation;
use Shared\Service\Security\LoginActivity\LoginActivity;
use Shared\ValueObject\WooUuid;
use SortDirection;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Uid\Uuid;
use Webmozart\Assert\Assert;

use function array_filter;
use function array_unique;
use function in_array;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: '`user`')]
#[ORM\HasLifecycleCallbacks]
class User implements UserInterface, PasswordAuthenticatedUserInterface, TwoFactorInterface, BackupCodeInterface, LoggableUser
{
    use TimestampableTrait;

    #[ORM\Column(length: 180, unique: true)]
    private string $email;

    /** @var array<array-key, string> */
    #[ORM\Column(type: Types::JSON, options: ['jsonb' => true])]
    private array $roles = [];

    /**
     * @var string The hashed password
     */
    #[ORM\Column]
    private string $password;

    #[ORM\Column(length: 255)]
    private string $name;

    #[ORM\Column(type: 'encrypted_string', nullable: true)]
    private ?string $mfaToken = null;

    /**
     * @var array<array-key, string>|null
     */
    #[ORM\Column(type: 'encrypted_array', nullable: true)]
    private ?array $mfaRecovery = null;

    #[ORM\Column]
    private bool $enabled;

    #[ORM\Column]
    private bool $changepwd;

    #[ORM\ManyToOne(inversedBy: 'users')]
    #[ORM\JoinColumn(nullable: false)]
    private Organisation $organisation;

    /** @var Collection<array-key,LoginActivity> */
    #[ORM\OneToMany(mappedBy: 'account', targetEntity: LoginActivity::class)]
    #[ORM\OrderBy(['loginAt' => SortDirection::Ascending])]
    private Collection $loginActivities;

    public function __construct(
        #[ORM\Id]
        #[ORM\Column(type: 'uuid')]
        private Uuid $id = new WooUuid(),
    ) {
        $this->createdAt = new CarbonImmutable();
        $this->updatedAt = new CarbonImmutable();
        $this->loginActivities = new ArrayCollection();
    }

    public function getId(): Uuid
    {
        return $this->id;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): self
    {
        $this->email = $email;

        return $this;
    }

    public function getUserIdentifier(): string
    {
        $email = $this->email;
        Assert::stringNotEmpty($email);

        return $email;
    }

    /**
     * @return array<array-key, value-of<Role>>
     */
    public function getRoles(): array
    {
        $roles = [];
        foreach ($this->getRoleCollection()->toArray() as $role) {
            $roles[] = $role->value;
        }

        return array_unique($roles);
    }

    public function hasOrganisationRole(): bool
    {
        return $this->getRoleCollection()->hasOrganisationRole();
    }

    public function hasSitewideRole(): bool
    {
        return $this->getRoleCollection()->hasSitewideRole();
    }

    /**
     * @param array<array-key, value-of<Role>> $roles
     *
     * @return $this
     */
    public function setRoles(array $roles): static
    {
        $roleValues = [];
        foreach ($roles as $role) {
            $roleValues[] = Role::from($role)->value;
        }

        $this->roles = $roleValues;

        return $this;
    }

    private function getRoleCollection(): RoleCollection
    {
        $roles = [];
        foreach ($this->roles as $roleValue) {
            $role = Role::tryFrom($roleValue);
            if ($role === null) {
                continue;
            }

            $roles[] = $role;
        }

        return new RoleCollection(...$roles);
    }

    /**
     * @see PasswordAuthenticatedUserInterface
     */
    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(#[SensitiveParameter] string $password): self
    {
        $this->password = $password;

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function getMfaToken(): ?string
    {
        return $this->mfaToken;
    }

    public function setMfaToken(#[SensitiveParameter] ?string $mfaToken): self
    {
        $this->mfaToken = $mfaToken;

        return $this;
    }

    /**
     * @return array<array-key, string>|null
     */
    public function getMfaRecovery(): ?array
    {
        return $this->mfaRecovery;
    }

    /**
     * @param array<array-key, string>|null $mfaRecovery
     *
     * @return $this
     */
    public function setMfaRecovery(#[SensitiveParameter] ?array $mfaRecovery): static
    {
        $this->mfaRecovery = $mfaRecovery;

        return $this;
    }

    public function isTotpAuthenticationEnabled(): bool
    {
        return true;
    }

    public function getTotpAuthenticationUsername(): string
    {
        return $this->email;
    }

    public function getTotpAuthenticationConfiguration(): TotpConfigurationInterface
    {
        return new TotpConfiguration($this->mfaToken ?? '', TotpConfiguration::ALGORITHM_SHA1, 30, 6);
    }

    public function isBackupCode(#[SensitiveParameter] string $code): bool
    {
        return in_array($code, $this->mfaRecovery ?? []);
    }

    public function invalidateBackupCode(#[SensitiveParameter] string $code): void
    {
        $this->mfaRecovery = array_filter($this->mfaRecovery ?? [], static fn ($target) => $target !== $code);
    }

    public function isDisabled(): bool
    {
        return ! $this->enabled;
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function setEnabled(bool $enabled): self
    {
        $this->enabled = $enabled;

        return $this;
    }

    public function isPasswordChangeRequired(): bool
    {
        return $this->changepwd == true;
    }

    public function setChangepwd(bool $changepwd): self
    {
        $this->changepwd = $changepwd;

        return $this;
    }

    public function isChangepwd(): ?bool
    {
        return $this->changepwd;
    }

    public function getAuditId(): string
    {
        return (string) $this->getId();
    }

    public function getOrganisation(): Organisation
    {
        return $this->organisation;
    }

    public function setOrganisation(Organisation $organisation): static
    {
        $this->organisation = $organisation;

        return $this;
    }

    /**
     * @return Collection<array-key,LoginActivity>
     */
    public function getLoginActivities(): Collection
    {
        return $this->loginActivities;
    }

    public function addLoginActivity(LoginActivity $loginActivity): static
    {
        if (! $this->loginActivities->contains($loginActivity)) {
            $this->loginActivities->add($loginActivity);
            $loginActivity->setAccount($this);
        }

        return $this;
    }

    public function removeLoginActivity(LoginActivity $loginActivity): static
    {
        $this->loginActivities->removeElement($loginActivity);

        return $this;
    }
}
