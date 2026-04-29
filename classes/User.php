
<?php

// user related logic authentication profile roles

class User
{
    // data base connection instance
    /** @var PDO */
    private $pdo;
    //PDO connection into the user class
    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }
    // find user by email used for login and validation
    /** @return array|false */
    public function findByEmail(string $email)
    {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
        $stmt->execute([':email' => $email]);
        return $stmt->fetch();
    }
}
