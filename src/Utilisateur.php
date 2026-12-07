<?php

class Utilisateur
{
    private int $id;
    private string $lastName;
    private string $firstName;
    private string $email;

    public function __construct(
        int $id,
        string $lastName,
        string $firstName,
        string $email
    ) {
        $this->id = $id;
        $this->lastName = $lastName;
        $this->firstName = $firstName;
        $this->changeEmail($email);
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getFullName(): string
    {
        return $this->firstName . " " . $this->lastName;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function display(): void
    {
        echo "Utilisateur n°" . $this->id . " : " . $this->getFullName() . PHP_EOL;
        echo "  E-mail : " . $this->email . PHP_EOL;
    }

    public function changeEmail(string $newEmail): void
    {
        if (filter_var($newEmail, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('E-mail invalide.');
        }

        $this->email = $newEmail;
    }
}
