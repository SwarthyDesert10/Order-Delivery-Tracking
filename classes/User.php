<?php
abstract class User {
    private string $userId = '';
    private string $name = '';
    private string $phoneNumber = '';
    private string $email = '';
    private string $passwordHash = '';
    private bool $active = false;

    public function __construct(protected PDO $pdo, private UserRole $role) {}
    abstract protected function getTable(): string;
    abstract public function getHomePage(): string;

    public function logIn(string $emailOrPhone, string $password): bool {
        $stmt = $this->pdo->prepare("SELECT * FROM {$this->getTable()} WHERE email = ? OR phone = ?");
        $stmt->execute([$emailOrPhone, $emailOrPhone]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row || !password_verify($password, $row['password_hash'])) { return false; }

        $this->fill($row);
        if (!$this->active) { return false; }

        // A new session ID after logging in stops anyone from reusing an old one.
        session_regenerate_id(true);
        $_SESSION['user_id'] = $this->userId;
        $_SESSION['role'] = $this->role->value;
        return true;
    }

    public function logOut(): void {
        $_SESSION = [];
        session_destroy();
    }

    // Loads the account of someone who already logged in.
    public function loadById(string $userId): bool {
        $stmt = $this->pdo->prepare("SELECT * FROM {$this->getTable()} WHERE id = ?");
        $stmt->execute([$userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) { return false; }

        $this->fill($row);
        return true;
    }

    public function updateProfile(string $name): void {
        $stmt = $this->pdo->prepare("UPDATE {$this->getTable()} SET name = ? WHERE id = ?");
        $stmt->execute([$name, $this->userId]);
        $this->name = $name;
    }

    public function setActive(bool $active): void {
        $stmt = $this->pdo->prepare("UPDATE {$this->getTable()} SET is_active = ? WHERE id = ?");
        $stmt->execute([$active ? 1 : 0, $this->userId]);
        $this->active = $active;
    }

    protected function fill(array $row): void {
        $this->userId = $row['id'];
        $this->name = $row['name'];
        $this->phoneNumber = $row['phone'];
        $this->email = $row['email'];
        $this->passwordHash = $row['password_hash'];
        $this->active = (bool) ($row['is_active'] ?? true);
    }

    public function getUserId(): string { return $this->userId; }
    public function getName(): string { return $this->name; }
    public function getPhoneNumber(): string { return $this->phoneNumber; }
    public function getEmail(): string { return $this->email; }
    public function getRole(): UserRole { return $this->role; }
    public function isActive(): bool { return $this->active; }
}
